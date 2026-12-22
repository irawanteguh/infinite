<?php
namespace Modules\Klaim\Models;

use CodeIgniter\Model;
use Modules\Klaim\Services\ClaimAnalytics;

/** All identifiers and expressions are server-defined. Values are bound after validation. */
final class IntelligenceModel extends Model
{
    private float $deadline;
    private int $statementLimit;

    public function analyze(array $input, array $reports, string $hospital, string $provider, ?array $scope = null): array
    {
        $catalog = ClaimAnalytics::catalog($reports, $hospital, $provider);
        $q = ClaimAnalytics::validate($input, $catalog);
        $cacheKey = null;
        // Cache only aggregates without group labels. Authorization and validation precede every lookup.
        if ($scope !== null && $q['mode'] !== 'explore') {
            $cacheKey = ClaimAnalytics::cacheKey($scope, $hospital, $provider, $catalog, $q);
            if ($q['refresh'] !== '1') {
                $cached = service('cache')->get($cacheKey);
                if (is_array($cached)) return $cached;
            }
        }
        $result = $this->runAnalysis($q, $catalog, $hospital, $provider);
        if ($cacheKey !== null) service('cache')->save($cacheKey, $result, ClaimAnalytics::CACHE_TTL);
        return $result;
    }

    private function runAnalysis(array $q, array $catalog, string $hospital, string $provider): array
    {
        $this->deadline = microtime(true) + 95;
        $this->statementLimit = $q['month'] === '' ? 75 : 25;
        $source = $q['source'];
        $dimensions = $this->dimensions($source);
        $metrics = $this->metrics($source);
        // The basic UR dashboard has no SEP or physician fields.
        if ($source === 'episode' && !isset($catalog[$source]['dimensions']['physician'])) {
            unset($metrics['uniqueSep'], $metrics['physicians']);
        }
        [$from, $bind] = $this->scope($q, $hospital, $provider, $dimensions);
        if ($q['mode'] === 'components') {
            $fields = [];
            foreach (ClaimAnalytics::COMPONENTS as $name) {
                $fields[] = "SUM(a.$name) AS $name, COUNT(a.$name) AS n_$name";
            }
            $total = $this->select(implode(', ', $fields), $from, $bind)[0];
            $rows = [];
            foreach (ClaimAnalytics::COMPONENTS as $name) {
                $rows[] = ['label'=>ucfirst(str_replace('_', ' ', $name)), 'value'=>$total[$name], 'samples'=>$total['n_'.$name]];
            }
            return ['rows'=>$rows];
        }

        $fields = [];
        foreach ($metrics as $alias => $expression) $fields[] = "$expression AS $alias";
        $list = implode(', ', $fields);
        if ($q['mode'] === 'summary') {
            $months = array_fill(0, 12, null);
            $total = null;
            if ($q['month'] !== '') {
                // One selected month already is the entire current period.
                $row = $this->select($list, $from, $bind)[0];
                if ((int)$row['samples'] > 0) {
                    $total = $row;
                    $months[(int)$q['month'] - 1] = ['period'=>sprintf('%02d', $q['month'])] + $row;
                }
            } else {
                // ROLLUP computes distinct SEP/DPJP and weighted LOS over the original rows.
                // Adding monthly distinct counts or averaging monthly averages is incorrect.
                $rollup = $this->db->DBDriver === 'MySQLi';
                $group = ' GROUP BY period' . ($rollup ? ' WITH ROLLUP' : '');
                $rows = $this->select($dimensions['month']." AS period, $list", $from.$group, $bind);
                foreach ($rows as $row) {
                    if ($row['period'] === null) {
                        unset($row['period']);
                        $total = $row;
                    } else {
                        $months[(int)$row['period'] - 1] = $row;
                    }
                }
                if (!$rollup && $rows) $total = $this->select($list, $from, $bind)[0];
            }
            $previous = null;
            if ((int)$q['year'] > 2014) {
                $q['year'] = (string)((int)$q['year'] - 1);
                [$prior, $params] = $this->scope($q, $hospital, $provider, $dimensions);
                $before = $this->select($list, $prior, $params)[0];
                if ((int)$before['samples']) $previous = $before;
            }
            return compact('total','previous','months');
        }

        $metric = $q['metric'];
        $value = $metrics[$metric === 'count' ? 'samples' : $metric];
        if ($q['aggregation'] === 'avg' && $metric !== 'los') {
            $value = preg_replace('/^SUM\(/', 'AVG(', $value);
        }
        $group = $dimensions[$q['dimension']] . ' AS label';
        $by = 'label';
        if ($q['split'] !== '') {
            $group .= ', ' . $dimensions[$q['split']] . ' AS segment';
            $by .= ', segment';
        }
        $order = ['high'=>'value DESC, ', 'low'=>'value ASC, ', 'label'=>''][$q['sort']];
        $limit = ClaimAnalytics::LIMIT + 1;
        $offset = (int)$q['offset'];
        $rows = $this->select("$group, $value AS value, $list",
            "$from GROUP BY $by ORDER BY $order$by LIMIT $limit OFFSET $offset", $bind);
        $more = count($rows) > ClaimAnalytics::LIMIT;
        if ($more) array_pop($rows);
        return compact('rows','more');
    }

    private function select(string $columns, string $from, array $params): array
    {
        $prefix = 'SELECT ';
        if ($this->db->DBDriver === 'MySQLi') {
            $seconds = min($this->statementLimit, (int)ceil($this->deadline - microtime(true)));
            if ($seconds < 1) throw new \RuntimeException('Analytics deadline exceeded.', 1969);
            $ms = $seconds * 1000;
            // CI classifies a leading SET as a write and discards the MariaDB result set.
            $prefix = stripos($this->db->getVersion(), 'MariaDB') !== false
                ? "/* Read-only analytics */ SET STATEMENT max_statement_time=$seconds FOR SELECT "
                : "SELECT /*+ MAX_EXECUTION_TIME($ms) */ ";
        }
        return $this->db->query($prefix . $columns . ' FROM ' . $from, $params)->getResultArray();
    }

    private function dimensions(string $source): array
    {
        $claim = $source === 'claim';
        $date = $claim ? 'a.TGLPULANG' : 'a.discharge_date';
        $service = $claim ? 'a.JNSPEL' : 'a.ptd';
        $text = static fn($sql) => "COALESCE(NULLIF(UPPER(TRIM($sql)), ''), 'Belum terisi')";
        $first = function (string $field) use ($text) {
            $part = $this->db->DBDriver === 'SQLite3'
                ? "SUBSTR($field, 1, INSTR($field || ';', ';') - 1)" : "SUBSTRING_INDEX($field, ';', 1)";
            return $text($part);
        };
        $algorithm = $this->db->DBDriver === 'SQLite3' ? "RTRIM(TRIM(a.ALGORITMA_TYPE), '.')"
            : "TRIM(TRAILING '.' FROM TRIM(a.ALGORITMA_TYPE))";
        return [
            'month'=>"SUBSTR($date, 6, 2)",
            'service'=>"CASE WHEN $service = '1' THEN 'Rawat inap' WHEN $service = '2' THEN 'Rawat jalan' ELSE 'Lain / kosong' END",
            'severity'=>$text('a.sl'), 'cbg'=>$text($claim ? 'a.KDINACBG' : 'a.inacbg'),
            'status'=>$text('a.STATUS'), 'algorithm'=>$text($algorithm),
            'diagnosis'=>$first('a.diaglist'), 'procedure'=>$first('a.proclist'), 'physician'=>$text('a.dpjp'),
            'stay'=>"CASE WHEN a.ptd <> '1' OR a.ptd IS NULL THEN 'Di luar rawat inap'
                WHEN a.los IS NULL OR a.los < 0 THEN 'Periksa LOS' WHEN a.los < 2 THEN '0–<2 hari'
                WHEN a.los < 4 THEN '2–<4 hari' WHEN a.los <= 7 THEN '4–7 hari'
                WHEN a.los <= 14 THEN '>7–14 hari' ELSE '>14 hari' END",
            'outcome'=>"CASE WHEN b.entries IS NULL THEN 'Tanpa padanan' WHEN b.states > 1 THEN 'Beberapa status'
                ELSE COALESCE(b.state, 'Belum terisi') END",
            'category'=>"CASE WHEN b.entries IS NULL THEN 'Tanpa padanan' WHEN b.categories > 1 THEN 'Beberapa kategori'
                ELSE COALESCE(b.category, 'Belum terisi') END",
        ];
    }

    private function metrics(string $source): array
    {
        $fields = ['samples'=>'COUNT(*)'];
        if ($source === 'linked') {
            $pending = 'SUM(COALESCE(b.has_pending, 0))';
            return $fields + [
                'matched'=>'COUNT(b.entries)', 'pending'=>$pending, 'rate'=>"100.0 * $pending / NULLIF(COUNT(*), 0)",
                'amount'=>'SUM(b.pending_amount)', 'valued'=>'SUM(COALESCE(b.valued, 0))',
                'pendingRows'=>'SUM(COALESCE(b.pending_rows, 0))',
                'dispute'=>'SUM(b.has_dispute)',
            ];
        }
        if ($source === 'claim') {
            $status = 'UPPER(TRIM(a.STATUS))';
            return $fields + [
                'uniqueSep'=>"COUNT(DISTINCT NULLIF(TRIM(a.NOSEP), ''))",
                'submission'=>'SUM(a.PENGAJUAN)', 'valued'=>'COUNT(a.PENGAJUAN)',
                'pending'=>"SUM(CASE WHEN $status = 'PENDING' THEN 1 ELSE 0 END)",
                'amount'=>"SUM(CASE WHEN $status = 'PENDING' THEN a.PENGAJUAN END)",
                'pendingValued'=>"COUNT(CASE WHEN $status = 'PENDING' THEN a.PENGAJUAN END)",
                'rejected'=>"SUM(CASE WHEN $status = 'TIDAK LAYAK' THEN 1 ELSE 0 END)",
                'dispute'=>"SUM(CASE WHEN $status = 'DISPUTE' THEN 1 END)",
            ];
        }
        return $fields + [
            'hospital'=>'SUM(a.tarif_rs)', 'ina'=>'SUM(a.total_tarif)', 'idrg'=>'SUM(a.idrg_total_tarif)',
            'hospitalN'=>'COUNT(a.tarif_rs)', 'inaN'=>'COUNT(a.total_tarif)', 'idrgN'=>'COUNT(a.idrg_total_tarif)',
            'gap'=>'SUM(a.total_tarif) - SUM(a.tarif_rs)',
            'negative'=>'SUM(CASE WHEN a.total_tarif < a.tarif_rs THEN 1 ELSE 0 END)',
            'positive'=>'SUM(CASE WHEN a.total_tarif > a.tarif_rs THEN 1 ELSE 0 END)',
            'inpatient'=>"SUM(CASE WHEN a.ptd = '1' THEN 1 ELSE 0 END)",
            'outpatient'=>"SUM(CASE WHEN a.ptd = '2' THEN 1 ELSE 0 END)",
            'los'=>"AVG(CASE WHEN a.ptd = '1' THEN a.los END)",
            'losN'=>"COUNT(CASE WHEN a.ptd = '1' THEN a.los END)",
            'shortStay'=>"SUM(CASE WHEN a.ptd = '1' AND a.los < 2 THEN 1 ELSE 0 END)",
            'longI'=>"SUM(CASE WHEN a.ptd = '1' AND a.sl = 'I' AND a.los > 7 THEN 1 ELSE 0 END)",
            'shortIII'=>"SUM(CASE WHEN a.ptd = '1' AND a.sl = 'III' AND a.los < 4 THEN 1 ELSE 0 END)",
            'uniqueSep'=>"COUNT(DISTINCT NULLIF(TRIM(a.sep), ''))",
            'physicians'=>"COUNT(DISTINCT NULLIF(UPPER(TRIM(a.dpjp)), ''))",
        ];
    }

    private function scope(array $q, string $hospital, string $provider, array $dimensions): array
    {
        $start = sprintf('%04d-%02d-01', $q['year'], $q['month'] ?: 1);
        $end = (new \DateTimeImmutable($start))->modify($q['month'] ? '+1 month' : '+1 year')->format('Y-m-d');
        $ur = 'dt01_bpjs_ur_dt WHERE kode_rs = ? AND discharge_date >= ? AND discharge_date < ?';
        $bahv = 'dt01_bpjs_pending_klaim WHERE KODEPPK = ? AND TGLPULANG >= ? AND TGLPULANG < ?';
        $params = [$hospital, $start, $end];
        $claim = $q['source'] === 'claim';
        if ($q['source'] === 'linked') {
            // Establish uniqueness before applying any user-selected dimension, including DPJP.
            $key = $this->db->DBDriver === 'SQLite3' ? 'TRIM(%s)' : 'BINARY TRIM(%s)';
            $sep = sprintf($key, 'sep');
            $nosep = sprintf($key, 'NOSEP');
            $status = "COALESCE(NULLIF(UPPER(TRIM(STATUS)), ''), 'Belum terisi')";
            $type = "COALESCE(NULLIF(UPPER(TRIM(ALGORITMA_TYPE)), ''), 'Belum terisi')";
            // Keep temporary tables narrow. Only materialize columns used for grouping or drill-down.
            $used = [$q['filter'], $q['second']];
            if ($q['mode'] === 'explore') array_push($used, $q['dimension'], $q['split']);
            $extra = '';
            foreach (['physician'=>'dpjp','diagnosis'=>'diaglist','procedure'=>'proclist',
                'cbg'=>'inacbg','severity'=>'sl','stay'=>'los'] as $dimension=>$column) {
                if (in_array($dimension, $used, true)) $extra .= ", MAX($column) AS $column";
            }
            $details = '';
            if (in_array('outcome', $used, true)) {
                $details .= ", COUNT(DISTINCT $status) AS states, MAX($status) AS state";
            }
            if (in_array('category', $used, true)) {
                $details .= ", COUNT(DISTINCT $type) AS categories, MAX($type) AS category";
            }
            // Service belongs to the key, so this filter is safe before both GROUP BY operations.
            $inScope = $q['service'] !== '';
            $ur .= $inScope ? ' AND ptd = ?' : " AND ptd IN ('1','2')";
            $bahv .= $inScope ? ' AND JNSPEL = ?' : " AND JNSPEL IN ('1','2')";
            if ($inScope) $params[] = $q['service'];
            $from = "(SELECT $sep AS link_key, DATE(discharge_date) AS discharge_date, ptd$extra
                FROM $ur AND TRIM(sep) <> ''
                GROUP BY $sep, DATE(discharge_date), ptd HAVING COUNT(*) = 1) a
                LEFT JOIN (SELECT $nosep AS link_key, DATE(TGLPULANG) AS day_out, JNSPEL,
                    COUNT(*) AS entries$details,
                    MAX(CASE WHEN $status = 'PENDING' THEN 1 ELSE 0 END) AS has_pending,
                    MAX(CASE WHEN $status = 'DISPUTE' THEN 1 END) AS has_dispute,
                    SUM(CASE WHEN $status = 'PENDING' THEN 1 ELSE 0 END) AS pending_rows,
                    COUNT(CASE WHEN $status = 'PENDING' THEN PENGAJUAN END) AS valued,
                    SUM(CASE WHEN $status = 'PENDING' THEN PENGAJUAN END) AS pending_amount
                FROM $bahv AND TRIM(NOSEP) <> ''
                GROUP BY $nosep, DATE(TGLPULANG), JNSPEL) b
                ON b.link_key = a.link_key AND b.day_out = a.discharge_date AND b.JNSPEL = a.ptd WHERE 1=1";
            array_push($params, $provider, $start, $end);
            if ($inScope) $params[] = $q['service'];
        } else {
            $from = str_replace(' WHERE ', ' a WHERE ', $claim ? $bahv : $ur);
            if ($claim) $params[0] = $provider;
        }
        if ($q['source'] !== 'linked' && $q['service'] !== '') {
            $from .= $claim ? ' AND a.JNSPEL = ?' : ' AND a.ptd = ?';
            $params[] = $q['service'];
        }
        if ($q['status'] !== '') {
            $from .= ' AND UPPER(TRIM(a.STATUS)) = ?';
            $params[] = $q['status'];
        }
        foreach (['filter'=>'value','second'=>'other'] as $key => $value) {
            if ($q[$key] === '') continue;
            $from .= ' AND (' . $dimensions[$q[$key]] . ') = ?';
            $params[] = $q[$value];
        }
        return [$from, $params];
    }
}

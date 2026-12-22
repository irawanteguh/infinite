<?php
namespace Modules\Klaim\Services;

use App\Libraries\ModuleAccess;
use RuntimeException;

/** Optional physical consolidation of two dedicated, sibling catalogue folders. Never moves grants. */
final class ClaimCatalog
{
    private const TABLE = 'dt01_gen_modules_ms';
    private $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function inventory(bool $lock = false): array
    {
        $suffix = $lock && $this->db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : '';
        $rows = $this->db->query('SELECT modules_id,modules_header_id,modules_name,active,parent,package,def_controller,urut
            FROM '.self::TABLE.' ORDER BY modules_id'.$suffix)->getResultArray();
        $catalog = array_column($rows, null, 'modules_id');
        if (count($catalog) !== count($rows)) throw new RuntimeException('ID katalog ambigu.');
        return $catalog;
    }

    public static function plan(array $catalog, string $keep, string $retire): array
    {
        if ($keep === $retire || !isset($catalog[$keep], $catalog[$retire])) throw new RuntimeException('Pilih dua induk berbeda.');
        $target = $catalog[$keep];
        $source = $catalog[$retire];
        if (($target['modules_header_id'] ?? '') !== ($source['modules_header_id'] ?? '')
            || $source['parent'] !== $target['parent']) throw new RuntimeException('Kedua induk harus setingkat.');
        $parent = (string)($target['modules_header_id'] ?? '');
        $seen = [$keep=>true,$retire=>true];
        while ($parent !== '') {
            if (isset($seen[$parent]) || !isset($catalog[$parent]) || (string)$catalog[$parent]['active'] !== '1') {
                throw new RuntimeException('Struktur induk tidak aman.');
            }
            $seen[$parent] = true;
            $parent = (string)($catalog[$parent]['modules_header_id'] ?? '');
        }
        $after = $catalog;
        $known = array_merge(...array_values(ClaimWorkspace::GROUPS));
        $routes = [];
        $position = 0;
        $moving = [];
        $parents = array_column($catalog,'modules_header_id');
        foreach ([$keep=>'klaim',$retire=>'ur'] as $id=>$package) {
            $folder = $catalog[$id];
            if (trim((string)$folder['def_controller']) !== '' || (string)$folder['active'] !== '1'
                || !in_array(strtolower((string)$folder['package']), ['', $package], true)) {
                throw new RuntimeException('Induk harus folder aktif tanpa controller.');
            }
            $count = 0;
            foreach ($catalog as $childId=>$child) {
                if ((string)$child['modules_header_id'] !== (string)$id) continue;
                $route = ClaimWorkspace::route($child);
                if (!ModuleAccess::hasRoute($child) || !in_array($route,$known,true) || isset($routes[$route])
                    || strtolower($child['package']) !== $package || in_array((string)$childId,$parents,true)) {
                    throw new RuntimeException('Ada submenu bertingkat, campuran atau duplikat. Pertahankan struktur katalog yang ada.');
                }
                $routes[$route] = true;
                ++$count;
                if ($package === 'klaim') $position = max($position,(int)$child['urut']);
                else $moving[] = $child;
            }
            if (!$count) throw new RuntimeException('Induk kosong.');
        }
        foreach ($catalog as $row) {
            if (in_array(ClaimWorkspace::route($row),$known,true)
                && !in_array((string)$row['modules_header_id'],[$keep,$retire],true)) {
                throw new RuntimeException('Ada rute di luar pasangan induk.');
            }
        }
        usort($moving,static fn($a,$b)=>((int)$a['urut']<=>(int)$b['urut']) ?: strcmp($a['modules_id'],$b['modules_id']));
        foreach ($moving as $child) {
            $id = $child['modules_id'];
            $after[$id]['modules_header_id'] = $keep;
            $after[$id]['urut'] = is_string($child['urut']) ? (string)++$position : ++$position;
        }
        $after[$keep]['modules_name'] = 'Claim Intelligence';
        $after[$retire]['active'] = '0';
        $ids = array_merge([$keep,$retire],array_column($moving,'modules_id'));
        return ['keep'=>$keep,'retire'=>$retire,'before'=>array_intersect_key($catalog,array_flip($ids)),
            'after'=>array_intersect_key($after,array_flip($ids))];
    }

    public function run(array $plan, bool $undo = false): void
    {
        if ($this->db->DBDriver === 'MySQLi') {
            $engine = $this->db->query('SELECT ENGINE AS engine FROM information_schema.tables
                WHERE table_schema=DATABASE() AND table_name=?',[self::TABLE])->getRowArray();
            if (($engine['engine'] ?? '') !== 'InnoDB') throw new RuntimeException('Diperlukan katalog transaksional.');
        }
        if (!$this->db->transBegin()) throw new RuntimeException('Transaksi gagal dimulai.');
        try {
            $current = $this->inventory(true);
            $expected = $plan[$undo ? 'after' : 'before'];
            $target = $plan[$undo ? 'before' : 'after'];
            foreach ($expected as $id=>$row) {
                if (($current[$id] ?? null) !== $row) throw new RuntimeException('Katalog berubah, hentikan operasi.');
            }
            // Rebuild from the original state so a modified file cannot change arbitrary route or grant fields.
            $original = array_replace($current, $plan['before']);
            if (self::plan($original,$plan['keep'],$plan['retire']) !== $plan) throw new RuntimeException('Rencana tidak cocok.');
            $folders = [$plan['keep'],$plan['retire']];
            if ($this->db->table('dt01_gen_user_module_access')->whereIn('modules_id',$folders)->countAllResults()) {
                throw new RuntimeException('Folder memiliki grant langsung.');
            }
            foreach ($target as $id=>$row) {
                $changes = array_intersect_key(array_diff_assoc($row,$current[$id]),array_flip(['modules_header_id','modules_name','urut','active']));
                if ($changes && !$this->db->table(self::TABLE)->where('modules_id',$id)->update($changes)) {
                    throw new RuntimeException('Pembaruan katalog gagal.');
                }
            }
            if ($this->inventory() !== array_replace($current,$target) || !$this->db->transStatus()) {
                throw new RuntimeException('Verifikasi akhir gagal.');
            }
            if (!$this->db->transCommit()) throw new RuntimeException('Commit database gagal.');
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}

<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class PurgePeResponses extends BaseCommand
{
    protected $group = 'Patient Experience';
    protected $name = 'pe:purge-responses';
    protected $description = 'Pratinjau atau hapus permanen transaksi SKM, PREM, dan PROM milik satu organisasi.';
    protected $usage = 'pe:purge-responses <group_id> <org_id> [--execute]';
    protected $arguments = [
        'group_id' => 'ID group pemilik transaksi.',
        'org_id' => 'ID organisasi pemilik transaksi.',
    ];
    protected $options = ['--execute' => 'Hapus transaksi yang termasuk dalam cakupan. Tanpa opsi ini hanya menghitung.'];

    private const TABLES = [
        'dt01_pe_prom_response_dt',
        'dt01_pe_prem_response_dt',
        'dt01_pe_skm_response_dt',
        'dt01_pe_prom_response_hd',
        'dt01_pe_prem_response_hd',
        'dt01_pe_skm_response_hd',
    ];

    public function run(array $params)
    {
        $group = $params[0] ?? '';
        $org = $params[1] ?? '';
        if (isset($params[2]) || !preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $group)
            || !preg_match('/\A[A-Za-z0-9_-]{1,64}\z/', $org)) {
            CLI::error('Gunakan php spark pe:purge-responses <group_id> <org_id> [--execute].');
            return EXIT_ERROR;
        }

        $execute = ($params['execute'] ?? CLI::getOption('execute')) === true;
        $scope = ['group_id' => $group, 'org_id' => $org];
        $transaction = false;
        try {
            $db = db_connect();
            $scoped = static fn(string $table) => $db->table($table)->where($scope);
            if (!$db->table('dt01_pe_instrument_ms')->where($scope)->countAllResults()) {
                CLI::error('Master instrumen PE tidak ditemukan untuk group dan organisasi tersebut.');
                return EXIT_ERROR;
            }

            $counts = [];
            CLI::write('Target database: ' . $db->hostname . ' / ' . $db->getDatabase());
            CLI::write($execute ? 'Jumlah baris sebelum penghapusan:' : 'Pratinjau jumlah baris yang akan dihapus:');
            foreach (self::TABLES as $table) {
                $counts[$table] = $scoped($table)->countAllResults();
                CLI::write($table . ': ' . $counts[$table]);
            }
            if (!$execute || !array_sum($counts)) return EXIT_SUCCESS;

            // The deployed PE schema uses MySQL/MariaDB. Refuse a partial purge on non-transactional tables.
            $engineCount = $db->table('information_schema.TABLES')->where('TABLE_SCHEMA', $db->getDatabase())
                ->whereIn('TABLE_NAME', self::TABLES)->where('ENGINE', 'InnoDB')->countAllResults();
            if ($engineCount !== count(self::TABLES) || !$db->transBegin()) {
                CLI::error('Penghapusan memerlukan enam tabel InnoDB dan transaksi database yang aktif.');
                return EXIT_ERROR;
            }
            $transaction = true;

            foreach (self::TABLES as $table) {
                $query = $scoped($table);
                if (substr($table, -3) === '_dt') {
                    $header = substr($table, 0, -3) . '_hd';
                    $query->whereIn('response_id', $scoped($header)->select('response_id'));
                }
                if (!$query->delete() || $db->affectedRows() !== $counts[$table]) {
                    throw new \RuntimeException('Jumlah transaksi berubah atau relasinya tidak konsisten.');
                }
            }
            if (!$db->transStatus() || !$db->transCommit()) {
                throw new \RuntimeException('Transaksi penghapusan tidak dapat dikonfirmasi.');
            }
            $transaction = false;
            CLI::write('Penghapusan selesai. Total baris dihapus: ' . array_sum($counts) . '.', 'green');
            return EXIT_SUCCESS;
        } catch (\Throwable $e) {
            if ($transaction && $db->transRollback()) {
                CLI::error('Penghapusan gagal dan transaksi dibatalkan. Jalankan pratinjau untuk memeriksa ulang cakupan.');
            } else {
                CLI::error('Proses gagal. Periksa koneksi dan skema database, lalu jalankan pratinjau untuk memeriksa jumlah baris.');
            }
            return EXIT_ERROR;
        }
    }
}

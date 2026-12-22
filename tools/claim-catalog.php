<?php
// CLI only. See docs/audit/phase-02.md before running on a verified target.
use Modules\Klaim\Services\ClaimCatalog;
use Modules\Klaim\Services\ClaimWorkspace;

if (PHP_SAPI !== 'cli') exit;
define('FCPATH', dirname(__DIR__).'/public/');
chdir(FCPATH);
require FCPATH.'../app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory,'/').'/bootstrap.php';
(new CodeIgniter\Config\DotEnv(ROOTPATH))->load();
define('ENVIRONMENT', env('CI_ENVIRONMENT','production'));
Config\Services::codeigniter()->initialize();

try {
    $db = Config\Database::connect();
    $catalog = new ClaimCatalog($db);
    $mode = $argv[1] ?? 'inventory';
    if ($mode === 'inventory') {
        foreach ($db->query("SELECT table_name, engine, table_rows AS estimated_rows FROM information_schema.tables
            WHERE table_schema=DATABASE() AND table_name IN ('dt01_gen_modules_ms','dt01_gen_user_module_access',
                'dt01_bpjs_ur_dt','dt01_bpjs_pending_klaim')")->getResultArray() as $table) {
            echo json_encode($table), PHP_EOL;
        }
        foreach ($db->query("SELECT table_name,index_name,GROUP_CONCAT(column_name ORDER BY seq_in_index) AS fields
            FROM information_schema.statistics WHERE table_schema=DATABASE()
            AND table_name IN ('dt01_bpjs_ur_dt','dt01_bpjs_pending_klaim') GROUP BY table_name,index_name")->getResultArray() as $index) {
            echo json_encode($index), PHP_EOL;
        }
        $rows = $catalog->inventory();
        $counts = $db->query('SELECT modules_id, COUNT(*) AS grants_total FROM dt01_gen_user_module_access GROUP BY modules_id')->getResultArray();
        $counts = array_column($counts,'grants_total','modules_id');
        $routes = array_merge(...array_values(ClaimWorkspace::GROUPS));
        foreach ($rows as $id=>$row) {
            if (!in_array(ClaimWorkspace::route($row),$routes,true)) continue;
            echo json_encode($row+['folder'=>$rows[$row['modules_header_id']]['modules_name'] ?? null,
                'grants'=>$counts[$id] ?? 0], JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR),PHP_EOL;
        }
        foreach ($db->query("SELECT table_name,column_name,referenced_table_name FROM information_schema.key_column_usage
            WHERE table_schema=DATABASE() AND (table_name='dt01_gen_modules_ms' OR referenced_table_name='dt01_gen_modules_ms')")->getResultArray() as $key) {
            echo json_encode($key), PHP_EOL;
        }
        exit;
    }
    $dir = WRITEPATH.'claim-catalog/';
    if ($mode === 'plan') {
        $plan = ClaimCatalog::plan($catalog->inventory(), $argv[2] ?? '', $argv[3] ?? '');
        $json = json_encode($plan,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
        $digest = hash('sha256',$json);
        if (!is_dir($dir) && !mkdir($dir,0700)) throw new RuntimeException();
        $path = $dir.$digest.'.json';
        if (!is_file($path) && file_put_contents($path,$json,LOCK_EX) !== strlen($json)) throw new RuntimeException();
        if (!hash_equals($digest,hash_file('sha256',$path))) throw new RuntimeException();
        echo $json, PHP_EOL, 'SHA256 ', $digest, PHP_EOL;
        exit;
    }
    $digest = $argv[2] ?? '';
    if (!in_array($mode,['apply','rollback'],true) || !preg_match('/^[0-9a-f]{64}$/D',$digest)
        || ($argv[3] ?? '') !== '--verified-target') throw new RuntimeException('Periksa parameter CLI.');
    $json = file_get_contents($dir.$digest.'.json');
    if (!is_string($json) || !hash_equals($digest,hash('sha256',$json))) throw new RuntimeException('Backup tidak cocok.');
    $catalog->run(json_decode($json,true,512,JSON_THROW_ON_ERROR), $mode === 'rollback');
    echo "OK\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Operasi dibatalkan. '.(get_class($e) === RuntimeException::class ? $e->getMessage() : 'Periksa target, struktur katalog, dan koneksi.').PHP_EOL);
    exit(1);
}

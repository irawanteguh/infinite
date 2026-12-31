<?php
// php tests/ur/tariff-sync-index.php — isolated fixtures only.
use App\Models\Modelur;
use Modules\Ur\Database\AddTariffComparison;
use Modules\Ur\Models\DataeklaimModel;
use Modules\Ur\Services\TariffComparison;

if (PHP_SAPI !== 'cli') exit;
define('FCPATH', dirname(__DIR__, 2) . '/public/');
chdir(FCPATH);
require FCPATH . '../app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '/') . '/bootstrap.php';
define('ENVIRONMENT', 'testing');
Config\Services::codeigniter()->initialize();
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, get_class($error) . ': ' . $error->getMessage() . ' at line ' . $error->getLine() . PHP_EOL);
    exit(1);
});
require APPPATH . 'Modules/Ur/Database/2026-12-30-000001_AddTariffComparison.php';

$checks = 0;
function verifySyncIndex(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    ++$checks;
}
config('Database')->tests['DBPrefix'] = '';
$db = Config\Database::connect();
if ($db->DBDriver !== 'SQLite3' || $db->getDatabase() !== ':memory:') throw new RuntimeException('Isolated fixture required.');
$db->query('CREATE TABLE dt01_bpjs_ur_dt (kode_rs VARCHAR(20), discharge_date DATETIME, synced TINYINT NOT NULL DEFAULT 0, tarif_rs DECIMAL(18,2), total_tarif DECIMAL(18,2), idrg_total_tarif DECIMAL(18,2), selisih_inacbg DECIMAL(19,2), flag_inacbg VARCHAR(20), selisih_idrg DECIMAL(19,2), flag_idrg VARCHAR(20))');
foreach ([['RS','2026-01-01 00:00:00',0], ['RS','2026-01-01 12:34:56',0], ['RS','2026-01-01 23:59:59',0], ['RS','2026-01-02 00:00:00',0], ['RS',null,0], ['OTHER','2026-01-01 12:34:56',0], ['RS','2025-12-31 23:59:59',1]] as $row) {
    $db->table('dt01_bpjs_ur_dt')->insert(['kode_rs'=>$row[0], 'discharge_date'=>$row[1], 'synced'=>$row[2], 'tarif_rs'=>10,'total_tarif'=>20,'idrg_total_tarif'=>5]);
}
require APPPATH . 'Modules/Ur/Database/2026-12-30-000003_AddTariffSyncIndex.php';
$migration = new Modules\Ur\Database\AddTariffSyncIndex();
$migration->up();
$migration->up();
verifySyncIndex(count($db->getIndexData('dt01_bpjs_ur_dt')) === 1, 'index creation and idempotency');
$model = new DataeklaimModel($db);
$plan = $model->tariffSyncPlan('RS','unsynced',2026);
verifySyncIndex(strpos((string)$db->getLastQuery(), 'DATE(') === false, 'plan groups indexed timestamp without DATE');
verifySyncIndex(array_column($plan,'total','day') === ['2026-01-01'=>3,'2026-01-02'=>1], 'calendar day merge limited to selected year');
verifySyncIndex($model->syncSelectedTariffs('RS','unsynced','2026-01-01',2026) === 3, 'whole day with time boundaries');
verifySyncIndex(strpos((string)$db->getLastQuery(), 'DATE(') === false, 'standard batch uses indexable date range');
verifySyncIndex($db->table('dt01_bpjs_ur_dt')->where('discharge_date','2026-01-02 00:00:00')->get()->getRowArray()['synced'] == 0, 'next midnight excluded');
verifySyncIndex($db->table('dt01_bpjs_ur_dt')->where('kode_rs','OTHER')->get()->getRowArray()['synced'] == 0, 'hospital boundary preserved');
foreach (['undated','2025-12-31'] as $invalidDay) {
    try { $model->syncSelectedTariffs('RS','all',$invalidDay,2026); throw new RuntimeException('Out of year batch accepted'); }
    catch (InvalidArgumentException $e) { ++$checks; }
}
verifySyncIndex($db->table('dt01_bpjs_ur_dt')->where('discharge_date',null)->get()->getRowArray()['synced'] == 0, 'missing date left untouched');
verifySyncIndex($db->table('dt01_bpjs_ur_dt')->where('discharge_date','2025-12-31 23:59:59')->get()->getRowArray()['selisih_inacbg'] === null, 'other year flags left untouched');
verifySyncIndex($model->syncSelectedTariffs('RS','synced','2026-01-01',2026) === 0, 'repeat remains idempotent');
verifySyncIndex(array_sum(array_column($model->tariffSyncPlan('RS','all',2026),'total')) === 4, 'all statuses limited to chosen year');
verifySyncIndex(array_sum(array_column($model->tariffSyncPlan('RS','synced',2026),'total')) === 3, 'synced selection limited to chosen year');
$migration->down();
verifySyncIndex(!$db->getIndexData('dt01_bpjs_ur_dt') && $db->table('dt01_bpjs_ur_dt')->countAllResults() === 7, 'rollback removes only index');
echo "PASS $checks sync index checks (isolated SQLite).\n";

<?php
// php tests/ur/tariff-comparison.php — isolated in-memory fixtures only.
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
function checkTariff(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    ++$checks;
}

config('Database')->tests['DBPrefix'] = '';
$db = Config\Database::connect();
if ($db->DBDriver !== 'SQLite3' || $db->getDatabase() !== ':memory:') throw new RuntimeException('Isolated fixture required.');
$db->initialize();
$db->connID->createFunction('DATE_FORMAT', static function ($value) {
    return $value === null ? null : date('d.m.Y', strtotime($value));
}, 2);
$db->query('CREATE TABLE dt01_bpjs_ur_dt (kode_rs VARCHAR(20), sep VARCHAR(100), ptd DECIMAL(5,0),
    discharge_date DATETIME, admission_date DATETIME, tarif_rs DECIMAL(18,2), total_tarif DECIMAL(18,2),
    idrg_total_tarif DECIMAL(18,2), nokartu VARCHAR(20), mrn VARCHAR(20), los INT,
    nama_pasien VARCHAR(50), dpjp VARCHAR(50), diaglist VARCHAR(50), proclist VARCHAR(50))');
$year = (int) date('Y');
$seed = static function ($sep, $rs, $ina, $idrg, $hospital = 'RS', $date = null, $service = '1') use ($db, $year): void {
    $db->table('dt01_bpjs_ur_dt')->insert([
        'KODE_RS' => $hospital, 'SEP' => $sep, 'PTD' => $service,
        'DISCHARGE_DATE' => $date ?? "$year-01-15", 'ADMISSION_DATE' => "$year-01-10",
        'TARIF_RS' => $rs, 'TOTAL_TARIF' => $ina, 'IDRG_TOTAL_TARIF' => $idrg,
        'NAMA_PASIEN' => 'Fixture', 'MRN' => 'SYNTHETIC',
    ]);
};
$seed('equal', '0', '0', '0');
$seed('higher', '100.10', '100.11', '105.25');
$seed('lower', '120.50', '110.25', '119.49');
$seed('missing-rs', null, '10', '20');
$seed('missing-ina', '10', null, '0');
$seed('missing-idrg', '10', '10', null);
$seed('other-month', '10', '20', '5', 'RS', "$year-02-01");
$seed('other-service', '10', '20', '5', 'RS', "$year-01-15", '2');
$seed('other-year', '10', '20', '5', 'RS', ($year - 1) . '-01-15');
$seed('higher', '500', '999', '999', 'OTHER');
$seed('year-end', '10', '20', '5', 'RS', "$year-12-31 23:59:59");
$seed('next-year', '10', '20', '5', 'RS', ($year + 1) . '-01-01');
$model = new DataeklaimModel($db);

checkTariff(!TariffComparison::available($db), 'pre-migration schema');
$page = $model->page('RS', $year, 0, 10, '', true, '1', 1);
checkTariff($page['recordsTotal'] === 6 && $page['recordsFiltered'] === 6, 'page scope before migration');
$rows = array_column($page['data'], null, 'sep');
checkTariff($rows['equal']['flag_inacbg'] === 'Sama' && $rows['equal']['flag_idrg'] === 'Sama', 'zero is comparable');
checkTariff(abs($rows['higher']['selisih_inacbg'] - 0.01) < 0.000001 && $rows['higher']['flag_inacbg'] === 'Lebih tinggi', 'cent difference');
checkTariff($rows['lower']['flag_inacbg'] === 'Lebih rendah' && $rows['lower']['selisih_idrg'] < 0, 'negative difference');
checkTariff($rows['missing-rs']['flag_inacbg'] === null && $rows['missing-rs']['selisih_idrg'] === null, 'missing hospital');
checkTariff($rows['missing-ina']['flag_inacbg'] === null && $rows['missing-ina']['flag_idrg'] === 'Lebih rendah', 'independent missing operand');
try {
    $model->syncTariffComparison('RS', $year, '1', 1);
    throw new RuntimeException('missing schema accepted');
} catch (DomainException $e) { ++$checks; }

$import = new Modelur($db);
checkTariff($import->insertstatusur(['KODE_RS' => 'RS', 'SEP' => 'pre-migration', 'TARIF_RS' => '2', 'TOTAL_TARIF' => '3']), 'legacy import before migration');
$migration = new AddTariffComparison();
$migration->up();
$migration->up();
checkTariff(TariffComparison::available($db), 'idempotent migration');
checkTariff(count($db->getFieldNames('dt01_bpjs_ur_dt')) === 19, 'four columns only');
checkTariff($model->syncTariffComparison('RS', $year, '1', 1) === 5, 'backfill changes only comparable rows');
$stored = $db->table('dt01_bpjs_ur_dt')->where('KODE_RS', 'RS')->where('SEP', 'higher')->get()->getRowArray();
checkTariff($stored['flag_inacbg'] === 'Lebih tinggi' && abs($stored['selisih_inacbg'] - 0.01) < 0.000001, 'persisted INA comparison');
checkTariff($stored['flag_idrg'] === 'Lebih tinggi' && abs($stored['selisih_idrg'] - 5.15) < 0.000001, 'persisted iDRG comparison');
checkTariff($model->syncTariffComparison('RS', $year, '1', 1) === 0, 'repeat is idempotent');
foreach (['other-month', 'other-service', 'other-year', 'year-end', 'next-year'] as $sep) {
    checkTariff($db->table('dt01_bpjs_ur_dt')->where('SEP', $sep)->get()->getRowArray()['flag_inacbg'] === null, 'outside active filters');
}
checkTariff($db->table('dt01_bpjs_ur_dt')->where('KODE_RS', 'OTHER')->get()->getRowArray()['flag_inacbg'] === null, 'tenant isolation');
$db->table('dt01_bpjs_ur_dt')->where('KODE_RS', 'RS')->where('SEP', 'higher')->update(['TOTAL_TARIF' => null]);
checkTariff($model->syncTariffComparison('RS', $year, '1', 1) === 1, 'changed source resynchronized');
$stored = $db->table('dt01_bpjs_ur_dt')->where('KODE_RS', 'RS')->where('SEP', 'higher')->get()->getRowArray();
checkTariff($stored['selisih_inacbg'] === null && $stored['flag_inacbg'] === null && $stored['flag_idrg'] === 'Lebih tinggi', 'stale comparison cleared independently');
checkTariff($model->syncTariffComparison('RS', $year, '1', 12) === 1, 'last timestamp in year included');
checkTariff($model->syncTariffComparison('RS', $year, '2') === 1, 'service filter');
checkTariff($model->syncTariffComparison('RS', $year, '', 2) === 1, 'month filter');
checkTariff($model->syncTariffComparison('RS', $year - 1) === 1, 'year filter');
checkTariff($model->syncTariffComparison('EMPTY', $year) === 0, 'empty scope');

$import = new Modelur($db);
$data = ['KODE_RS' => 'RS', 'SEP' => 'imported', 'TARIF_RS' => '100.10', 'TOTAL_TARIF' => '100.11', 'IDRG_TOTAL_TARIF' => '100.09'];
checkTariff($import->insertstatusur($data), 'import with comparison');
$stored = $db->table('dt01_bpjs_ur_dt')->where('SEP', 'imported')->get()->getRowArray();
checkTariff($stored['flag_inacbg'] === 'Lebih tinggi' && $stored['flag_idrg'] === 'Lebih rendah', 'new import flags');
$data['SEP'] = 'higher';
$data['TOTAL_TARIF'] = '100.10';
$data['IDRG_TOTAL_TARIF'] = null;
checkTariff($import->updatestatusur('higher', $data), 'reimport recalculates');
$stored = $db->table('dt01_bpjs_ur_dt')->where('KODE_RS', 'RS')->where('SEP', 'higher')->get()->getRowArray();
checkTariff($stored['flag_inacbg'] === 'Sama' && $stored['selisih_inacbg'] == 0 && $stored['flag_idrg'] === null, 'reimport equality and missing');
checkTariff($db->table('dt01_bpjs_ur_dt')->where('KODE_RS', 'OTHER')->get()->getRowArray()['total_tarif'] == 999, 'reimport same SEP tenant isolation');
checkTariff(count($import->cekdatastatusur('higher', 'RS')) === 1 && !$import->cekdatastatusur('higher', 'MISSING'), 'import lookup scoped');
foreach ([['', $year, '', 0], ['RS', 2013, '', 0], ['RS', $year + 1, '', 0], ['RS', $year, '9', 0], ['RS', $year, '', 13]] as $scope) {
    try {
        $model->syncTariffComparison(...$scope);
        throw new RuntimeException('invalid scope accepted');
    } catch (InvalidArgumentException $e) { ++$checks; }
}

// Exercise the controller with synthetic requests and a recording model, never live storage.
$recording = new class {
    public $calls = [];
    public function syncSelectedTariffs(...$scope): int { $this->calls[] = $scope; return 7; }
};
$session = new class {
    public $values = ['loggedin' => true, 'koders' => 'RS'];
    public function get($key) { return $this->values[$key] ?? null; }
};
$controller = new class($recording, $session) extends Modules\Ur\Controllers\Dataeklaim {
    public function __construct($model, $session) { $this->md = $model; $this->session = $session; }
};
$call = static function (string $method, array $post = [], bool $validToken = true) use ($controller) {
    $request = new CodeIgniter\HTTP\IncomingRequest(config('App'), new CodeIgniter\HTTP\SiteURI(config('App'), 'ur/dataeklaim/synctariffs'), null, new CodeIgniter\HTTP\UserAgent());
    $request->setMethod($method);
    $security = config('Security');
    $token = str_repeat('a', 32);
    if ($validToken) $post[$security->tokenName] = $token;
    $request->setGlobal('post', $post);
    $request->setGlobal('cookie', [config('Cookie')->prefix . $security->cookieName => $token]);
    Config\Services::injectMock('request', $request);
    Config\Services::injectMock('security', new CodeIgniter\Security\Security($security));
    return $controller->synctariffs();
};
checkTariff($call('get')->getStatusCode() === 405 && !$recording->calls, 'GET cannot write');
$session->values['loggedin'] = false;
checkTariff($call('post')->getStatusCode() === 403 && !$recording->calls, 'login required');
$session->values = ['loggedin' => true];
checkTariff($call('post')->getStatusCode() === 403 && !$recording->calls, 'session hospital required');
$session->values['koders'] = 'RS';
$valid = ['selection' => 'all', 'day' => $year . '-01-15', 'year' => (string)$year];
checkTariff($call('post', $valid, false)->getStatusCode() === 403 && !$recording->calls, 'CSRF required');
foreach (['selection' => 'invalid', 'day' => 'invalid', 'selection-array' => []] as $key => $value) {
    checkTariff($call('post', array_merge($valid, [$key === 'selection-array' ? 'selection' : $key => $value]))->getStatusCode() === 422 && !$recording->calls, 'invalid request filter rejected');
}
$response = $call('post', $valid + ['kode_rs' => 'OTHER', 'search' => ['value' => 'ignored']]);
$body = json_decode($response->getBody(), true);
checkTariff($response->getStatusCode() === 200 && $body['updated'] === 7 && $body['responseCode'] === '00', 'sync response');
checkTariff($recording->calls === [['RS', 'all', $year . '-01-15', $year]], 'controller uses session hospital and validated filters');
checkTariff(isset($body['csrfName'], $body['csrfHash']) && $body['csrfHash'] !== str_repeat('a', 32), 'rotated CSRF returned');

require APPPATH . 'Modules/Ur/Database/2026-12-30-000002_AddTariffSyncStatus.php';
$statusMigration = new Modules\Ur\Database\AddTariffSyncStatus();
$statusMigration->up();
require APPPATH . 'Modules/Ur/Database/2026-12-30-000004_RenameSynced.php';
$renameStatus = new Modules\Ur\Database\RenameSynced();
$renameStatus->up();
checkTariff($db->table('dt01_bpjs_ur_dt')->where('SEP', 'equal')->get()->getRowArray()['synced'] == 1, 'legacy result recognized');
checkTariff($db->table('dt01_bpjs_ur_dt')->where('SEP', 'missing-rs')->get()->getRowArray()['synced'] == 0, 'legacy null result remains unknown');
$plan = $model->tariffSyncPlan('RS', 'unsynced', $year);
checkTariff(array_sum(array_column($plan, 'total')) >= 3, 'unsynced scope covers selected year');
foreach ($plan as $batch) $model->syncSelectedTariffs('RS', 'unsynced', $batch['day'], $year);
checkTariff(!$model->tariffSyncPlan('RS', 'unsynced', $year), 'null results marked processed');
checkTariff(array_sum(array_column($model->tariffSyncPlan('RS', 'synced', $year), 'total')) === $model->page('RS', $year, 0, 10, '', true)['recordsTotal'], 'synced count limited to selected year');
checkTariff($db->table('dt01_bpjs_ur_dt')->where('KODE_RS', 'OTHER')->get()->getRowArray()['synced'] == 0, 'selection preserves tenant');
checkTariff($model->syncSelectedTariffs('RS', 'synced', $year . '-01-15', $year) === 0, 'synced repeat preserves matching values');
$renameStatus->down();
$statusMigration->down();
$migration->down();
checkTariff(!TariffComparison::available($db) && $db->table('dt01_bpjs_ur_dt')->countAllResults() === 14, 'rollback preserves source rows');
echo "PASS $checks tariff comparison checks (isolated SQLite fixtures).\n";

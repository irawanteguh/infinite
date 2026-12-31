<?php
// php -d extension=php_sqlite3.dll tests/ur/dashboard.php
if (PHP_SAPI !== 'cli') exit;
define('FCPATH', dirname(__DIR__, 2) . '/public/');
chdir(FCPATH);
require '../app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '/') . '/bootstrap.php';
define('ENVIRONMENT', 'testing');
Config\Services::codeigniter()->initialize();
require __DIR__ . '/../klaim/analytics-fixture.php';
set_exception_handler(static function (Throwable $e): void {
    fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . PHP_EOL);
    exit(1);
});
config('Database')->tests['DBPrefix'] = '';
$db = Config\Database::connect();
if ($db->DBDriver !== 'SQLite3' || $db->getDatabase() !== ':memory:') throw new RuntimeException('Isolated fixture required.');
seedAnalytics($db);
$db->table('dt01_bpjs_ur_dt')->where('kode_rs','RS')->update(['flag_inacbg'=>null,'selisih_inacbg'=>null]);
$db->table('dt01_bpjs_ur_dt')->where('kode_rs','RS')->where('sep','S1')->update(['flag_inacbg'=>'Sama','selisih_inacbg'=>0]);
$db->table('dt01_bpjs_ur_dt')->where('kode_rs','RS')->where('sep','S2')->update(['flag_inacbg'=>'Lebih rendah','selisih_inacbg'=>-7.25]);
$model = new Modules\Ur\Models\DashboardModel($db);
$year = (int)date('Y');
$rows = $model->dataraweklaim('RS',$year);
$checks = 0;
$verify = static function ($condition, string $label) use (&$checks): void {
    if (!$condition) throw new RuntimeException($label);
    ++$checks;
};
$sum = static function (string $field) use (&$rows) { return array_sum(array_column($rows,$field)); };
$verify($sum('jumlah_kasus')===6,'hospital and year scope');
$verify($sum('negative_cases')===1,'negative cases use stored flag despite opposite source tariffs');
$verify(abs($sum('negative_gap')-7.25)<0.00001,'negative gap uses stored decimal');
$verify($sum('tarif_rs')==360 && $sum('total_tarif')==370,'source totals unchanged');
$verify($sum('short_stay')===1 && $sum('long_sl1')===1,'clinical aggregates unchanged');
$verify($sum('obat')==31,'component aggregate unchanged');
$keys=array_map(static function($row){return [$row->periode,(int)$row->ptd,(string)$row->sl];},$rows);
$sorted=$keys;sort($sorted);
$verify($keys===$sorted,'monthly service severity ordering');
$db->table('dt01_bpjs_ur_dt')->where('kode_rs','RS')->update(['flag_inacbg'=>null,'selisih_inacbg'=>null]);
$rows=$model->dataraweklaim('RS',$year);
$verify($sum('negative_cases')===0,'unavailable flags not counted as negative');
$verify(count(array_filter($rows,static function($row){return $row->negative_gap!==null;}))===0,'unavailable gaps remain null');
$scope=['fixture-group','fixture-org','fixture-user','fixture-session'];
Config\Services::injectMock('cache', new CodeIgniter\Test\Mock\MockCache());
$cached=$model->dataraweklaim('RS',$year,$scope,true);
$db->table('dt01_bpjs_ur_dt')->where('kode_rs','RS')->where('sep','S1')->update(['tarif_rs'=>999]);
$verify($model->dataraweklaim('RS',$year,$scope)==$cached,'cache avoids repeat query');
$fresh=$model->dataraweklaim('RS',$year,$scope,true);
$verify($fresh!=$cached,'refresh reads source');
$verify($model->dataraweklaim('UNKNOWN',$year)===[],'empty hospital scope');

$db->table('dt01_bpjs_ur_dt')->where('kode_rs','RS')->where('sep','S1')
    ->update(['diaglist'=>' a01 ;A01; B03; ', 'proclist'=>'01;01; 02 ;']);
$db->query('CREATE TABLE dt01_icd_code (ICD_CODE VARCHAR(20), CODE_TYPE VARCHAR(20), DESCRIPTION VARCHAR(200))');
$db->table('dt01_icd_code')->insertBatch([
    ['ICD_CODE'=>'A01','CODE_TYPE'=>'DIAGNOSIS','DESCRIPTION'=>'Synthetic diagnosis name'],
    ['ICD_CODE'=>'01','CODE_TYPE'=>'PROCEDURE','DESCRIPTION'=>'Synthetic procedure name'],
    ['ICD_CODE'=>'01','CODE_TYPE'=>'DIAGNOSIS','DESCRIPTION'=>'Different diagnosis sharing a code'],
    ['ICD_CODE'=>'C03','CODE_TYPE'=>'DIAGNOSIS','DESCRIPTION'=>'Conflicting edition one'],
    ['ICD_CODE'=>'C03','CODE_TYPE'=>'DIAGNOSIS','DESCRIPTION'=>'Conflicting edition two'],
]);
$codes=$model->codeRankings('RS',$year,$scope,true);
$namedDiagnosis=array_values(array_filter($codes,static function($row){return $row['kind']==='diagnosis' && $row['code']==='A01';}));
$namedProcedure=array_values(array_filter($codes,static function($row){return $row['kind']==='procedure' && $row['code']==='01';}));
$verify($namedDiagnosis[0]['name']==='Synthetic diagnosis name','diagnosis name resolved from master');
$verify($namedProcedure[0]['name']==='Synthetic procedure name','procedure name does not use matching diagnosis code');
$verify(!array_filter($codes,static function($row){return in_array($row['code'],['B03','C03'],true) && $row['name']!==null;}),'missing or conflicting descriptions remain unavailable');
$countCode=static function ($kind,$code,$month=null,$service=null) use (&$codes): int {
    return array_sum(array_column(array_filter($codes,static function ($row) use ($kind,$code,$month,$service) {
        return $row['kind']===$kind && $row['code']===$code
            && ($month===null || $row['periode']===$month)
            && ($service===null || $row['ptd']===$service);
    }), 'count'));
};
$verify($countCode('diagnosis','A01')===2,'normalize and deduplicate diagnosis within source row');
$verify($countCode('diagnosis','B03')===1,'secondary diagnoses included');
$verify($countCode('procedure','01')===2 && $countCode('procedure','02')===3,'procedure tokens count once per source row');
$verify($countCode('diagnosis','A01',1,'1')===1 && $countCode('diagnosis','A01',3,'2')===1,'month and service preserved for local filtering');
$verify($countCode('diagnosis','Z99')===0 && $countCode('procedure','99')===0,'ranking excludes other hospitals and years');
$verify(!array_filter($codes,static function($row){return $row['code']==='';}),'empty codes excluded');
$verify($model->codeRankings('UNKNOWN',$year,$scope,true)===[],'ranking empty hospital scope');
$cachedCodes=$codes;
$db->table('dt01_bpjs_ur_dt')->where('kode_rs','RS')->where('sep','S1')->update(['diaglist'=>'D04']);
$verify($model->codeRankings('RS',$year,$scope)===$cachedCodes,'ranking cache preserves result');
$codes=$model->codeRankings('RS',$year,$scope,true);
$verify($countCode('diagnosis','D04')===1 && $countCode('diagnosis','B03')===0,'ranking refresh reads source changes');

$db->query('CREATE TABLE dt01_inacbg_cw_ranap_ms (fs_kd_inacbg VARCHAR(16), fn_nilai_cw REAL)');
$db->query('CREATE TABLE dt01_inacbg_cw_rajal_ms (fs_kd_inacbg VARCHAR(16), fn_nilai_cw REAL)');
$db->query("INSERT INTO dt01_inacbg_cw_ranap_ms VALUES ('G1',2),('G2',4)");
$db->query("INSERT INTO dt01_inacbg_cw_rajal_ms VALUES ('G1',7),('G2',9)");
$db->table('dt01_bpjs_ur_dt')->insert(['kode_rs'=>'RS','discharge_date'=>"$year-01-02",'ptd'=>'1','inacbg'=>'G1']);
$cmiModel=new Modules\Ur\Models\CasemixindexModel($db);
$cmi=$cmiModel->chart('RS',$year,$scope,true);
$cmiValue=static function($month,$service) use (&$cmi) {
    foreach ($cmi as $row) if ((int)$row->month===$month && (string)$row->ptd===$service) return (float)$row->cmi;
    return null;
};
$verify(abs($cmiValue(1,'1')-8/3)<0.00001,'CMI uses episode-weighted inpatient weights within hospital and year');
$verify($cmiValue(3,'2')===8.0,'CMI uses outpatient weight master separately');
$verify($cmiValue(12,'1')===null && $cmiValue(2,'1')===null,'missing master matches and absent months have no CMI');
$cachedCmi=$cmi;
$db->table('dt01_inacbg_cw_ranap_ms')->where('fs_kd_inacbg','G1')->update(['fn_nilai_cw'=>5]);
$verify($cmiModel->chart('RS',$year,$scope)==$cachedCmi,'CMI chart cache preserves results');
$cmi=$cmiModel->chart('RS',$year,$scope,true);
$verify(abs($cmiValue(1,'1')-14/3)<0.00001,'CMI refresh bypasses cache');
$verify($cmiModel->chart('UNKNOWN',$year,$scope,true)===[],'CMI chart isolates hospital scope');
echo "PASS $checks dashboard checks (isolated SQLite).\n";

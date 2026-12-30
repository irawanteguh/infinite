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
function verifyStored(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    ++$checks;
}
config('Database')->tests['DBPrefix'] = '';
$db = Config\Database::connect();
if ($db->DBDriver !== 'SQLite3' || $db->getDatabase() !== ':memory:') throw new RuntimeException('Isolated fixture required.');
$db->initialize();
$db->connID->createFunction('MONTH', static function ($d) { return (int) substr($d,5,2); },1);
$db->connID->createFunction('DATE_FORMAT', static function ($d,$f) { return $d === null ? null : date('d.m.Y',strtotime($d)); },2);
$db->connID->createFunction('LPAD', static function ($v,$length,$pad) { return str_pad($v,$length,$pad,STR_PAD_LEFT); },3);
$db->query('CREATE TABLE dt01_bpjs_ur_dt (kode_rs TEXT,discharge_date TEXT,admission_date TEXT,ptd TEXT,dpjp TEXT,sep TEXT,mrn TEXT,nama_pasien TEXT,nokartu TEXT,diaglist TEXT,proclist TEXT,tarif_rs NUMERIC,total_tarif NUMERIC,idrg_total_tarif NUMERIC,selisih_inacbg NUMERIC,flag_inacbg TEXT,selisih_idrg NUMERIC,flag_idrg TEXT)');
$year = (int) date('Y');
foreach ([['NEG',10,20,-7.25,'Lebih rendah'],['POS',100,20,3.50,'Lebih tinggi'],['NULL',10,30,null,null]] as $fixture) {
    $db->table('dt01_bpjs_ur_dt')->insert(['kode_rs'=>'RS','discharge_date'=>"$year-01-15",'admission_date'=>"$year-01-10",'ptd'=>'1','dpjp'=>'Fixture','sep'=>$fixture[0],'tarif_rs'=>$fixture[1],'total_tarif'=>$fixture[2],'idrg_total_tarif'=>50,'selisih_inacbg'=>$fixture[3],'flag_inacbg'=>$fixture[4],'selisih_idrg'=>8.75,'flag_idrg'=>'Sama']);
}
$db->table('dt01_bpjs_ur_dt')->insert(['kode_rs'=>'OTHER','discharge_date'=>"$year-01-15",'flag_inacbg'=>'Lebih tinggi','selisih_inacbg'=>999]);
$db->table('dt01_bpjs_ur_dt')->insert(['kode_rs'=>'RS','discharge_date'=>($year-1).'-01-15','flag_inacbg'=>'Lebih tinggi','selisih_inacbg'=>999]);
foreach ([[new Modules\Ur\Models\TarifpositifModel($db),'positive','POS',3.5,'Lebih tinggi'],[new Modules\Ur\Models\TarifnegatifModel($db),'negative','NEG',-7.25,'Lebih rendah']] as [$model,$prefix,$sep,$gap,$flag]) {
    $summary=$model->summary('RS',$year);
    verifyStored(count($summary)===1 && $summary[0]->all_episodes==3,'scope and denominator preserved');
    verifyStored($summary[0]->{$prefix.'_episodes'}==1,'stored flag determines cohort');
    verifyStored((float)$summary[0]->{$prefix.'_gap'}===$gap,'summary uses stored gap despite different source tariffs');
    $cases=$model->cases('RS',$year,1,'1','',0,25,'gap');
    verifyStored($cases['total']===1 && $cases['rows'][0]->sep===$sep,'cases filter stored flag');
    verifyStored((float)$cases['rows'][0]->selisih_inacbg===$gap && $cases['rows'][0]->flag_inacbg===$flag,'stored INA fields returned');
    verifyStored((float)$cases['rows'][0]->selisih_idrg===8.75 && $cases['rows'][0]->flag_idrg==='Sama','stored iDRG fields returned');
    $raw=$model->rawdata('RS',$year);
    verifyStored(count($raw)===1 && $raw[0]->sep===$sep && (float)$raw[0]->selisih_inacbg===$gap,'legacy endpoint uses stored data');
    verifyStored($model->cases('RS',$year,1,'2','',0,25,'gap')['total']===0,'service filter preserved');
}
echo "PASS $checks stored tariff checks (isolated SQLite).\n";

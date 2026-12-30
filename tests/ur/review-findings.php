<?php
// php tests/ur/review-findings.php — isolated fixtures only.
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

$checks=0;
function verifyReview(bool $ok,string $label): void { global $checks; if (!$ok) throw new RuntimeException($label); ++$checks; }
config('Database')->tests['DBPrefix']='';
$db=Config\Database::connect();
$db->initialize();
$db->connID->createFunction('YEAR',static fn($date)=>(int)substr((string)$date,0,4),1);
if ($db->DBDriver!=='SQLite3' || $db->getDatabase()!==':memory:') throw new RuntimeException('Isolated database required.');
require APPPATH.'Modules/Ur/Database/2026-12-30-000005_CreateReviewFindings.php';
$migration=new Modules\Ur\Database\CreateReviewFindings();
$migration->up();
$migration->up();
$store=new Modules\Ur\Models\ReviewFindingModel($db);
verifyReview($store->ready(),'schema ready and idempotent');
$db->query('CREATE TABLE dt01_bpjs_ur_dt (kode_rs TEXT,sep TEXT,mrn TEXT,admission_date TEXT,discharge_date TEXT,tarif_rs NUMERIC,total_tarif NUMERIC,idrg_total_tarif NUMERIC,selisih_inacbg NUMERIC,flag_inacbg TEXT,selisih_idrg NUMERIC,flag_idrg TEXT,ptd TEXT,nama_pasien TEXT,dpjp TEXT,diaglist TEXT,proclist TEXT,inacbg TEXT,vent_hour NUMERIC,los NUMERIC,sl TEXT,icu_indikator TEXT,icu_los NUMERIC,in_sp TEXT,in_sr TEXT,in_si TEXT,in_sd TEXT,c2 TEXT,synced INTEGER NOT NULL DEFAULT 0)');
$year=(int)date('Y');
$episode=['sep'=>'SYNTHETIC','mrn'=>'FIXTURE','admission_date'=>"$year-01-10 00:00:00",'discharge_date'=>"$year-01-15 00:00:00",'ptd'=>'1','diaglist'=>'R00','proclist'=>'','nama_pasien'=>'Fixture','dpjp'=>'Fixture','tarif_rs'=>10,'total_tarif'=>20,'idrg_total_tarif'=>30,'selisih_inacbg'=>10,'flag_inacbg'=>'Lebih tinggi','selisih_idrg'=>20,'flag_idrg'=>'Lebih tinggi'];
$db->table('dt01_bpjs_ur_dt')->insert(['kode_rs'=>'RS']+array_intersect_key($episode,array_flip(['sep','mrn','admission_date','discharge_date','tarif_rs','total_tarif','idrg_total_tarif','selisih_inacbg','flag_inacbg','selisih_idrg','flag_idrg'])));
$version=Modules\Ur\Models\ReviewFindingModel::ruleVersion();
$hash=Modules\Ur\Models\ReviewFindingModel::inputHash($episode,[]);
$findings=[['category'=>'data','rule_code'=>'test.data','title'=>'Prosedur kosong','note'=>'Konfirmasi tindakan.'],['category'=>'topup','rule_code'=>'test.topup','title'=>'Kandidat','note'=>'Belum di entry.','entry_status'=>'Belum di entry']];
$store->saveCheck('RS','PPK',$year,$episode,$findings,$hash,$version);
$filters=['year'=>$year,'month'=>0,'service'=>'','category'=>'','after'=>''];
$result=$store->queue('RS','PPK',$filters);
verifyReview(count($result['rows'])===1 && count($result['rows'][0]['findings'])===2,'stored findings rendered');
verifyReview($result['rows'][0]['findings'][0]['review_status']==='belum_ditinjau','default review state');
$id=$result['rows'][0]['findings'][0]['finding_id'];
verifyReview($store->setStatus('RS','PPK',$id,'selesai','fixture-user'),'status update');
$store->saveCheck('RS','PPK',$year,$episode,$findings,$hash,$version);
$result=$store->queue('RS','PPK',$filters);
verifyReview($result['rows'][0]['findings'][0]['review_status']==='selesai','same input retains review state');
verifyReview(count($store->existing('RS','PPK',$year,['SYNTHETIC']))===1,'fingerprint lookup');
verifyReview(!$store->queue('OTHER','PPK',$filters)['rows'] && !$store->queue('RS','OTHER',$filters)['rows'],'hospital and provider isolation');
try { $store->setStatus('OTHER','PPK',$id,'selesai','fixture'); throw new RuntimeException('Foreign status accepted'); } catch (DomainException $e) { ++$checks; }
try { $store->setStatus('RS','PPK',$id,'invalid','fixture'); throw new RuntimeException('Invalid status accepted'); } catch (InvalidArgumentException $e) { ++$checks; }
verifyReview(count($store->queue('RS','PPK',array_merge($filters,['category'=>'topup']))['rows'])===1,'pending topup scope');
verifyReview(!$store->queue('RS','PPK',array_merge($filters,['month'=>2]))['rows'],'month scope');
verifyReview(!$store->queue('RS','PPK',array_merge($filters,['service'=>'2']))['rows'],'service scope');
$none=$episode; $none['sep']='NO-FINDINGS';
$store->saveCheck('RS','PPK',$year,$none,[],Modules\Ur\Models\ReviewFindingModel::inputHash($none,[]),$version);
verifyReview(count($store->queue('RS','PPK',$filters)['rows'])===1,'empty inspection not shown as finding');
$trend=$store->trend('RS','PPK',$year,'');
verifyReview($trend[1]['episodes']===2 && $trend[1]['data']===1 && $trend[1]['topup']===1,'stored trend denominator includes clear episodes');
verifyReview(Modules\Ur\Models\ReviewFindingModel::inputHash($episode,[['status'=>'PENDING']])!==$hash,'BAHV changes fingerprint');
$changed=$episode; $changed['diaglist']='A00';
$store->saveCheck('RS','PPK',$year,$changed,$findings,Modules\Ur\Models\ReviewFindingModel::inputHash($changed,[]),$version);
verifyReview($store->queue('RS','PPK',$filters)['rows'][0]['findings'][0]['review_status']==='belum_ditinjau','changed source resets status');
$db->table(Modules\Ur\Models\ReviewFindingModel::CHECKS)->where('sep','SYNTHETIC')->update(['is_current'=>0]);
verifyReview(!$store->queue('RS','PPK',$filters)['rows'],'stale results hidden');
try { $store->setStatus('RS','PPK',$id,'selesai','fixture'); throw new RuntimeException('Stale status accepted'); } catch (DomainException $e) { ++$checks; }
$db->table(Modules\Ur\Models\ReviewFindingModel::CHECKS)->where('sep','SYNTHETIC')->update(['is_current'=>1,'rule_version'=>'old']);
verifyReview(!$store->queue('RS','PPK',$filters)['rows'],'old rule version hidden');
$db->table(Modules\Ur\Models\ReviewFindingModel::CHECKS)->where('sep','SYNTHETIC')->update(['rule_version'=>$version]);
$before=$db->table(Modules\Ur\Models\ReviewFindingModel::FINDINGS)->countAllResults();
$db->query("CREATE TRIGGER reject_review_insert BEFORE INSERT ON dt01_bpjs_ur_review_findings BEGIN SELECT RAISE(ABORT, 'fixture'); END");
$rejected=false;
try { $store->saveCheck('RS','PPK',$year,$episode,$findings,'changed-hash',$version); } catch (Throwable $e) { $rejected=true; }
verifyReview($rejected,'failed write rejected regardless of driver exception type');
verifyReview($db->table(Modules\Ur\Models\ReviewFindingModel::FINDINGS)->countAllResults()===$before,'failed rebuild rolled back');
$db->query('DROP TRIGGER reject_review_insert');
$db->query('CREATE TABLE dt01_bpjs_pending_klaim (NOSEP TEXT,KODEPPK TEXT,STATUS TEXT,ALGORITMA TEXT,KETERANGAN_VERIFIKASI TEXT,TGLVERIF TEXT)');
$db->table('dt01_bpjs_ur_dt')->where('sep','SYNTHETIC')->update(['ptd'=>'1','diaglist'=>'R00','proclist'=>'','inacbg'=>'TEST','sl'=>'I','los'=>3,'icu_indikator'=>'0']);
$pipeline=new Modules\Ur\Models\InternalReviewModel($db);
verifyReview($pipeline->buildPlan('RS',$year,'')===1,'build plan is hospital-scoped');
$first=$pipeline->buildBatch('RS','PPK',$year,'','');
verifyReview($first['processed']===1 && $first['computed']===1,'pipeline computes changed episode');
$second=$pipeline->buildBatch('RS','PPK',$year,'','');
verifyReview($second['processed']===1 && $second['computed']===0,'unchanged episode skips evaluators on rebuild');
$import=new App\Models\Modelur($db);
$import->updatestatusur('SYNTHETIC',['KODE_RS'=>'RS','SEP'=>'SYNTHETIC','TARIF_RS'=>10,'TOTAL_TARIF'=>20,'IDRG_TOTAL_TARIF'=>30]);
verifyReview(!$store->queue('RS','PPK',$filters)['rows'],'e-Klaim import invalidates stored review');
$pipeline->buildBatch('RS','PPK',$year,'','');
$bahv=new App\Models\ModelBahv($db);
$bahv->insertpendingbahv(['NOSEP'=>'SYNTHETIC','KODEPPK'=>'PPK','STATUS'=>'PENDING','ALGORITMA'=>'Fixture']);
verifyReview(!$store->queue('RS','PPK',$filters)['rows'],'BAHV import invalidates provider review');
$pipeline->buildBatch('RS','PPK',$year,'','');
verifyReview(count($store->queue('RS','PPK',array_merge($filters,['category'=>'klaim']))['rows'])===1,'rebuild stores new BAHV finding');

$data=['KODE_RS'=>'RS','SEP'=>'IMPORTED-TEST','PTD'=>'1','ADMISSION_DATE'=>"$year-02-01 00:00:00",'DISCHARGE_DATE'=>"$year-02-03 00:00:00",'DIAGLIST'=>'','PROCLIST'=>'','INACBG'=>'TEST','SL'=>'I','LOS'=>3,'ICU_INDIKATOR'=>'0','TARIF_RS'=>'100','TOTAL_TARIF'=>'90','IDRG_TOTAL_TARIF'=>'110'];
verifyReview($import->insertstatusur($data,'PPK'),'insert import with both flagging paths');
$stored=$db->table('dt01_bpjs_ur_dt')->where('sep','IMPORTED-TEST')->get()->getRowArray();
verifyReview($stored['flag_inacbg']==='Lebih rendah' && $stored['flag_idrg']==='Lebih tinggi' && $stored['synced']==1,'insert saves financial flags and synced');
$rows=array_column($store->queue('RS','PPK',$filters)['rows'],null,'sep');
verifyReview(isset($rows['IMPORTED-TEST']) && count($rows['IMPORTED-TEST']['findings'])===2,'insert immediately stores findings');
$importedId=$rows['IMPORTED-TEST']['findings'][0]['finding_id'];
$store->setStatus('RS','PPK',$importedId,'selesai','fixture');
$data['TOTAL_TARIF']='120'; $data['IDRG_TOTAL_TARIF']='90';
verifyReview($import->updatestatusur('IMPORTED-TEST',$data,'PPK'),'update refreshes flags and findings');
$stored=$db->table('dt01_bpjs_ur_dt')->where('sep','IMPORTED-TEST')->get()->getRowArray();
verifyReview($stored['flag_inacbg']==='Lebih tinggi' && $stored['flag_idrg']==='Lebih rendah','update saves current financial flags');
$rows=array_column($store->queue('RS','PPK',$filters)['rows'],null,'sep');
verifyReview($rows['IMPORTED-TEST']['findings'][0]['review_status']==='selesai','tariff-only update preserves reviewer status');
$data['DIAGLIST']='A00'; $data['PROCLIST']='01';
$import->updatestatusur('IMPORTED-TEST',$data,'PPK');
$rows=array_column($store->queue('RS','PPK',array_merge($filters,['category'=>'data']))['rows'],null,'sep');
verifyReview(!isset($rows['IMPORTED-TEST']),'clinical update removes resolved data findings');
$db->query("CREATE TRIGGER reject_import_review BEFORE INSERT ON dt01_bpjs_ur_review_findings BEGIN SELECT RAISE(ABORT, 'fixture'); END");
$failed=false; $data['PROCLIST']=''; $data['TOTAL_TARIF']='999';
try { $import->updatestatusur('IMPORTED-TEST',$data,'PPK'); } catch (Throwable $e) { $failed=true; }
verifyReview($failed,'review failure rejects the imported row');
$stored=$db->table('dt01_bpjs_ur_dt')->where('sep','IMPORTED-TEST')->get()->getRowArray();
verifyReview($stored['proclist']==='01' && $stored['total_tarif']==120 && $stored['flag_inacbg']==='Lebih tinggi','rollback preserves source and financial flags');
$db->query('DROP TRIGGER reject_import_review');
verifyReview($import->updatestatusur('IMPORTED-TEST',$data,'PPK'),'import recovers after failed nested review transaction');
$reviewPlan=$pipeline->automatedReviewPlan('RS');
verifyReview(count($reviewPlan)===1 && (int)$reviewPlan[0]['total']===2,'combined plan includes all source episodes');
$session=new class { public function get($key) { return ['loggedin'=>true,'koders'=>'RS','kodeppk'=>'PPK','userid'=>'fixture'][$key] ?? null; } };
$controller=new class($db,$session) extends Modules\Ur\Controllers\Dataeklaim {
    public function __construct($db,$session) { $this->md=new Modules\Ur\Models\DataeklaimModel($db); $this->session=$session; }
};
$callCombined=static function (array $post) use ($controller) {
    $request=new CodeIgniter\HTTP\IncomingRequest(config('App'),new CodeIgniter\HTTP\SiteURI(config('App'),'ur/dataeklaim/synctariffs'),null,new CodeIgniter\HTTP\UserAgent());
    $request->setMethod('post'); $token=str_repeat('b',32); $security=config('Security');
    $post[$security->tokenName]=$token;
    $request->setGlobal('post',$post);
    $request->setGlobal('cookie',[config('Cookie')->prefix.$security->cookieName=>$token]);
    Config\Services::injectMock('request',$request);
    Config\Services::injectMock('security',new CodeIgniter\Security\Security($security));
    return $controller->synctariffs();
};
$response=$callCombined(['mode'=>'plan','selection'=>'unsynced']);
$body=json_decode($response->getBody(),true);
verifyReview($response->getStatusCode()===200 && !$body['plan'] && (int)$body['reviewPlan'][0]['total']===2,'review stage available even with no remaining tariff work');
$response=$callCombined(['mode'=>'review','selection'=>'unsynced','year'=>(string)$year,'after'=>'','kode_rs'=>'OTHER']);
$body=json_decode($response->getBody(),true);
verifyReview($response->getStatusCode()===200 && $body['review']['processed']===2,'single Automated Flag endpoint executes review within session hospital');
verifyReview($callCombined(['mode'=>'review','selection'=>'all','year'=>[]])->getStatusCode()===422,'review stage validates year');
verifyReview(!method_exists($controller,'buildfindings'),'separate findings endpoint removed');
$migration->down();
verifyReview(!$store->ready(),'rollback drops only review storage');
verifyReview($db->table('dt01_bpjs_ur_dt')->countAllResults()===2,'source data preserved');
echo "PASS $checks stored review checks (isolated SQLite).\n";

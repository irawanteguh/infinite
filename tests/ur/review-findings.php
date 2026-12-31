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
$allChecked=$store->queue('RS','PPK',$filters);
verifyReview(count($allChecked['rows'])===2 && $allChecked['recordsTotal']===2,'all categories includes current inspections without findings');
verifyReview(array_column($allChecked['rows'],null,'sep')['NO-FINDINGS']['findings']===[],'empty inspection remains explicitly without findings');
verifyReview(count($store->queue('RS','PPK',array_merge($filters,['category'=>'data']))['rows'])===1,'specific category still excludes inspections without findings');
$trend=$store->trend('RS','PPK',$year,'');
verifyReview($trend[1]['episodes']===2 && $trend[1]['data']===1 && $trend[1]['topup']===1,'stored trend denominator includes clear episodes');
$db->table(Modules\Ur\Models\ReviewFindingModel::CHECKS)->where('check_id',Modules\Ur\Models\ReviewFindingModel::key('RS','PPK',$year,'NO-FINDINGS'))->delete();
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
$pageIds=[];
for ($i=1; $i<=12; ++$i) {
    $fixture=$episode;
    $fixture['sep']='PAGE-'.str_pad((string)$i,2,'0',STR_PAD_LEFT);
    $fixture['nama_pasien']=$i===12 ? 'SEARCH-TARGET' : 'Page fixture';
    $store->saveCheck('RS','PPK',$year,$fixture,[['category'=>'data','rule_code'=>'fixture.page','title'=>'Fixture','note'=>'Fixture']],Modules\Ur\Models\ReviewFindingModel::inputHash($fixture,[]),$version);
    $pageIds[]=Modules\Ur\Models\ReviewFindingModel::key('RS','PPK',$year,$fixture['sep']);
}
$pageFilters=array_merge($filters,['category'=>'data','start'=>0,'length'=>10,'q'=>'']);
$page=$store->queue('RS','PPK',$pageFilters);
verifyReview(count($page['rows'])===10 && $page['recordsTotal']===13 && $page['recordsFiltered']===13,'server page defaults to ten of scoped matches');
$lastPage=$store->queue('RS','PPK',array_merge($pageFilters,['start'=>10]));
verifyReview(count($lastPage['rows'])===3 && $lastPage['rows'][0]['sep']==='PAGE-11','offset page is stable');
$searchPage=$store->queue('RS','PPK',array_merge($pageFilters,['q'=>'SEARCH-TARGET']));
verifyReview(count($searchPage['rows'])===1 && $searchPage['rows'][0]['sep']==='PAGE-12' && $searchPage['recordsFiltered']===1 && $searchPage['recordsTotal']===13,'search reaches records beyond first page');
verifyReview(!$store->queue('RS','OTHER',array_merge($pageFilters,['q'=>'SEARCH-TARGET']))['rows'],'search preserves provider isolation');
verifyReview(!$store->queue('RS','PPK',array_merge($pageFilters,['category'=>'koding','q'=>'SEARCH-TARGET']))['rows'],'search preserves category scope');
verifyReview(!$store->queue('RS','PPK',array_merge($pageFilters,['q'=>"%' OR 1=1 --"]))['rows'],'search binds and escapes SQL wildcard input');
for ($i=13; $i<=40; ++$i) {
    $fixture=$episode; $fixture['sep']='ALL-'.str_pad((string)$i,2,'0',STR_PAD_LEFT);
    $store->saveCheck('RS','PPK',$year,$fixture,[],Modules\Ur\Models\ReviewFindingModel::inputHash($fixture,[]),$version);
    $pageIds[]=Modules\Ur\Models\ReviewFindingModel::key('RS','PPK',$year,$fixture['sep']);
}
$allRows=$store->queue('RS','PPK',array_merge($filters,['allRows'=>true,'length'=>10]));
verifyReview(count($allRows['rows'])===41 && $allRows['recordsFiltered']===41,'full data mode returns every current episode including clear results beyond page size');
$allCategory=$store->queue('RS','PPK',array_merge($pageFilters,['allRows'=>true]));
verifyReview(count($allCategory['rows'])===13,'full data mode preserves category filtering');
$bulkIds=[]; $bulkSeps=[]; $bulkSource=[];
for ($i=0; $i<505; ++$i) {
    $fixture=$episode; $fixture['sep']='BULK-'.str_pad((string)$i,4,'0',STR_PAD_LEFT);
    $store->saveCheck('RS','PPK',$year,$fixture,[],Modules\Ur\Models\ReviewFindingModel::inputHash($fixture,[]),$version);
    $bulkIds[]=Modules\Ur\Models\ReviewFindingModel::key('RS','PPK',$year,$fixture['sep']);
    $bulkSeps[]=$fixture['sep'];
    $bulkSource[]=['kode_rs'=>'RS','sep'=>$fixture['sep'],'mrn'=>$fixture['mrn'],'admission_date'=>$fixture['admission_date'],
        'discharge_date'=>$fixture['discharge_date'],'tarif_rs'=>100,'total_tarif'=>200,'idrg_total_tarif'=>0,
        'selisih_inacbg'=>$i===504?0:17,'flag_inacbg'=>$i===504?'Sama':'Lebih rendah','selisih_idrg'=>null,'flag_idrg'=>null];
}
$foreignSource=end($bulkSource); $foreignSource['kode_rs']='OTHER'; $foreignSource['selisih_inacbg']=999;
$bulkSource[]=$foreignSource;
$otherEpisode=$bulkSource[0]; $otherEpisode['mrn']='OTHER-MRN'; $otherEpisode['selisih_inacbg']=888;
$bulkSource[]=$otherEpisode;
$db->table('dt01_bpjs_ur_dt')->insertBatch($bulkSource);
$profiling=true; $countQueries=0; $writeQueries=0;
CodeIgniter\Events\Events::on('DBQuery',static function($query)use(&$profiling,&$countQueries,&$writeQueries): void {
    if (!$profiling) return;
    $sql=$query->getQuery();
    if (preg_match('/^SELECT\s+COUNT\(/i',$sql)) ++$countQueries;
    if (preg_match('/^(INSERT|UPDATE|DELETE)\b/i',$sql)) ++$writeQueries;
});
$bulkResult=$store->queue('RS','PPK',array_merge($filters,['allRows'=>true]));
$profiling=false;
$bulkRows=array_column($bulkResult['rows'],null,'sep');
verifyReview(count($bulkRows)===546 && $bulkResult['recordsTotal']===546,'large full table retains every scoped episode');
verifyReview($countQueries===0 && $writeQueries===0,'full table has no redundant count or data writes');
verifyReview((int)$bulkRows['BULK-0000']['selisih_inacbg']===17 && $bulkRows['BULK-0000']['flag_inacbg']==='Lebih rendah','tariff comparison reads stored result and matches episode identity');
verifyReview((int)$bulkRows['BULK-0504']['selisih_inacbg']===0 && $bulkRows['BULK-0504']['flag_inacbg']==='Sama','second IN group preserves zero and hospital scope');
verifyReview($bulkRows['BULK-0504']['selisih_idrg']===null && $bulkRows['BULK-0504']['flag_idrg']===null,'large tariff lookup preserves unavailable results');
$db->table(Modules\Ur\Models\ReviewFindingModel::CHECKS)->whereIn('check_id',$bulkIds)->delete();
$db->table('dt01_bpjs_ur_dt')->whereIn('sep',$bulkSeps)->delete();
$db->table(Modules\Ur\Models\ReviewFindingModel::FINDINGS)->whereIn('check_id',$pageIds)->delete();
$db->table(Modules\Ur\Models\ReviewFindingModel::CHECKS)->whereIn('check_id',$pageIds)->delete();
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
$db->table('dt01_bpjs_ur_dt')->insert(['kode_rs'=>'RS','sep'=>'YEAR-FIXTURE','discharge_date'=>($year-1).'-01-15','synced'=>1]);
$db->table('dt01_bpjs_ur_dt')->insert(['kode_rs'=>'OTHER','sep'=>'SCOPE-FIXTURE','discharge_date'=>$year.'-01-15']);
$reviewPlan=$pipeline->automatedReviewPlan('RS',$year);
verifyReview(count($reviewPlan)===1 && (int)$reviewPlan[0]['year']===$year && (int)$reviewPlan[0]['total']===2,'combined plan includes only selected year and session hospital');
$oldPlan=$pipeline->automatedReviewPlan('RS',$year-1);
verifyReview(count($oldPlan)===1 && (int)$oldPlan[0]['total']===1,'another year has its own independent plan');
verifyReview($pipeline->automatedReviewPlan('RS',$year-2)===[],'empty selected year does not expand to other years');
$metadataStore=new class($db) extends Modules\Ur\Models\ReviewFindingModel {
    public $metadataChecks=0;
    public function ready(): bool { ++$this->metadataChecks; return parent::ready(); }
};
$metadataStore->requireReady(); $metadataStore->requireReady();
verifyReview($metadataStore->metadataChecks===1,'storage readiness checked once per model instance');
verifyReview($pipeline->automatedReviewPlan('RS',$year,'PPK','unsynced')===[],'pending plan excludes current checks');
$processedPlan=$pipeline->automatedReviewPlan('RS',$year,'PPK','synced');
verifyReview((int)$processedPlan[0]['total']===2,'processed plan includes current checks');
$foreignPlan=$pipeline->automatedReviewPlan('RS',$year,'OTHER','unsynced');
verifyReview((int)$foreignPlan[0]['total']===2,'checks of another provider do not mark episodes processed');
$emptyBatch=$pipeline->buildBatch('RS','PPK',$year,'','','unsynced');
verifyReview($emptyBatch['processed']===0 && $emptyBatch['computed']===0 && $emptyBatch['next']==='','pending batch skips current checks before loading episodes');
$db->table(Modules\Ur\Models\ReviewFindingModel::CHECKS)->where('sep','SYNTHETIC')->where('provider','PPK')->update(['rule_version'=>'old-version']);
$outdatedPlan=$pipeline->automatedReviewPlan('RS',$year,'PPK','unsynced');
verifyReview((int)$outdatedPlan[0]['total']===1,'outdated rule version is pending');
$db->table(Modules\Ur\Models\ReviewFindingModel::CHECKS)->where('sep','SYNTHETIC')->where('provider','PPK')->update(['rule_version'=>$version,'is_current'=>0]);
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
$response=$callCombined(['mode'=>'plan','selection'=>'unsynced','year'=>(string)$year]);
$body=json_decode($response->getBody(),true);
verifyReview($response->getStatusCode()===200 && !$body['plan'] && (int)$body['reviewPlan'][0]['year']===$year && (int)$body['reviewPlan'][0]['total']===1,'pending review plan counts only stale episode despite tariff already synced');
$response=$callCombined(['mode'=>'review','selection'=>'unsynced','year'=>(string)$year,'after'=>'','kode_rs'=>'OTHER']);
$body=json_decode($response->getBody(),true);
verifyReview($response->getStatusCode()===200 && $body['review']['processed']===1 && $body['review']['computed']===1,'pending batch rebuilds only stale episode within session scope');
verifyReview($pipeline->automatedReviewPlan('RS',$year,'PPK','unsynced')===[],'completed pending work disappears from next plan');
verifyReview(!$store->existing('RS','PPK',$year-1,['YEAR-FIXTURE']),'selected year review leaves other years untouched');
verifyReview($callCombined(['mode'=>'review','selection'=>'all','year'=>[]])->getStatusCode()===422,'review stage validates year');
foreach ([null, [], '2013', (string)($year+1), 'invalid'] as $invalidYear) {
    verifyReview($callCombined(['mode'=>'plan','selection'=>'all','year'=>$invalidYear])->getStatusCode()===422,'plan rejects missing or invalid year');
}
verifyReview(Modules\Ur\Models\ReviewFindingModel::ruleVersion()===$version,'optimization does not change rule version');
$jsonRequest=new CodeIgniter\HTTP\IncomingRequest(config('App'),new CodeIgniter\HTTP\SiteURI(config('App'),'ur/dataeklaim/review'),null,new CodeIgniter\HTTP\UserAgent());
$jsonRequest->setMethod('get'); $jsonRequest->setHeader('X-Requested-With','XMLHttpRequest');
$jsonRequest->setGlobal('get',['year'=>(string)$year,'format'=>'json']);
Config\Services::injectMock('request',$jsonRequest);
Config\Services::injectMock('response',new CodeIgniter\HTTP\Response(config('App')));
$jsonResponse=$controller->review(); $payload=json_decode($jsonResponse->getBody(),true);
verifyReview($jsonResponse->getStatusCode()===200 && count($payload['rows'])===2 && $payload['recordsFiltered']===2,'one scoped JSON response supplies full local table');
$guideCodes=[];
foreach ($payload['rows'] as $payloadRow) foreach ($payloadRow['findings'] as $finding) {
    $guideCodes[$finding['rule_code']]=true;
    verifyReview(!isset($finding['reviewed_by']) && !isset($finding['check_id']),'JSON findings exclude unused audit identifiers');
}
verifyReview(count($payload['guides'])===count($guideCodes),'guidance sent once per distinct rule');
$db->table('dt01_bpjs_ur_dt')->whereIn('sep',['YEAR-FIXTURE','SCOPE-FIXTURE'])->delete();
verifyReview(!method_exists($controller,'buildfindings'),'separate findings endpoint removed');
$migration->down();
verifyReview(!$store->ready(),'rollback drops only review storage');
verifyReview($db->table('dt01_bpjs_ur_dt')->countAllResults()===2,'source data preserved');
echo "PASS $checks stored review checks (isolated SQLite).\n";

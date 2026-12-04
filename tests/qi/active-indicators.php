<?php
// Isolated SQLite fixture coverage for inactive master visibility.
define('FCPATH',dirname(__DIR__,2).'/public/'); chdir(FCPATH);
require FCPATH.'../app/Config/Paths.php'; $paths=new Config\Paths();
require rtrim($paths->systemDirectory,'/').'/bootstrap.php';
if(!defined('ENVIRONMENT')) define('ENVIRONMENT','testing');
Config\Services::codeigniter()->initialize();
$db=Config\Database::connect(['DBDriver'=>'SQLite3','database'=>':memory:','DBPrefix'=>'','DBDebug'=>true],false); $db->initialize();
$db->connID->createFunction('CONCAT',static fn(...$v)=>implode('',$v),-1);
$db->connID->createFunction('LEAST',static fn(...$v)=>min($v),-1);
$db->connID->createFunction('YEAR',static fn($v)=>(int)substr($v,0,4),1);
$db->connID->createFunction('DATE_FORMAT',static fn($v,$format)=>$format==='%m'?substr($v,5,2):$v,2);
$scope='group_id TEXT,org_id TEXT,';
foreach([
'dt01_qi_indikator_ms'=>$scope.'indikator_id TEXT,indikator TEXT,indikator_code TEXT,active TEXT,frekuensi_id TEXT,satuan_id TEXT,jenis_indikator_id TEXT,target_capaian TEXT,dimensi_mutu_keselamatan TEXT,dimensi_mutu_waktu TEXT,dimensi_mutu_efektif TEXT,dimensi_mutu_efesien TEXT,dimensi_mutu_pasien TEXT,dimensi_mutu_integrasi TEXT',
'dt01_qi_indikator_hd'=>$scope."transaksi_id TEXT,indikator_id TEXT,periode_id TEXT,department_id TEXT,active TEXT,status_id TEXT DEFAULT '1',target NUMERIC,pic TEXT",
'dt01_qi_indikator_it'=>$scope.'referensi_id TEXT,bulan TEXT,numerator NUMERIC,denumerator NUMERIC,reason TEXT,rtl TEXT,active TEXT,first_submitted_at TEXT',
'dt01_qi_penilaian_harian'=>$scope.'referensi_id TEXT,tanggal TEXT,numerator NUMERIC,denumerator NUMERIC,reason TEXT,rtl TEXT,first_submitted_at TEXT',
'dt01_gen_department_ms'=>$scope.'department_id TEXT,department TEXT,user_id TEXT,active TEXT',
'dt01_qi_periode_mutu'=>$scope.'periode_id TEXT,tahun TEXT,status_id TEXT,active TEXT',
'dt01_qi_frekuensi_ms'=>'frekuensi_id TEXT,frekuensi TEXT,active TEXT',
'dt01_qi_jenis_indikator_ms'=>'jenis_indikator_id TEXT,jenis TEXT,active TEXT',
'dt01_qi_satuan_ms'=>'satuan_id TEXT,satuan TEXT,keterangan TEXT',
'dt01_qi_fishbone_hd'=>$scope.'fishbone_id TEXT,indikator_ref_id TEXT,department_id TEXT,periode_id TEXT,problem TEXT,active TEXT,created_date TEXT',
'dt01_qi_pdsa'=>$scope.'pdsa_id TEXT,indikator_ref_id TEXT,department_id TEXT,periode_id TEXT,title TEXT,problem TEXT,aim TEXT,cycle_no TEXT,status TEXT,plan TEXT,do_result TEXT,study TEXT,act TEXT,active TEXT,created_date TEXT,last_update_date TEXT',
'dt01_qi_pdsa_items'=>'pdsa_id TEXT,active TEXT',
] as $table=>$fields) $db->query('CREATE TABLE '.$table.' ('.$fields.')');
$db->table('dt01_gen_department_ms')->insert(['group_id'=>'g','org_id'=>'o','department_id'=>'unit','department'=>'Synthetic unit','user_id'=>'manager','active'=>'1']);
$db->table('dt01_qi_periode_mutu')->insert(['group_id'=>'g','org_id'=>'o','periode_id'=>'period','tahun'=>'2026','status_id'=>'3','active'=>'1']);
$db->table('dt01_qi_frekuensi_ms')->insert(['frekuensi_id'=>'month','frekuensi'=>'Bulanan','active'=>'1']);
foreach(['yes'=>'1','no'=>'0'] as $id=>$active) {
 $base=['group_id'=>'g','org_id'=>'o'];
 $db->table('dt01_qi_indikator_ms')->insert($base+['indikator_id'=>$id,'indikator'=>'Synthetic '.$id,'active'=>$active,'frekuensi_id'=>'month']);
 $db->table('dt01_qi_indikator_hd')->insert($base+['transaksi_id'=>$id,'indikator_id'=>$id,'department_id'=>'unit','periode_id'=>'period','active'=>'1','target'=>80]);
 $db->table('dt01_qi_indikator_it')->insert($base+['referensi_id'=>$id,'bulan'=>'01','numerator'=>$id==='yes'?80:999,'denumerator'=>100,'active'=>'1']);
 $db->table('dt01_qi_fishbone_hd')->insert($base+['fishbone_id'=>$id,'indikator_ref_id'=>$id,'department_id'=>'unit','periode_id'=>'period','problem'=>'Synthetic','active'=>'1']);
 $db->table('dt01_qi_pdsa')->insert($base+['pdsa_id'=>$id,'indikator_ref_id'=>$id,'department_id'=>'unit','periode_id'=>'period','active'=>'1']);
}
foreach(['dt01_qi_fishbone_hd'=>'fishbone_id','dt01_qi_pdsa'=>'pdsa_id'] as $table=>$key) $db->table($table)->insert(['group_id'=>'g','org_id'=>'o',$key=>'standalone','indikator_ref_id'=>null,'department_id'=>'unit','periode_id'=>'period','active'=>'1']);
$count=0;
function check($ok,$label){global $count;if(!$ok)throw new RuntimeException($label);$count++;}
$db->query('CREATE TABLE dt01_gen_user_data (user_id TEXT,name TEXT,group_id TEXT,org_id TEXT,department_id TEXT,active TEXT)');
foreach(['definisi','dasar_pemikiran','formula','populasi','instrument','tujuan','last_update_by','numerator','denumerator','inklusi','eksklusi','created_date','last_update_date','sumber_id','donabedian_id','benchmark_id'] as $field) $db->query('ALTER TABLE dt01_qi_indikator_ms ADD COLUMN '.$field.' TEXT');
$masters=(new Modules\Qi\Models\MasterindikatorModel($db))->datamasterindikator('g','o');
check(count($masters)===2 && count(array_filter($masters,fn($row)=>$row->active==='0'))===1,'master management catalog includes active and inactive statuses');
check(count((new Modules\Qi\Models\IndikatorunitModel($db))->datamasterindikator('g','o'))===1,'unit master choice hides inactive master');
$summary=new Modules\Qi\Models\SummaryModel($db);
$rows=$summary->summaryRows('g','o','2026');
check(count($rows)===1 && $rows[0]->indikator_id==='yes','summary excludes inactive master');
check((int)$rows[0]->total_numerator===80,'summary totals exclude inactive measurements');
check((int)$summary->monthlyTrend('g','o','2026')[0]->jumlah_penilaian===1,'monthly chart excludes inactive master');
check(count($summary->compareIndicatorPeriods('g','o','no','unit'))===0,'comparison excludes inactive master');
$report=new Modules\Qi\Models\SummaryreportModel($db);
check(count($report->summaryRowsByPeriode('g','o','period'))===1,'report rows exclude inactive master');
check((int)$report->monthlyTrendByPeriode('g','o','period')[0]->jumlah_penilaian===1,'report trend excludes inactive master');
check(count($report->monthlyTrendByIndicator('g','o','period'))===1,'report per indicator chart excludes inactive master');
check(count($report->measurementDetails('g','o','period'))===1,'report assessment appendix excludes inactive master');
$fish=new Modules\Qi\Models\FishboneModel($db);
check(count($fish->analyses('g','o'))===2,'fishbone excludes inactive linked analysis, keeps standalone');
check($fish->analysis('no','g','o')===null,'fishbone direct detail hidden');
check($fish->indicatorReference('no','g','o')===null,'fishbone reference hidden');
$pdsa=new Modules\Qi\Models\PdsaModel($db);
check(count($pdsa->indicators('g','o','manager'))===1,'PDSA choices exclude inactive master');
check(!$pdsa->indicatorExists('no','g','o','unit'),'PDSA reference validation rejects inactive master');
check(count($pdsa->listCycles('g','o','manager'))===2,'PDSA inactive linked cycle hidden, standalone kept');
check($pdsa->getCycleForOrganization('no','g','o')===null,'PDSA direct detail hidden');
check(count($report->fishboneAnalysesForPeriode('g','o','period'))===2,'report fishbone inactive linked analysis hidden');
check(count($report->pdsaCyclesForPeriode('g','o','period'))===2,'report PDSA inactive linked cycle hidden');
$revision=$report->indicatorVisibilityRevision('g','o','period');
$db->table('dt01_qi_indikator_ms')->where('indikator_id','yes')->update(['active'=>'0']);
$changed=$report->indicatorVisibilityRevision('g','o','period');
check($revision!==$changed,'report revision changes with master active status');
check(count($summary->summaryRows('g','o','2026'))===0,'all inactive yields empty summary');
check(count($summary->monthlyTrend('g','o','2026'))===0,'all inactive yields empty chart');
$folder=sys_get_temp_dir().'/qi-report-'.bin2hex(random_bytes(5));
$storage=new Modules\Qi\Services\StoredSummaryReport($folder);
try {
 $storage->save('g','o','period',"%PDF-fixture",$revision);
 check($storage->matchesVisibility('g','o','period',$revision),'stored PDF current revision accepted');
 check(!$storage->matchesVisibility('g','o','period',$changed),'stored PDF old visibility rejected');
 $storage->save('g','o','period',"%PDF-changed",$changed);
 check($storage->matchesVisibility('g','o','period',$changed),'regenerated PDF accepted');
 check(!$storage->matchesVisibility('g','foreign','period',$changed),'stored PDF tenant isolation');
} finally {foreach(glob($folder.'/*')?:[] as $path)unlink($path);if(is_dir($folder))rmdir($folder);}
$db->table('dt01_qi_indikator_ms')->where('indikator_id','yes')->update(['active'=>'1']);
foreach (['0', '9'] as $status) {
 $db->table('dt01_qi_indikator_hd')->where('transaksi_id','yes')->update(['status_id'=>$status]);
 check(count($summary->summaryRows('g','o','2026'))===0,'unapproved excluded from summary');
 check(count($summary->monthlyTrend('g','o','2026'))===0,'unapproved excluded from trend');
 check(count($summary->compareIndicatorPeriods('g','o','yes','unit'))===0,'unapproved excluded from comparison');
 check(count($report->summaryRowsByPeriode('g','o','period'))===0,'unapproved excluded from report');
 check(count($report->measurementDetails('g','o','period'))===0,'unapproved excluded from appendix');
}
$db->table('dt01_qi_indikator_hd')->where('transaksi_id','yes')->update(['status_id'=>'1','active'=>'0']);
check(count($summary->summaryRows('g','o','2026'))===0,'inactive submission excluded');
check(count($report->summaryRowsByPeriode('g','o','period'))===0,'inactive submission excluded from report');
$db->table('dt01_gen_user_data')->insert(['group_id'=>'g','org_id'=>'o','user_id'=>'member','department_id'=>'unit','active'=>'1']);
$db->table('dt01_qi_indikator_hd')->where('transaksi_id','yes')->update(['active'=>'1','status_id'=>'1']);
$summary->restrictToUserDepartment('g','o','member');
check(count($summary->summaryRows('g','o','2026'))===1,'department summary includes own department');
check(count($summary->compareIndicatorPeriods('g','o','yes','foreign'))===0,'department comparison rejects other department');
$summary->restrictToUserDepartment('g','o','unknown');
check(count($summary->summaryRows('g','o','2026'))===0,'missing department returns empty summary');
check(count($summary->monthlyTrend('g','o','2026'))===0,'missing department returns empty trend');
check(count($summary->compareIndicatorPeriods('g','o','yes','unit'))===0,'missing department cannot compare another unit');
$db->query('CREATE TABLE dt01_gen_department_member (group_id TEXT,org_id TEXT,department_id TEXT,user_id TEXT)');
$db->resetDataCache();
$db->table('dt01_gen_department_ms')->insert(['group_id'=>'g','org_id'=>'o','department_id'=>'additional','department'=>'Additional','active'=>'1']);
$db->table('dt01_gen_department_member')->insert(['group_id'=>'g','org_id'=>'o','department_id'=>'additional','user_id'=>'member']);
check(count($summary->userDepartments('g','o','member'))===2,'primary and additional departments available');
check($summary->restrictToUserDepartment('g','o','member','additional')==='additional','additional department accepted');
check(count($summary->summaryRows('g','o','2026'))===0,'additional department excludes primary data');
check($summary->restrictToUserDepartment('g','o','member','unit')==='unit','primary department accepted');
check(count($summary->summaryRows('g','o','2026'))===1,'primary data restored');
check($summary->monthlyTrend('g','o','2026',true)[0]->indikator_id==='yes','department trend identifies each indicator');
$missing=$summary->overdueIndicators('g','o','2026',true);
check(count($missing)===1 && count($missing[0]->overdue_months)===11,'missing assessment list includes all unfilled monthly periods without deadline settings');
check(count($missing[0]->assessment_periods)===12,'all expected periods included');
check($missing[0]->assessment_periods[0]['status']==='filled','completed assessment has filled state');
$db->table('dt01_qi_periode_mutu')->insert(['group_id'=>'g','org_id'=>'o','periode_id'=>'future','tahun'=>'2200','status_id'=>'3','active'=>'1']);
$db->table('dt01_qi_indikator_hd')->insert(['group_id'=>'g','org_id'=>'o','transaksi_id'=>'future','indikator_id'=>'yes','department_id'=>'unit','periode_id'=>'future','active'=>'1','status_id'=>'1']);
$future=$summary->overdueIndicators('g','o','2200',true);
check(count($future)===1 && count(array_filter($future[0]->assessment_periods,static fn($period)=>$period['status']==='upcoming'))===12,'future periods have upcoming state');
check($summary->restrictToUserDepartment('g','o','member','foreign')==='','unregistered department rejected');
check(count($summary->summaryRows('g','o','2026'))===0,'forged department returns no data');
$db->table('dt01_qi_frekuensi_ms')->insert(['frekuensi_id'=>'daily-test','frekuensi'=>'Harian']);
$db->table('dt01_qi_indikator_ms')->where('indikator_id','yes')->update(['frekuensi_id'=>'daily-test']);
check(count($report->monthlyTrendByPeriode('g','o','period'))===0,'daily master ignores existing monthly records without deleting them');
$db->table('dt01_qi_penilaian_harian')->insert(['group_id'=>'g','org_id'=>'o','referensi_id'=>'yes','tanggal'=>'2026-01-02','numerator'=>42,'denumerator'=>50]);
$dailyReport=$report->summaryRowsByPeriode('g','o','period');
check((int)$dailyReport[0]->total_numerator===42,'daily report reads daily numerator instead of monthly record');
check($report->measurementDetails('g','o','period')[0]->period_key==='2026-01-02','report retains daily measurement date');
check((int)$db->table('dt01_qi_indikator_it')->where('referensi_id','yes')->get()->getRow()->numerator===80,'monthly history remains intact');
echo "QI active masters: $count checks passed (isolated SQLite).\n";

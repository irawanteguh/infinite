<?php
// Isolated SQLite fixtures. Never writes to the configured IMUT/Infinite databases.
define('FCPATH', dirname(__DIR__, 2).'/public/');
chdir(FCPATH);
require FCPATH.'../app/Config/Paths.php';
$paths=new Config\Paths();
require rtrim($paths->systemDirectory,'/').'/bootstrap.php';
if(!defined('ENVIRONMENT')) define('ENVIRONMENT','testing');
Config\Services::codeigniter()->initialize();
use Modules\Developer\Libraries\QiSync;
$count=0;
function check($ok,$label){global $count;if(!$ok)throw new RuntimeException($label);$count++;}
function rejects($fn,$label){try{$fn();}catch(Throwable $e){check(true,$label);return;}throw new RuntimeException($label);}
function fixtureDb(){return Config\Database::connect(['DBDriver'=>'SQLite3','database'=>':memory:','DBPrefix'=>'','DBDebug'=>true],false);}
$source=fixtureDb();$target=fixtureDb();
foreach([
'instansi'=>'id_instansi TEXT, nama_instansi TEXT, aktif TEXT',
'indikator'=>'id_indikator TEXT, id_instansi TEXT, tahun TEXT, aktif TEXT, nama_indikator TEXT, do TEXT, numerator TEXT, denominator TEXT, target TEXT',
'indikator_ms'=>'id_indikator TEXT, aktif TEXT, nama_indikator TEXT, do TEXT, numerator TEXT, denominator TEXT, target TEXT',
'kamus_indikator_unit'=>'id_indikator TEXT, id_instansi TEXT, tahun TEXT, aktif TEXT, periode_pengumpulan TEXT, periode_analisis TEXT',
'data_indikator'=>'id_instansi TEXT, id_indikator TEXT,tgl TEXT,n INTEGER,d INTEGER',
'analisa_rencana'=>'id INTEGER, id_instansi TEXT,id_indikator TEXT,tahun TEXT,bulan INTEGER,tw INTEGER,analisa TEXT,rencana TEXT,aktif TEXT',
]as$table=>$fields)$source->query('CREATE TABLE '.$table.' ('.$fields.')');
$scope='group_id TEXT,org_id TEXT,';
$audit=',created_by TEXT,created_date TEXT';
foreach([
'dt01_gen_department_ms'=>$scope.'department_id TEXT PRIMARY KEY,department TEXT,active TEXT',
'dt01_gen_user_data'=>$scope.'user_id TEXT PRIMARY KEY,department_id TEXT,name TEXT,active TEXT',
'dt01_qi_periode_mutu'=>$scope.'periode_id TEXT PRIMARY KEY,tahun TEXT,active TEXT',
'dt01_qi_frekuensi_ms'=>'frekuensi_id TEXT PRIMARY KEY,frekuensi TEXT,active TEXT',
'dt01_qi_satuan_ms'=>'satuan_id TEXT PRIMARY KEY,satuan TEXT,active TEXT',
'dt01_qi_jenis_indikator_ms'=>'jenis_indikator_id TEXT PRIMARY KEY,jenis TEXT,active TEXT',
'dt01_qi_indikator_ms'=>$scope.'indikator_id TEXT PRIMARY KEY,indikator TEXT,definisi TEXT,numerator TEXT,denumerator TEXT,jenis_indikator_id TEXT,frekuensi_id TEXT,satuan_id TEXT,target_capaian TEXT,active TEXT,last_update_by TEXT,last_update_date TEXT'.$audit,
'dt01_qi_indikator_hd'=>$scope.'transaksi_id TEXT PRIMARY KEY,periode_id TEXT,department_id TEXT,indikator_id TEXT,target TEXT,pic TEXT,active TEXT,status_id TEXT'.$audit,
'dt01_qi_indikator_it'=>$scope.'transaksi_id TEXT PRIMARY KEY,referensi_id TEXT,indikator_id TEXT,bulan TEXT,numerator TEXT,denumerator TEXT,reason TEXT,rtl TEXT,active TEXT,first_submitted_at TEXT'.$audit,
'dt01_qi_penilaian_harian'=>$scope.'referensi_id TEXT,tanggal TEXT,numerator TEXT,denumerator TEXT,reason TEXT,rtl TEXT,created_by TEXT,first_submitted_at TEXT,PRIMARY KEY(group_id,org_id,referensi_id,tanggal)',
]as$table=>$fields)$target->query('CREATE TABLE '.$table.' ('.$fields.')');
$source->table('instansi')->insert(['id_instansi'=>'1','nama_instansi'=>'Synthetic unit','aktif'=>'1']);
$source->table('indikator')->insert(['id_indikator'=>'7','id_instansi'=>'1','tahun'=>'2025','aktif'=>'1','nama_indikator'=>'Synthetic indicator','do'=>'Definition','numerator'=>'N','denominator'=>'D','target'=>'>= 80%']);
$source->table('data_indikator')->insertBatch([
['id_instansi'=>'1','id_indikator'=>'7','tgl'=>'2025-01-01','n'=>2,'d'=>3],
['id_instansi'=>'1','id_indikator'=>'7','tgl'=>'2025-01-01','n'=>4,'d'=>5],
['id_instansi'=>'1','id_indikator'=>'7','tgl'=>'2025-02-01','n'=>1,'d'=>2],
['id_instansi'=>'2','id_indikator'=>'7','tgl'=>'2025-01-01','n'=>999,'d'=>999],
['id_instansi'=>'1','id_indikator'=>'7','tgl'=>'2024-01-01','n'=>888,'d'=>888],
]);
$source->table('analisa_rencana')->insert(['id'=>1,'id_instansi'=>'1','id_indikator'=>'7','tahun'=>'2025','bulan'=>1,'tw'=>0,'analisa'=>'Synthetic reason','rencana'=>'Synthetic action','aktif'=>'1']);
$target->table('dt01_gen_department_ms')->insertBatch([
['group_id'=>'g','org_id'=>'o','department_id'=>'unit','department'=>'Synthetic unit','active'=>'1'],
['group_id'=>'g','org_id'=>'other','department_id'=>'foreign','department'=>'Other','active'=>'1'],
]);
$target->table('dt01_gen_user_data')->insert(['group_id'=>'g','org_id'=>'o','department_id'=>'unit','user_id'=>'pic','name'=>'Synthetic PIC','active'=>'1']);
$target->table('dt01_qi_periode_mutu')->insert(['group_id'=>'g','org_id'=>'o','periode_id'=>'period','tahun'=>'2025','active'=>'1']);
$target->table('dt01_qi_frekuensi_ms')->insertBatch([['frekuensi_id'=>'month','frekuensi'=>'Bulanan','active'=>'1'],['frekuensi_id'=>'day','frekuensi'=>'Harian','active'=>'1']]);
$target->table('dt01_qi_satuan_ms')->insert(['satuan_id'=>'percent','satuan'=>'Persen','active'=>'1']);
$target->table('dt01_qi_jenis_indikator_ms')->insert(['jenis_indikator_id'=>'type','jenis'=>'Synthetic type','active'=>'1']);
$sync=new QiSync('g','o','actor',$source,$target);
$context=['source_unit'=>'1','department'=>'unit','period'=>'period','pic'=>'pic'];
$mapping=[['source'=>'7','target'=>'new','value'=>'80','type'=>'type','unit'=>'percent','frequency'=>'month','direction'=>'H']];
check(count($sync->candidates($context)['indicators'])===1,'source scope');
check(count($sync->options()['departments'])===1,'option tenant isolation');
rejects(fn()=>$sync->context(array_merge($context,['department'=>'foreign'])),'cross tenant denied');
$plan=$sync->preview($context,$mapping,false);
check($target->table('dt01_qi_indikator_hd')->countAllResults()===0,'preview never writes');
check(count($plan['items'][0]['operations'])===4,'master header two months');
$ops=$plan['items'][0]['operations'];
check($ops[2]['data']['numerator']==='6' && $ops[2]['data']['denumerator']==='8','same-day sum and scope');
check($ops[2]['data']['reason']==='Synthetic reason' && $ops[2]['data']['rtl']==='Synthetic action','reason rtl preserved');
$sync->execute($plan['items'][0],$plan['context']);
$header=$target->table('dt01_qi_indikator_hd')->get()->getRowArray();
check($header['status_id']==='0','approval not invented');
check($target->table('dt01_qi_indikator_it')->where('first_submitted_at IS NOT NULL',null,false)->countAllResults()===0,'no invented submit timestamp');
$repeat=$sync->preview($context,$mapping,false);
check(count(array_filter($repeat['items'][0]['operations'],fn($op)=>$op['action']!=='same'))===0,'idempotent repeat');
$source->table('data_indikator')->where('tgl','2025-02-01')->update(['n'=>9]);
$conflict=$sync->preview($context,$mapping,false);
check(in_array('conflict',array_column($conflict['items'][0]['operations'],'action'),true),'updates require explicit preview');
rejects(fn()=>$sync->execute($conflict['items'][0],$conflict['context']),'conflict not executable');
$update=$sync->preview($context,$mapping,true);
$target->table('dt01_qi_indikator_it')->where('bulan','02')->update(['rtl'=>'Concurrent edit']);
rejects(fn()=>$sync->execute($update['items'][0],$update['context']),'stale target rejected');
check($target->table('dt01_qi_indikator_it')->where('bulan','02')->get()->getRowArray()['numerator']==='1','stale writes prevented');
$update=$sync->preview($context,$mapping,true);
$sync->execute($update['items'][0],$update['context']);
check($target->table('dt01_qi_indikator_it')->where('bulan','02')->get()->getRowArray()['numerator']==='9','update successful');
check(QiSync::addInteger('9999999999999999999','1')==='10000000000000000000','decimal precision');
check(QiSync::addInteger(null,'1')===null,'null preserved');
rejects(fn()=>QiSync::addInteger('99999999999999999999','1'),'overflow denied');
check(QiSync::addInteger('-1','1')==='0' && QiSync::addInteger('-100','1')==='-99' && QiSync::addInteger('-10','-2')==='-12','signed counts preserved');
rejects(fn()=>QiSync::aggregate([['tanggal'=>'2025-02-31','numerator'=>'1','denumerator'=>'1']],[],'bulanan',2025),'invalid source date rejected');
$daily=[['tanggal'=>'2025-01-01','numerator'=>'2','denumerator'=>'3'],['tanggal'=>'2025-02-01','numerator'=>null,'denumerator'=>'4']];
$analysis=[['bulan'=>null,'tw'=>1,'analisa'=>'Quarter reason','rencana'=>'Quarter plan']];
$aggregate=QiSync::aggregate($daily,$analysis,'triwulanan',2025)['monthly'];
check($aggregate['03']['numerator']===null && $aggregate['03']['denumerator']==='7','quarter aggregate null preserved');
check($aggregate['03']['reason']==='Quarter reason','quarter analysis aligned');
rejects(fn()=>QiSync::aggregate($daily,$analysis,'bulanan',2025),'quarter analysis not silently mapped to month');
rejects(fn()=>QiSync::aggregate($daily,[$analysis[0],$analysis[0]],'triwulanan',2025),'duplicate analysis rejected');
rejects(fn()=>QiSync::aggregate($daily,[],'mingguan',2025),'unsupported frequency rejected');
// Existing daily decimal representation must be idempotent.
$dayMap=$mapping; $dayMap[0]['frequency']='day';
// Use a different synthetic indicator to avoid changing an existing monthly master.
$source->table('indikator')->where('id_indikator','7')->update(['id_indikator'=>'8']);
$source->table('data_indikator')->where('id_indikator','7')->update(['id_indikator'=>'8']);
$source->table('analisa_rencana')->where('id_indikator','7')->update(['id_indikator'=>'8']);
$dayMap[0]['source']='8';
$dayPlan=$sync->preview($context,$dayMap,false);
$sync->execute($dayPlan['items'][0],$dayPlan['context']);
$target->table('dt01_qi_penilaian_harian')->where('tanggal','2025-01-01')->update(['numerator'=>'6.0000','denumerator'=>'8.0000']);
$dayRepeat=$sync->preview($context,$dayMap,false);
check(count(array_filter($dayRepeat['items'][0]['operations'],fn($op)=>$op['action']!=='same'))===0,'daily decimal idempotency');
check($target->table('dt01_qi_penilaian_harian')->countAllResults()===2,'daily grain retained');
// Target-only daily rows cannot silently invalidate monthly totals.
$dailyRef=$target->table('dt01_qi_penilaian_harian')->get()->getRowArray()['referensi_id'];
$target->table('dt01_qi_penilaian_harian')->insert(['group_id'=>'g','org_id'=>'o','referensi_id'=>$dailyRef,'tanggal'=>'2025-03-01','numerator'=>'1','denumerator'=>'1']);
rejects(fn()=>$sync->preview($context,$dayMap,true),'target-only daily assessment blocked');
$target->table('dt01_qi_penilaian_harian')->where('tanggal','2025-03-01')->delete();
// Duplicate mappings and unavailable definitions require explicit reconciliation.
rejects(fn()=>$sync->preview($context,[$dayMap[0],$dayMap[0]],false),'duplicate mapping rejected');
$source->table('indikator')->where('id_indikator','8')->update(['aktif'=>'0']);
$missing=$sync->candidates($context)['indicators'];
check($missing[0]['source_error']!=='','missing definition shown without hiding candidates');
rejects(fn()=>$sync->preview($context,$dayMap,false),'missing source definition cannot create a master');
$existingMap=$dayMap;
$existingMap[0]['target']=$dayRepeat['items'][0]['operations'][0]['where']['indikator_id'];
check(count($sync->preview($context,$existingMap,false)['items'])===1,'explicit existing master works without source definition');
$source->table('indikator')->where('id_indikator','8')->update(['aktif'=>'1']);
// Missing master frequency must be visible and rejected without guessing a default.
$existingId=$existingMap[0]['target'];
$target->table('dt01_qi_indikator_ms')->where('indikator_id',$existingId)->update(['frekuensi_id'=>null]);
$indicatorOptions=array_column($sync->options()['indicators'],null,'id');
check($indicatorOptions[$existingId]['frequency']===null,'missing frequency exposed in target options');
try {
    $withoutFrequency=$existingMap; $withoutFrequency[0]['frequency']='';
    $sync->preview($context,$withoutFrequency,false);
    throw new RuntimeException('Missing frequency was accepted');
} catch (DomainException $e) {
    check(strpos($e->getMessage(),'Synthetic indicator')!==false && strpos($e->getMessage(),'Master Indikator')!==false,'frequency error identifies indicator and remedy');
}
$frequencyPlan=$sync->preview($context,$existingMap,false);
check($frequencyPlan['items'][0]['frequencyChange']===true && $frequencyPlan['items'][0]['operations'][0]['action']==='update','explicit missing frequency selection is previewed');
check($frequencyPlan['items'][0]['operations'][0]['changes']['frekuensi_id']['before']===null,'preview shows original missing frequency');
$sync->execute($frequencyPlan['items'][0],$frequencyPlan['context']);
check($target->table('dt01_qi_indikator_ms')->where('indikator_id',$existingId)->get()->getRowArray()['frekuensi_id']==='day','explicit preview fills missing frequency');
$target->table('dt01_qi_indikator_ms')->where('indikator_id',$existingId)->update(['frekuensi_id'=>'day']);
// Recommendations use explicit dictionary periods, not sparse date spacing.
$suggest=QiSync::frequencySuggestion([['periode_pengumpulan'=>'  1 Bulan  ','periode_analisis'=>'Bulanan, triwulan, tahunan']]);
check($suggest['frequency_suggestion']==='Bulanan' && strpos($suggest['frequency_basis'],'pengumpulan')!==false,'explicit collection cadence preferred');
check(QiSync::frequencySuggestion([])['frequency_suggestion']===null,'no dictionary does not imply monthly');
check(QiSync::frequencySuggestion([['periode_pengumpulan'=>'Bulanan, Triwulanan']])['frequency_suggestion']===null,'multiple cadences remain manual');
check(QiSync::frequencySuggestion([['periode_pengumpulan'=>'Harian'],['periode_pengumpulan'=>'Bulanan']])['frequency_suggestion']===null,'conflicting dictionaries remain manual');
check(QiSync::frequencySuggestion([['periode_pengumpulan'=>'','periode_analisis'=>'Triwulan']])['frequency_suggestion']==='Triwulanan','unambiguous analysis fallback');
$source->table('kamus_indikator_unit')->insert(['id_indikator'=>'8','id_instansi'=>'1','tahun'=>'2025','aktif'=>'1','periode_pengumpulan'=>'Harian','periode_analisis'=>'Bulanan']);
$candidate=$sync->candidates($context)['indicators'][0];
check($candidate['frequency_suggestion']==='Harian' && (int)$candidate['input_pattern']['days']===2 && (int)$candidate['input_pattern']['months']===2,'candidate includes recommendation and actual pattern');
$otherFrequency=$existingMap; $otherFrequency[0]['frequency']='month';
check($sync->preview($context,$otherFrequency,false)['items'][0]['frequencyChange']===false,'configured target cadence never overwritten');
// Direct frequency edits are scoped and use optimistic concurrency.
$changed=$sync->updateFrequency($existingId,'month','day');
check($changed['frequency']==='Bulanan','direct update supports already configured masters');
$changedMaster=$target->table('dt01_qi_indikator_ms')->where('indikator_id',$existingId)->get()->getRowArray();
check($changedMaster['frekuensi_id']==='month' && $changedMaster['last_update_by']==='actor','direct frequency writes audit actor');
check($target->table('dt01_qi_penilaian_harian')->countAllResults()===2,'direct frequency update does not mutate assessments');
rejects(fn()=>$sync->updateFrequency($existingId,'day','day'),'stale direct edit rejected');
rejects(fn()=>$sync->updateFrequency($existingId,'missing','month'),'invalid frequency rejected');
$foreignSync=new QiSync('g','other','other-actor',$source,$target);
rejects(fn()=>$foreignSync->updateFrequency($existingId,'day','month'),'direct frequency cross tenant rejected');
$sync->updateFrequency($existingId,'day','month');
// Soft-deleted assessments remain inactive and appear as blocked preview conflicts.
$target->table('dt01_qi_indikator_it')->where('referensi_id',$dailyRef)->where('bulan','01')->update(['active'=>'0']);
$inactive=$sync->preview($context,$dayMap,true);
$blocked=array_values(array_filter($inactive['items'][0]['operations'],fn($op)=>$op['blocked']));
check(count($blocked)===1 && $blocked[0]['action']==='conflict','inactive record visible and blocked even with replace');
rejects(fn()=>$sync->execute($inactive['items'][0],$inactive['context']),'inactive record cannot be reactivated by sync');
check($target->table('dt01_qi_indikator_it')->where('referensi_id',$dailyRef)->where('bulan','01')->get()->getRowArray()['active']==='0','inactive status preserved');
$target->table('dt01_qi_indikator_hd')->where('transaksi_id',$dailyRef)->update(['active'=>'0']);
$target->table('dt01_qi_indikator_hd')->where('transaksi_id',$header['transaksi_id'])->update(['active'=>'0']);
$authorized=$sync->preview($context,$dayMap,false,true);
$reactivations=array_values(array_filter($authorized['items'][0]['operations'],fn($op)=>$op['reactivating']));
check(count($reactivations)===2 && count(array_filter($reactivations,fn($op)=>$op['action']!=='update'))===0,'explicit reactivation permits inactive header and assessment');
check($target->table('dt01_qi_indikator_hd')->where('transaksi_id',$dailyRef)->get()->getRowArray()['active']==='0','reactivation preview does not write');
$sync->execute($authorized['items'][0],$authorized['context']);
check($target->table('dt01_qi_indikator_it')->where('referensi_id',$dailyRef)->where('bulan','01')->get()->getRowArray()['active']==='1','authorized assessment reactivated at execution');
check($target->table('dt01_qi_indikator_hd')->where('transaksi_id',$dailyRef)->get()->getRowArray()['active']==='1','authorized header reactivated at execution');
check($target->table('dt01_qi_indikator_hd')->where('transaksi_id',$header['transaksi_id'])->get()->getRowArray()['active']==='0','unselected inactive header preserved');
$target->table('dt01_qi_indikator_hd')->where('transaksi_id',$header['transaksi_id'])->update(['active'=>'1']);
$target->table('dt01_qi_indikator_it')->where('referensi_id',$dailyRef)->where('bulan','01')->update(['active'=>'1']);
// Force a late write failure after the header update; verify the entire batch rolls back.
$dayMap[0]['value']='81';
$source->table('data_indikator')->where('tgl','2025-02-01')->update(['n'=>12]);
$rollback=$sync->preview($context,$dayMap,true);
$target->query("CREATE TRIGGER fail_qi BEFORE UPDATE ON dt01_qi_indikator_it WHEN NEW.bulan='02' BEGIN SELECT RAISE(ABORT,'synthetic failure'); END");
rejects(fn()=>$sync->execute($rollback['items'][0],$rollback['context']),'failed batch rolls back');
$dailyHeader=$target->table('dt01_qi_indikator_hd')->where('indikator_id',$rollback['items'][0]['operations'][0]['where']['indikator_id'])->get()->getRowArray();
check($dailyHeader['target']==='80','earlier writes rolled back after later failure');

// MySQLi connections initialize lazily. Inspect their configuration without querying either host.
$_ENV['database.default.hostname'] = $_ENV['database.tests.hostname'] = '192.0.2.10';
$_ENV['database.default.database'] = 'imut';
$_ENV['database.tests.database'] = 'infinite';
$sameHostSync = new QiSync('g', 'o', 'actor');
foreach (['source' => 'imut', 'target' => 'infinite'] as $role => $database) {
    $property = new ReflectionProperty(QiSync::class, $role);
    $property->setAccessible(true);
    $connection = $property->getValue($sameHostSync);
    check($connection->hostname === '192.0.2.10' && $connection->database === $database, "$role uses the shared host and its own database");
}
$_ENV['database.tests.database'] = 'imut';
rejects(fn() => new QiSync('g', 'o', 'actor'), 'IMUT cannot be the target');
$_ENV['database.tests.database'] = 'infinite';
$_ENV['database.default.database'] = 'infinite';
rejects(fn() => new QiSync('g', 'o', 'actor'), 'Infinite cannot be the source');
$_ENV['database.default.database'] = 'imut';
$_ENV['database.tests.hostname'] = '';
rejects(fn() => new QiSync('g', 'o', 'actor'), 'blank target host denied');
echo "QI sync: $count checks passed (isolated fixtures and connection configuration).\n";

<?php
// Isolated SQLite regression checks. Never connects to the application database.
define('FCPATH', dirname(__DIR__, 2) . '/public/');
chdir(FCPATH);
require FCPATH . '../app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '/') . '/bootstrap.php';
if (!defined('ENVIRONMENT')) define('ENVIRONMENT', 'testing');
Config\Services::codeigniter()->initialize();
$count = 0;
function check($condition, $message) { global $count; if (!$condition) throw new RuntimeException($message); $count++; }
$db = Config\Database::connect(['DBDriver'=>'SQLite3','database'=>':memory:','DBPrefix'=>''], false);
$db->query('CREATE TABLE dt01_gen_user_activity (activity_id INTEGER PRIMARY KEY AUTOINCREMENT, group_id TEXT, org_id TEXT, user_id TEXT, user_name TEXT, created_at TEXT, event TEXT, route TEXT, http_method TEXT, http_status INTEGER)');
$today = date('Y-m-d');
$base = ['group_id'=>'g1','org_id'=>'o1','user_id'=>'u1','user_name'=>'Synthetic user','created_at'=>$today . ' 09:00:00','event'=>'page','route'=>'/profile/logsprofile','http_method'=>'GET','http_status'=>200];
for ($i=0;$i<55;$i++) $db->table('dt01_gen_user_activity')->insert($base);
foreach ([['user_id'=>'u2'],['org_id'=>'o2'],['group_id'=>'g2'],['created_at'=>(new DateTimeImmutable())->modify('-31 days')->format('Y-m-d H:i:s')]] as $different) $db->table('dt01_gen_user_activity')->insert(array_replace($base,$different));
$model = new Modules\Developer\Models\UserActivityModel($db);
$rows=$model->ownTimeline('g1','o1','u1',$today);
check(count($rows)===55,'Personal timeline includes all records on selected date');
check(count(array_filter($rows,static fn($r)=>$r['user_id']!=='u1'||$r['org_id']!=='o1'||$r['group_id']!=='g1'))===0,'No cross-user or tenant records');
check(count($model->latestPerDay('g1','o1','u1'))===1,'Personal days excludes expired and other users');
check($model->timeline('g1','o1','',51,'u1','2000-01-01')===[],'Empty date stays empty');
$controller=(new ReflectionClass(Modules\Profile\Controllers\Logsprofile::class))->newInstanceWithoutConstructor();
$validator=new ReflectionMethod($controller,'validDate'); $validator->setAccessible(true);
check($validator->invoke($controller,'2024-02-29'),'Leap day accepted');
foreach(['2026-02-29','2026-13-01','2026-12-05x','../2026-12-05',''] as $invalid) check(!$validator->invoke($controller,$invalid),'Invalid date rejected');
class ProfileRoutingProbe extends App\Libraries\Routingsystem {
    public function __construct() {}
    public function tabs(array $menus): string { $this->resultmenu=$menus; $this->segment1='profile'; $this->segment2='logsprofile'; return $this->buildProfile(); }
}
$menus=[['modules_id'=>'logs','modules_name'=>'Logs <test>','modules_header_id'=>'','package'=>'profile','def_controller'=>'logsprofile','parent'=>'N','active'=>'1','urut'=>1],['modules_id'=>'denied','modules_name'=>'Secret','modules_header_id'=>'','package'=>'profile','def_controller'=>'other','parent'=>'N','active'=>'1','urut'=>2]];
$allowed=App\Libraries\ModuleAccess::navigation($menus,['moduleIds'=>['logs']]);
$tabs=(new ProfileRoutingProbe())->tabs($allowed);
check(strpos($tabs,'Logs &lt;test&gt;')!==false,'Tab label escaped');
check(strpos($tabs,'Secret')===false,'Denied profile tab absent');
check(strpos($tabs,'aria-current="page"')!==false,'Current tab identified');
echo "Profile logs: {$count} checks passed.\n";

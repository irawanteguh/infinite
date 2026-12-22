<?php
// php -d extension=sqlite3 tests/klaim/catalog.php
use Modules\Klaim\Services\ClaimCatalog;
use Modules\Klaim\Services\ClaimWorkspace;

if (PHP_SAPI !== 'cli') exit;
define('FCPATH', dirname(__DIR__, 2) . '/public/');
chdir(FCPATH);
require FCPATH . '../app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '/') . '/bootstrap.php';
define('ENVIRONMENT', 'testing');
Config\Services::codeigniter()->initialize();

function testCatalog($db): void
{
    $assert = static function ($ok) { if (!$ok) throw new LogicException('Unexpected migration state'); };
    $db->query("CREATE TABLE dt01_gen_modules_ms(modules_id VARCHAR(36) PRIMARY KEY, modules_header_id VARCHAR(36),
        modules_name VARCHAR(100), parent VARCHAR(1), package VARCHAR(100), def_controller VARCHAR(100), urut INTEGER, active VARCHAR(1))");
    $db->query("CREATE TABLE dt01_gen_user_module_access(modules_id VARCHAR(36), user_id VARCHAR(36))");
    $db->query("INSERT INTO dt01_gen_modules_ms VALUES ('k',NULL,'Klaim','H','klaim','',1,'1'),('u',NULL,'UR','H','ur','',2,'1')");
    $routes = array_merge(...array_values(ClaimWorkspace::GROUPS));
    foreach ($routes as $i=>$route) {
        [$p,$c] = explode('/',$route);
        $db->query("INSERT INTO dt01_gen_modules_ms VALUES (?,?,?,'N',?,?,?,'1')",['m'.$i,$p==='ur'?'u':'k',$c,$p,$c,$i]);
        $db->query('INSERT INTO dt01_gen_user_module_access VALUES (?,?)',['m'.$i,$p]);
        $assert(file_exists(APPPATH.'Modules/'.ucfirst($p).'/Controllers/'.ucfirst($c).'.php'));
    }
    $grants = static fn() => $db->query('SELECT modules_id,user_id FROM dt01_gen_user_module_access ORDER BY modules_id')->getResultArray();
    $before = $grants();
    $m = new ClaimCatalog($db);
    $rows = $m->inventory();
    $plan = json_decode(json_encode(ClaimCatalog::plan($rows,'k','u')),true);
    $m->run($plan);
    $active = $m->inventory();
    $assert($active['u']['active']==='0' && $active['k']['modules_name']==='Claim Intelligence');
    foreach ($routes as $i=>$route) $assert($active['m'.$i]['modules_header_id']==='k' && ClaimWorkspace::route($active['m'.$i])===$route);
    $assert($grants()===$before);
    try { $m->run($plan); throw new LogicException('Stale migration'); } catch (RuntimeException $e) {}
    $m->run($plan,true);
    $assert($m->inventory()===$rows && $grants()===$before);
    $bad=$plan;
    $bad['after']['m0']['package']='hr';
    try { $m->run($bad); throw new LogicException('Corrupt backup'); } catch (RuntimeException $e) {}
    $assert($m->inventory()===$rows);
    $db->query("INSERT INTO dt01_gen_user_module_access VALUES ('u','ambiguous')");
    try { $m->run($plan); throw new LogicException('Folder grant'); } catch (RuntimeException $e) {}
    $assert($m->inventory()===$rows);
    echo 'OK catalog · ',count($routes)," routes · forward, rollback, stale, tamper, grants\n";
}

try {
    config('Database')->tests['DBPrefix'] = '';
    $db=Config\Database::connect();
    if ($db->DBDriver !== 'SQLite3' || $db->getDatabase() !== ':memory:') throw new LogicException('SQLite memory only');
    testCatalog($db);
} catch (Throwable $e) {
    fwrite(STDERR,get_class($e).' '.$e->getMessage().' '.$e->getLine()."\n");
    exit(1);
}

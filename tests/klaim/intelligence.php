<?php
// php -d extension=sqlite3 tests/klaim/intelligence.php
use App\Libraries\ModuleAccess;
use Modules\Klaim\Models\IntelligenceModel;
use Modules\Klaim\Models\PendingModel;
use Modules\Klaim\Services\ClaimAnalytics;
use Modules\Klaim\Services\ClaimWorkspace;
use Modules\Ur\Models\DashboardModel;

if (PHP_SAPI !== 'cli') exit;
define('FCPATH', dirname(__DIR__, 2) . '/public/');
chdir(FCPATH);
require FCPATH . '../app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '/') . '/bootstrap.php';
define('ENVIRONMENT', 'testing');
Config\Services::codeigniter()->initialize();
require __DIR__ . '/analytics-fixture.php';

$checks = 0;
function verifyClaim($ok, string $message): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($message);
    ++$checks;
}
try {
    config('Database')->tests['DBPrefix'] = '';
    $db = Config\Database::connect();
    seedAnalytics($db);
    $nav = [];
    foreach (['ur/dashboard','ur/dataeklaim','klaim/pending','ur/icu','other/demo','klaim/berulang'] as $id=>$route) {
        [$package,$controller] = explode('/', $route);
        $nav[] = ['modules_id'=>'m'.$id,'modules_name'=>$controller,'modules_header_id'=>'folder','parent'=>'N',
            'package'=>$package,'def_controller'=>$controller,'active'=>'1'];
    }
    $nav[] = ['modules_id'=>'folder','modules_name'=>'Reports','modules_header_id'=>'','parent'=>'H','package'=>'','def_controller'=>'','active'=>'1'];
    $routing = new class extends App\Libraries\Routingsystem {
        public function __construct()
        {
            $this->uri = new CodeIgniter\HTTP\URI('https://example.test/ur/dataeklaim');
            $this->model = new class {
                public $rows;
                public function menu(): array { return $this->rows; }
            };
        }

        public function render(array $rows): array
        {
            $this->model->rows = $rows;
            $this->init();
            return $this->category();
        }
    };
    foreach ([[],['m0'],['m1'],['m2'],['m3'],['m4'],['m5'],['m0','m2'],['m1','m2']] as $ids) {
        $state = ['moduleIds'=>$ids];
        $rows = ModuleAccess::navigation($nav, $state);
        $sources = ClaimAnalytics::catalog(ClaimWorkspace::reports($rows), 'RS', 'PPK');
        $visible = (bool)array_diff($ids, ['m4']);
        verifyClaim(ModuleAccess::routeAllowed('klaim','intelligence',$nav,$state) === $visible, 'hub');
        verifyClaim(isset($sources['episode']) === (bool)array_intersect($ids,['m0','m1']), 'episode grant');
        verifyClaim(isset($sources['claim']) === in_array('m2',$ids), 'claim grant');
        verifyClaim(isset($sources['linked']) === ($ids === ['m1','m2']), 'intersection');
        $rendered = $routing->render($rows);
        $allowed = array_filter($rows, [ModuleAccess::class, 'hasRoute']);
        verifyClaim(array_column($rendered['launcher'], 'name') === array_values(array_column($allowed, 'modules_name'))
            && strpos($rendered['menu'], 'klaim/intelligence') === false
            && strpos($rendered['menunavbar'], 'klaim/intelligence') === false, 'catalog menu without synthetic links');
    }
    $registered = array_merge($nav, [['modules_id'=>'hub','modules_name'=>'Analitik terdaftar','modules_header_id'=>'folder',
        'package'=>'klaim','def_controller'=>'intelligence','parent'=>'N','active'=>'1','icon'=>'bi bi-diagram-3']]);
    $rendered = $routing->render(ModuleAccess::navigation($registered,['moduleIds'=>['m1','m2','hub']]));
    verifyClaim(array_column($rendered['launcher'],'name') === ['dataeklaim','pending','Analitik terdaftar']
        && $rendered['pageTitle']==='dataeklaim' && substr_count($rendered['menu'],'klaim/intelligence') === 1
        && strpos($rendered['menu'],'bi bi-diagram-3') !== false, 'catalog names, order, icon and active title');
    $reports = ClaimWorkspace::reports($nav);
    $model = new IntelligenceModel($db);
    $year = (string)date('Y');
    $query = static fn($source, $args=[]) => $model->analyze($args + ['year'=>$year,'source'=>$source], $reports, 'RS','PPK');
    $a = $query('episode',['mode'=>'summary']);
    $b = $query('claim',['mode'=>'summary']);
    $c = $query('linked',['mode'=>'summary']);
    $legacy = (new DashboardModel($db))->dataraweklaim('RS', $year);
    foreach (['samples'=>'jumlah_kasus','hospital'=>'tarif_rs','ina'=>'total_tarif','idrg'=>'idrg_total_tarif',
        'negative'=>'negative_cases','shortStay'=>'short_stay','longI'=>'long_sl1','shortIII'=>'short_sl3'] as $field=>$old) {
        verifyClaim($a['total'][$field] == array_sum(array_column($legacy,$old)), $field);
    }
    $raw = (new PendingModel($db))->aggregate('PPK',['year'=>$year,'service'=>'','month'=>'','status'=>'']);
    $old = Modules\Klaim\Services\PendingAnalytics::build($raw);
    verifyClaim($old['total']['count'] == $b['total']['samples'] && $old['total']['amount'] == $b['total']['submission'], 'snapshot');
    verifyClaim($old['statuses']['PENDING']['amount'] == $b['total']['amount'] && $b['total']['pendingValued'] == 4, 'pending nominal');
    verifyClaim($a['total']['gap'] == 10 && $a['total']['uniqueSep'] == 4 && $a['total']['los'] == 4, 'episode');
    verifyClaim(count($a['months']) === 12 && $a['months'][1] === null && $a['previous']['samples'] == 1, 'calendar');
    verifyClaim($b['total']['samples'] == 7 && $b['total']['uniqueSep'] == 4 && $b['total']['submission'] == 120, 'BAHV');
    verifyClaim($c['total']['samples'] == 3 && $c['total']['matched'] == 2 && $c['total']['pending'] == 1
        && $c['total']['pendingRows'] == 2 && $c['total']['amount'] == 90 && $c['total']['dispute'] == 1, 'no fan-out');
    verifyClaim(abs($c['total']['rate'] - 100/3)<0.001, 'denominator');
    verifyClaim($query('linked',['filter'=>'physician','value'=>'ALPHA'])['rows'][0]['samples'] == 1, 'pre-filter duplicates');
    verifyClaim($query('episode',['mode'=>'components'])['rows'][12]['value'] == 31, 'components');
    verifyClaim($query('claim',['status'=>'TIDAK LAYAK'])['rows'][0]['submission'] == 0, 'zero');
    verifyClaim($query('episode',['month'=>'2','mode'=>'summary'])['total'] === null, 'empty');
    verifyClaim($query('episode',['month'=>'1','service'=>'1','metric'=>'hospital','aggregation'=>'avg'])['rows'][0]['value'] == 135,'avg');
    verifyClaim(!$query('episode',['filter'=>'diagnosis','value'=>"' OR 1=1 --"])['rows'],'bound');
    foreach (ClaimAnalytics::catalog($reports,'RS','PPK') as $source=>$catalog) {
        foreach ($catalog['dimensions'] as $dimension=>$name) {
            $page = $query($source,['dimension'=>$dimension,'split'=>$dimension === 'service' ? 'month' : 'service']);
            verifyClaim(count($page['rows']) > 0 && !$page['more'], $name);
        }
        foreach ($catalog['metrics'] as $metric=>[$name,$aggregations]) foreach ($aggregations as $aggregation) {
            verifyClaim(count($query($source,compact('metric','aggregation'))['rows']) > 0, $name);
        }
    }
    foreach ([['refresh'=>'yes'],['year'=>'2013'],['service'=>'3'],['dimension'=>'sep'],['split'=>'service'],['metric'=>'sql'],
        ['aggregation'=>'max'],['sort'=>'desc'],['month'=>[]],['offset'=>'71'],['status'=>'PENDING'],['kode_rs'=>'X']] as $bad) {
        try { $query('episode',$bad); throw new RuntimeException('invalid query accepted'); }
        catch (InvalidArgumentException $e) { ++$checks; }
    }
    foreach ([['ur/dashboard','episode','physician'],['ur/dashboard','claim','status'],['klaim/pending','linked','physician'],
        ['ur/icu','episode','service'],['klaim/berulang','claim','service']] as [$grant,$source,$dimension]) {
        try { $model->analyze(compact('year','source','dimension'),[$grant=>'Report'],'RS','PPK'); throw new RuntimeException('permission'); }
        catch (InvalidArgumentException | DomainException $e) { ++$checks; }
    }
    verifyClaim($a['total']['physicians'] == 3 && $a['months'][0]['physicians'] == 2, 'distinct across months');
    $jan = $query('episode',['month'=>'1','mode'=>'summary']);
    verifyClaim($jan['total']['samples'] == 2 && $jan['months'][0]['period'] === '01'
        && $jan['months'][1] === null && $jan['previous']['samples'] == 1, 'one month with prior year');
    $inpatient = $query('linked',['service'=>'1','mode'=>'summary']);
    verifyClaim($inpatient['total']['matched'] == 2 && $inpatient['total']['samples'] == 3, 'early service scope');
    verifyClaim($query('linked',['filter'=>'category','value'=>'Beberapa kategori','dimension'=>'physician'])['rows'][0]['pending'] == 1, 'linked category filter');
    verifyClaim($query('linked',['filter'=>'outcome','value'=>'Beberapa status','dimension'=>'procedure'])['rows'][0]['amount'] == 90, 'linked status filter');
    verifyClaim($query('episode',['year'=>'2014','mode'=>'summary']) === ['total'=>null,'previous'=>null,'months'=>array_fill(0,12,null)], 'no groups');
    Config\Services::injectMock('cache', new CodeIgniter\Test\Mock\MockCache());
    $params = ['year'=>$year,'source'=>'episode','mode'=>'summary'];
    $cached = static fn($session,$extra=[]) => $model->analyze($extra+$params,$reports,'RS','PPK',[$session]);
    verifyClaim($cached('A') === $a, 'cold summary');
    $db->query("INSERT INTO dt01_bpjs_ur_dt (kode_rs,discharge_date,ptd,sep) VALUES ('RS','$year-04-01','1','S1')");
    verifyClaim($cached('A') === $a && $cached('B')['total']['samples'] == 7, 'session isolation');
    verifyClaim($cached('A',['refresh'=>'1'])['total']['uniqueSep'] == 4 && $cached('A')['total']['samples'] == 7, 'refresh and distinct SEP across months');
    $restricted = $model->analyze($params,['ur/dashboard'=>'Only dashboard'],'RS','PPK',['A']);
    verifyClaim(!isset($restricted['total']['physicians']) && !isset($restricted['total']['uniqueSep']), 'cache after grant change');
    verifyClaim($model->analyze($params,$reports,'X','PPK',['A'])['total']['samples'] == 1, 'cache hospital scope');
    ClaimAnalytics::invalidate();
    verifyClaim($cached('A',['month'=>'1'])['total']['samples'] == 2, 'cache month scope');
    $db->query("INSERT INTO dt01_bpjs_ur_dt (kode_rs,discharge_date,ptd,sep) VALUES ('RS','$year-05-01','1','S5')");
    verifyClaim($cached('A')['total']['samples'] == 8, 'import invalidation');
    echo "OK $checks checks\n";
} catch (Throwable $e) {
    fwrite(STDERR, get_class($e).' '.$e->getMessage().' '.$e->getLine()."\n");
    exit(1);
}

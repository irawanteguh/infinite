<?php
// Run with php tests/developer/spatial-launcher.php. No database or user session needed.
use App\Libraries\ModuleAccess;
use App\Libraries\Routingsystem;

define('FCPATH', dirname(__DIR__, 2) . '/public/');
chdir(FCPATH);
require FCPATH . '../app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '/') . '/bootstrap.php';
define('ENVIRONMENT', 'testing');
Config\Services::codeigniter()->initialize();

class LauncherFixture extends Routingsystem
{
    public function __construct()
    {
        $this->segment1 = 'qi';
        $this->segment2 = 'summary';
    }

    public function items(array $catalog, array $state): array
    {
        $this->resultmenu = ModuleAccess::navigation($catalog, $state);
        return $this->launcherItems();
    }
}

function verifyLauncher(bool $ok, string $case): void
{
    if (!$ok) {
        fwrite(STDERR, "FAIL {$case}\n");
        exit(1);
    }
}

$catalog = [];
foreach ([
    ['root', 'Layanan', '', '', ''],
    ['parent', 'Grup', 'root', 'qi', 'masterindikator'],
    ['allowed', 'Ringkasan & <contoh>', 'parent', 'qi', 'summary'],
    ['duplicate', 'Ringkasan & <contoh>', 'parent', 'qi', 'summary'],
    ['old', 'Nonaktif', 'root', 'qi', 'pdsa'],
    ['manager', 'Hak akses', 'root', 'hr', 'access'],
    ['home', 'Beranda', '', 'additional', 'welcomepage'],
] as [$id, $name, $parent, $package, $controller]) {
    $catalog[] = [
        'modules_id' => $id, 'modules_name' => $name, 'modules_header_id' => $parent,
        'package' => $package, 'def_controller' => $controller, 'parent' => $id === 'root' ? 'H' : 'N',
        'active' => $id === 'old' ? '0' : '1', 'icon' => 'bi bi-grid',
    ];
}
$fixture = new LauncherFixture();
$state = ['moduleIds' => ['allowed', 'duplicate', 'old', 'manager'], 'manager' => false];
$items = $fixture->items($catalog, $state);
verifyLauncher(array_column($items, 'url') === [site_url('qi/summary'), site_url('additional/welcomepage')], 'unique authorized routes');
verifyLauncher($items[0]['active'] && !$items[1]['active'], 'active route');
verifyLauncher($items[0]['group'] === 'Grup', 'denied parent is only a label');
$html = view('template/launcher', ['routingData' => ['launcher' => $items]]);
verifyLauncher(strpos($html, '&lt;contoh&gt;') !== false && strpos($html, '<contoh>') === false, 'escaped name');
verifyLauncher(substr_count($html, 'aria-current="page"') === 1, 'one active item');
verifyLauncher(count($fixture->items($catalog, [])) === 1, 'welcome without grants');
verifyLauncher($fixture->items([], $state) === [], 'empty catalog');
$state['manager'] = true;
verifyLauncher(in_array(site_url('hr/access'), array_column($fixture->items($catalog, $state), 'url'), true), 'manager grant');

echo "PASS 8 launcher checks\n";

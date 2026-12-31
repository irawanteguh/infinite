<script> var url = '<?php echo base_url();?>'; </script>

<title><?= esc($documentTitle ?? 'INFINITE | Integrated Healthcare Data Analytics Platform') ?></title>
<meta name="description" content="INFINITE is an integrated healthcare data analytics platform for hospital performance monitoring, clinical analytics, financial analysis, operational reporting, and business intelligence." />
<meta name="keywords" content="INFINITE, Healthcare Analytics, Hospital Data Analytics, Healthcare Business Intelligence, Hospital Dashboard, Medical Analytics, Clinical Analytics, Financial Analytics, Patient Analytics, Hospital Information System, INA-CBG, BPJS" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<meta charset="utf-8" />
<meta property="og:locale" content="en_US" />
<meta property="og:type" content="website" />
<meta property="og:title" content="INFINITE | Integrated Healthcare Data Analytics Platform" />
<meta property="og:description" content="Integrated healthcare data analytics platform for hospital performance, clinical analytics, financial analysis, operational monitoring, and executive reporting." />
<meta property="og:url" content="<?= base_url() ?>" />
<meta property="og:site_name" content="INFINITE" />


<?php
    $segments = service('uri')->getSegments();
    $segment1 = $segments[0] ?? '';
    $segment2 = $segments[1] ?? '';
    $isLanding = $segment1 === '' && $segment2 === '';
    $isAuthLogin = $segment1 === 'auth' && in_array($segment2, ['login', 'sign'], true);
    $isPublicAuth = $isLanding || $isAuthLogin;
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700&amp;display=swap" />
<link rel="icon" type="image/png" href="<?= esc(base_url('assets/media/logos/rsudpasarminggu.png'), 'attr') ?>" />

<link href="<?= base_url('assets/plugins/bootstrap-icons/bootstrap-icons.css') ?>" rel="stylesheet" type="text/css" />
<?php if (!$isPublicAuth): ?>
<link href="<?= base_url('assets/plugins/animate.css/animate.min.css') ?>" rel="stylesheet" type="text/css" />
<link href="<?= base_url('assets/plugins/fontawesome-6.5.1/css/all.min.css') ?>" rel="stylesheet" type="text/css" />

<link href="<?= base_url('assets/routingsystem/custom/fullcalendar/fullcalendar.bundle.css') ?>" rel="stylesheet" type="text/css" />
<?php endif; ?>
<?php if (!$isLanding): ?>
<link href="<?= base_url('assets/routingsystem/global/plugins.bundle.css') ?>" rel="stylesheet" type="text/css" />
<?php endif; ?>
<link href="<?= base_url('assets/routingsystem/css/style.bundle.css') ?>" rel="stylesheet" type="text/css" />

<?php $themePaletteCss = FCPATH . 'assets/css/root/theme-palette.css'; ?>
<?php if (is_file($themePaletteCss)): ?>
<link href="<?= base_url('assets/css/root/theme-palette.css?v=' . filemtime($themePaletteCss)) ?>" rel="stylesheet" type="text/css" />
<?php endif; ?>

<link href="<?= base_url('assets/css/auth/spatial-scene.css?v=' . filemtime(FCPATH . 'assets/css/auth/spatial-scene.css')) ?>" rel="stylesheet" />
<?php
    if ($isPublicAuth) {
        $pageStyles = [$isLanding ? 'auth/landing.css' : 'auth/sign.css'];
        foreach ($pageStyles as $style) {
            $path = 'assets/css/' . $style;
            if (!is_file(FCPATH . $path)) continue;
            echo '<link rel="stylesheet" href="' . esc(base_url($path . '?v=' . filemtime(FCPATH . $path)), 'attr') . '">' . PHP_EOL;
        }
    } elseif ($segment1 !== '' && $segment1 !== 'root' && $segment2 !== '') {
        $cssPage = $segment2;
        if ($segment1 === 'ur' && $segment2 === 'tarif') $cssPage = request()->getGet('type') === 'negatif' ? 'tarifnegatif' : 'tarifpositif';
        $cssFile = FCPATH . 'assets/css/' . $segment1 . '/' . $cssPage . '.css';
        if (file_exists($cssFile)) {
            echo PHP_EOL . '<!-- Load CSS Files Folder ' . $segment1 . '/' . $segment2 . ' -->' . PHP_EOL;
            echo "\t\t<link rel='stylesheet' type='text/css' href='" . base_url('assets/css/' . $segment1 . '/' . $cssPage . '.css?v=' . time()) . "'>" . PHP_EOL;
        }
    }

    $sharedStyles = $isPublicAuth ? ['geometric-banner.css', 'button-theme.css', 'typography.css', 'spatial.css', 'modal-scroll.css'] : [
        'navigation-menu.css',
        'geometric-banner.css',
        'headorganization.css',
        'table-header.css',
        'button-theme.css',
        'typography.css',
        'compact-layout.css',
        'filter-card.css',
        'word-cloud.css',
        'report-progress.css',
        'data-loading.css',
        'table-card.css',
        'select-theme.css',
        'json-viewer.css',
        'spatial.css',
        'modal-scroll.css',
    ];
    foreach ($sharedStyles as $stylesheet):
        $cssPath = 'assets/css/root/' . $stylesheet;
        $cssFile = FCPATH . $cssPath;
        if (!is_file($cssFile)) {
            continue;
        }
?>
<link href="<?= base_url($cssPath . '?v=' . filemtime($cssFile)) ?>" rel="stylesheet" type="text/css" />
<?php endforeach; ?>

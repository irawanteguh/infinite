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


<link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700" />
<link rel="shortcut icon" href="<?= base_url('assets/favicon/favicon.ico') ?>" />

<link href="<?= base_url('assets/plugins/bootstrap-icons/bootstrap-icons.css') ?>" rel="stylesheet" type="text/css" />
<link href="<?= base_url('assets/plugins/animate.css/animate.min.css') ?>" rel="stylesheet" type="text/css" />
<link href="<?= base_url('assets/plugins/fontawesome-6.5.1/css/all.min.css') ?>" rel="stylesheet" type="text/css" />

<link href="<?= base_url('assets/routingsystem/custom/fullcalendar/fullcalendar.bundle.css') ?>" rel="stylesheet" type="text/css" />
<link href="<?= base_url('assets/routingsystem/global/plugins.bundle.css') ?>" rel="stylesheet" type="text/css" />
<link href="<?= base_url('assets/routingsystem/css/style.bundle.css') ?>" rel="stylesheet" type="text/css" />

<?php $themePaletteCss = FCPATH . 'assets/css/root/theme-palette.css'; ?>
<?php if (is_file($themePaletteCss)): ?>
<link href="<?= base_url('assets/css/root/theme-palette.css?v=' . filemtime($themePaletteCss)) ?>" rel="stylesheet" type="text/css" />
<?php endif; ?>

<?php

    $uri      = service('uri');
    $segments = $uri->getSegments();
    $segment1 = $segments[0] ?? '';
    $segment2 = $segments[1] ?? '';

    $isLanding = ($segment1 === '' && $segment2 === '');
    $isAuthLogin = ($segment1 === 'auth' && in_array($segment2, ['login', 'sign'], true));

    if ($isLanding) {
        $cssFile = FCPATH . 'assets/css/auth/landing.css';
        if (file_exists($cssFile)) {
            echo PHP_EOL.'<!-- Load Auth Landing CSS -->'.PHP_EOL;
            echo "\t\t<link rel='stylesheet' type='text/css' href='".base_url('assets/css/auth/landing.css?v=' . time())."' />".PHP_EOL;
        }
    }

    if ($isAuthLogin) {
        $cssFile = FCPATH . 'assets/css/auth/sign.css';
        if (file_exists($cssFile)) {
            echo PHP_EOL.'<!-- Load Auth Sign CSS -->'.PHP_EOL;
            echo "\t\t<link rel='stylesheet' type='text/css' href='".base_url('assets/css/auth/sign.css?v=' . time())."' />".PHP_EOL;
        }
    }


    if ($segment1 !== '' && $segment1 !== 'root' && $segment2 !== '') {
        $cssPage = ($segment1 === 'pe' && $segment2 === 'dashboardpremprom') ? 'dashboard' : $segment2;
        $cssFile = FCPATH . 'assets/css/' . $segment1 . '/' . $cssPage . '.css';
        if (file_exists($cssFile)) {
            echo PHP_EOL . '<!-- Load CSS Files Folder ' . $segment1 . '/' . $segment2 . ' -->' . PHP_EOL;
            echo "\t\t<link rel='stylesheet' type='text/css' href='" . base_url('assets/css/' . $segment1 . '/' . $cssPage . '.css?v=' . time()) . "'>" . PHP_EOL;
        }
    }

    $sharedStyles = [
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
        'table-card.css',
        'select-theme.css',
        'json-viewer.css',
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

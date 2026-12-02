<script>const logoutUrl = "<?= site_url('auth/logout'); ?>";</script>
<script src="<?= base_url('assets/routingsystem/global/plugins.bundle.js') ?>"></script>
<script src="<?= base_url('assets/routingsystem/custom/datatables/datatables.bundle.js') ?>"></script>
<script src="<?= base_url('assets/routingsystem/scripts.bundle.js') ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>

<script src="<?= base_url('assets/plugins/amcharts_5.21.2/index.js') ?>"></script>
<script src="<?= base_url('assets/plugins/amcharts_5.21.2/themes/Animated.js') ?>"></script>
<script src="<?= base_url('assets/plugins/amcharts_5.21.2/wc.js') ?>"></script>

<?php
    $uri = service('uri');
    $segments = $uri->getSegments();
    $segment1 = $segments[0] ?? '';
    $segment2 = $segments[1] ?? '';
    $segment3 = $segments[2] ?? '';

    $isAuthLogin = ($segment1 === 'auth' && in_array($segment2, ['login', 'sign'], true));

    if ($isAuthLogin) {
        $jsFile = FCPATH . 'assets/js/auth/sign.js';
        if (file_exists($jsFile)) {
            echo '<script type="text/javascript" src="' . base_url('assets/js/auth/sign.js?v=' . time()) . '"></script>' . PHP_EOL;
        }
    }

    $jspathroot = FCPATH . 'assets/js/root/';
    if (is_dir($jspathroot)) {
        $jsFiles = glob($jspathroot . '*.js');
        foreach ($jsFiles as $jsFile) {
            $jsFilename = basename($jsFile);
            echo '<script type="text/javascript" src="' . base_url('assets/js/root/' . $jsFilename . '?v=' . filemtime($jsFile)) . '"></script>' . PHP_EOL;
        }
    }

    if ($segment1 !== '' && $segment2 !== '') {
        if ($segment1 === 'ur' && $segment2 === 'analystsl' && $segment3 === 'simulation') {
            $segment2 = 'analystslsimulation';
        }
        $jsPage = ($segment1 === 'pe' && in_array($segment2, ['prom', 'skm', 'premgeneral'], true)) ? 'prem' : $segment2;
        if ($segment1 === 'pe' && $segment2 === 'dashboardpremprom') $jsPage = 'dashboard';
        if ($segment1 === 'qi' && $segment2 === 'summarydept') {
            $jsPage = 'summary';
        }
        if ($segment1 === 'ur' && $segment2 === 'malnutrisi' && $segment3 === 'detail') {
            $jsPage = 'malnutrisidetail';
        }
        if ($segment1 === 'ur' && in_array($segment2, ['tarifpositif', 'tarifnegatif'], true) && $segment3 === 'detail') {
            $jsPage = 'tarifdetail';
        }
        if ($segment1 === 'ur' && $segment2 === 'severity1' && $segment3 === 'detail') {
            $jsPage = 'severity1detail';
        }
        if ($segment1 === 'ur' && $segment2 === 'severity3' && $segment3 === 'detail') {
            $jsPage = 'severity3detail';
        }
        if ($segment1 === 'ur' && $segment2 === 'los' && $segment3 === 'detail') {
            $jsPage = 'losdetail';
        }
        if ($segment1 === 'ur' && $segment2 === 'ventilator' && $segment3 === 'detail') {
            $jsPage = 'ventilatordetail';
        }
        if ($segment1 === 'ur' && $segment2 === 'pneumonia' && $segment3 === 'detail') {
            $jsPage = 'pneumoniadetail';
        }
        if ($segment1 === 'ur' && $segment2 === 'dm' && $segment3 === 'detail') {
            $jsPage = 'dmdetail';
        }
        if ($segment1 === 'ur' && in_array($segment2, ['tumor','diagnosa','icu','biaya'], true) && $segment3 === 'detail') {
            $jsPage = $segment2 . 'detail';
        }
        if ($segment1 === 'ur' && in_array($segment2, ['auditkoding','topup'], true) && $segment3 === 'detail') {
            $jsPage = $segment2 . 'detail';
        }
        if ($segment1 === 'klaim' && in_array($segment2, ['slitlamp','berulang'], true)) {
            $jsPage = 'claimcases';
        }
        if ($segment1 === 'klaim' && in_array($segment2, ['pending','slitlamp','berulang'], true)) {
            echo '<script src="' . base_url('assets/js/klaim/line-chart.js?v=' . time()) . '"></script>' . PHP_EOL;
        }
        $jspath = FCPATH . 'assets/js/' . $segment1 . '/' . $jsPage . '.js';
        if (file_exists($jspath)) {
            echo '<script type="text/javascript" src="' . base_url('assets/js/' . $segment1 . '/' . $jsPage . '.js?v=' . time()) . '"></script>' . PHP_EOL;
        }
    }

    if ($segment1 === 'qi' && $segment2 === 'pdsa' && $segment3 === 'diagram') {
        $diagramJs = FCPATH . 'assets/js/qi/pdsadiagram.js';
        if (file_exists($diagramJs)) {
            echo '<script type="text/javascript" src="' . base_url('assets/js/qi/pdsadiagram.js?v=' . time()) . '"></script>' . PHP_EOL;
        }
    }
?>

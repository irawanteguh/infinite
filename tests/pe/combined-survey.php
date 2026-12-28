<?php
// php tests/pe/combined-survey.php — synthetic rendering, no database.
if (PHP_SAPI !== 'cli') exit;
define('FCPATH', dirname(__DIR__, 2) . '/public/');
require FCPATH . '../app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '/\\') . '/bootstrap.php';
define('ENVIRONMENT', 'testing');
Config\Services::codeigniter()->initialize();
helper('url');
$request = new \CodeIgniter\HTTP\IncomingRequest(
    config('App'), new \CodeIgniter\HTTP\SiteURI(config('App'), 'pe/skm'), null,
    new \CodeIgniter\HTTP\UserAgent()
);
Config\Services::injectMock('request', $request);

$base = [
    'instrument' => ['instrument_id' => 'synthetic', 'name' => 'Survei Uji', 'code' => 'CUSTOM', 'respondent' => 'Pasien', 'measurement' => 'PREM'],
    'questions' => [['question_id' => 'q1', 'domain_id' => 'd1', 'domain' => 'Pelayanan', 'question' => 'Pertanyaan Uji', 'sort_order' => 1]],
    'error' => '', 'submissionToken' => str_repeat('a', 64), 'revision' => 'synthetic-revision',
    'tenant' => ['group_id' => 'synthetic-group', 'org_id' => 'synthetic-org'],
    'phase' => null, 'visit' => ['service_type' => 'IGD', 'medical_record_number' => ''],
    'combinedProgress' => null, 'skmReview' => null,
];
$checks = 0;
function checkCombined($ok, string $message): void
{
    global $checks;
    if (!$ok) throw new \RuntimeException($message);
    $checks++;
}
$skm = $base;
$skm['surveyType'] = 'SKM';
$skm['surveyPath'] = 'pe/skm';
$skm['combinedProgress'] = ['completed' => 0, 'total' => 3, 'upcomingDomains' => ['Akses pelayanan', 'Komunikasi petugas']];
$html = view('Modules\\Pe\\Views\\v_prem', $skm, ['saveData' => false]);
checkCombined(strpos($html, 'data-progress-total="3"') !== false, 'SKM includes PREM in total.');
checkCombined(strpos($html, 'data-progress-completed="0"') !== false, 'SKM starts at zero.');
checkCombined(strpos($html, 'id="prem-review"') === false, 'SKM skips final review.');
checkCombined(strpos($html, 'PREM · Berikutnya') === false, 'Generic PREM placeholder is removed.');
checkCombined(strpos($html, 'Akses pelayanan') !== false && strpos($html, 'Komunikasi petugas') !== false, 'Actual PREM domains are visible.');
checkCombined(strpos($html, 'prem-step-number">3</span><span>Komunikasi petugas') !== false, 'Upcoming domain numbering follows SKM.');

$prem = $base;
$prem['surveyType'] = 'PREM';
$prem['surveyPath'] = 'pe/skm';
$prem['visit']['skm_response_id'] = 'synthetic-response';
$prem['combinedProgress'] = ['completed' => 2, 'total' => 3, 'completedDomains' => ['Survei Kepuasan Masyarakat']];
$prem['skmReview'] = [
    'answers' => [['question_text' => '<script>question</script>', 'score' => 4, 'answer_options' => ['Buruk', 'Kurang', 'Baik', 'Sangat Baik']]],
    'suggestions' => '<script>suggestion</script>',
];
$html = view('Modules\\Pe\\Views\\v_prem', $prem, ['saveData' => false]);
checkCombined(strpos($html, 'data-progress-completed="2"') !== false, 'PREM retains SKM count.');
checkCombined(strpos($html, 'Survei Kepuasan Masyarakat') !== false, 'Saved SKM domain remains visible.');
checkCombined(strpos($html, 'prem-step-number">2</span><span>Pelayanan') !== false, 'Current PREM domain numbering follows saved SKM domains.');
checkCombined(strpos($html, 'aria-valuemax="3" aria-valuenow="2"') !== false, 'Progress accessibility matches combined count.');
checkCombined(strpos($html, 'Periksa jawaban SKM dan PREM') !== false, 'Combined review title.');
checkCombined(strpos($html, 'id="prem-skm-review"') !== false, 'Saved SKM review is available.');
checkCombined(strpos($html, '4 — Sangat Baik') !== false, 'Saved SKM uses its own answer labels.');
checkCombined(strpos($html, '<script>question</script>') === false && strpos($html, '&lt;script&gt;question&lt;/script&gt;') !== false, 'Saved question is escaped.');
checkCombined(strpos($html, '<script>suggestion</script>') === false && strpos($html, '&lt;script&gt;suggestion&lt;/script&gt;') !== false, 'Saved suggestion is escaped.');
checkCombined(strpos($html, 'SKM DAN PREM BERHASIL DIKIRIM') !== false, 'Final completion covers both surveys.');

foreach (['PREM', 'PROM'] as $type) {
    $standalone = $base + ['surveyType' => $type, 'surveyPath' => 'pe/' . strtolower($type)];
    $html = view('Modules\\Pe\\Views\\v_prem', $standalone, ['saveData' => false]);
    checkCombined(strpos($html, 'data-progress-total="1"') !== false, 'Standalone retains its own total.');
    checkCombined(strpos($html, 'id="prem-skm-review"') === false, 'Standalone does not include SKM answers.');
    checkCombined(strpos($html, 'Periksa jawaban Anda') !== false, 'Standalone review is retained.');
}
echo 'OK ' . $checks . " combined survey rendering checks.\n";

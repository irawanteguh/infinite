<?php
// php tests/pe/public-csrf.php — synthetic requests, no database or login session.
if (PHP_SAPI !== 'cli') exit;
define('FCPATH', dirname(__DIR__, 2) . '/public/');
require FCPATH . '../app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '/\\') . '/bootstrap.php';
define('ENVIRONMENT', 'testing');
Config\Services::codeigniter()->initialize();
helper('url');

class PublicVisitFixtureModel
{
    public function resolveInstrument($id, $group, $org)
    {
        return ['instrument_id' => $id, 'type' => 'PREM'];
    }
    public function validateVisit($service, $mr)
    {
        return ['service_type' => 'RJ', 'medical_record_number' => '00001'];
    }
}

class PublicVisitFixture extends \Modules\Pe\Controllers\Prem
{
    protected $modelClass = PublicVisitFixtureModel::class;
    protected function publicScope(): array
    {
        return ['group_id' => 'synthetic-group', 'org_id' => 'synthetic-org'];
    }
    protected function formTokens(?string $namespace = null): array
    {
        return [str_repeat('a', 64) => $this->publicScope() + ['instrument_id' => 'synthetic-instrument']];
    }
    protected function saveFormTokens(array $tokens, ?string $namespace = null): void {}
}

function publicRequest(array $cookies, array $post)
{
    $_POST = $post;
    $request = new \CodeIgniter\HTTP\IncomingRequest(
        config('App'), new \CodeIgniter\HTTP\SiteURI(config('App'), 'pe/prem/visit'), null,
        new \CodeIgniter\HTTP\UserAgent()
    );
    $request->setMethod('post');
    $request->setGlobal('post', $post);
    $request->setGlobal('cookie', $cookies);
    Config\Services::injectMock('request', $request);
    Config\Services::injectMock('response', new \CodeIgniter\HTTP\Response(config('App')));
    return $request;
}

$checks = 0;
function checkPublicCsrf($ok, string $message): void
{
    global $checks;
    if (!$ok) throw new \RuntimeException($message);
    $checks++;
}

$securityConfig = new Config\Security();
$securityConfig->csrfProtection = 'cookie';
$securityConfig->regenerate = true;
Config\Services::injectMock('session', new class {
    public function __call($method, $arguments) { throw new \RuntimeException('Login session must not be used.'); }
});
$initial = str_repeat('b', 32);
publicRequest([$securityConfig->cookieName => $initial], [
    $securityConfig->tokenName => $initial, 'submission_token' => str_repeat('a', 64),
]);
$security = new \CodeIgniter\Security\Security($securityConfig);
checkPublicCsrf($security->getHash() === $initial, 'Initial request cookie must be restored.');
Config\Services::injectMock('security', $security);
$redirect = (new PublicVisitFixture())->visit();
checkPublicCsrf($redirect->getStatusCode() === 303, 'Visit must redirect to the survey.');
$cookies = $redirect->getCookies();
$csrfCookies = array_values(array_filter($cookies, static function ($cookie) use ($securityConfig) {
    return $cookie->getName() === $securityConfig->cookieName;
}));
checkPublicCsrf(count($csrfCookies) === 1, 'Redirect must carry the regenerated CSRF cookie.');
$rotated = $csrfCookies[0]->getValue();
checkPublicCsrf($rotated !== $initial, 'CSRF rotation must remain enabled.');

// The next page and POST see the same rotated cookie without any login session.
$next = publicRequest([$securityConfig->cookieName => $rotated], [$securityConfig->tokenName => $rotated]);
$nextSecurity = new \CodeIgniter\Security\Security($securityConfig);
$nextSecurity->verify($next);
checkPublicCsrf(true, 'Following submission accepts the rotated token.');

foreach ([$initial, 'invalid', null] as $invalid) {
    $post = $invalid === null ? [] : [$securityConfig->tokenName => $invalid];
    $request = publicRequest([$securityConfig->cookieName => $rotated], $post);
    $nextSecurity = new \CodeIgniter\Security\Security($securityConfig);
    $rejected = false;
    try { $nextSecurity->verify($request); }
    catch (\CodeIgniter\Security\Exceptions\SecurityException $e) { $rejected = true; }
    checkPublicCsrf($rejected, 'Stale, invalid, or missing CSRF tokens must be rejected.');
}
echo 'OK ' . $checks . " public CSRF checks, without database or login session.\n";

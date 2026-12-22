<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface{

    public function before(RequestInterface $request, $arguments = null){
        $session = session();
        $probe = strtoupper($request->getMethod()) === 'GET' && $request->getHeaderLine('X-Connection-Check') === '1';

        if (!$session->get('loggedin')) {
            if ($probe) return service('response')->setStatusCode(401)->setJSON(['connection' => 'session_expired']);
            return redirect()->to(site_url('/'));
        }

        $segments = $request->getUri()->getSegments();
        $package = (string) ($segments[0] ?? '');
        $controller = (string) ($segments[1] ?? '');
        if (strtolower($package) === 'pe' && in_array(strtolower($controller), ['dashboardpremprom', 'dashboardprom'], true)) $controller = 'dashboard';
        if (\App\Libraries\ModuleAccess::isWelcome($package,$controller)) return $request;
        if ($segments === ['developer', 'faq'] && strtoupper($request->getMethod()) === 'GET') {
            return $request;
        }
        try {
            $model = new \Modules\Hr\Models\AccessModel();
            $state = $model->state((string)$session->get('groupid'),(string)$session->get('orgid'),(string)$session->get('userid'));
            $modules = (new \App\Models\Modelrouting())->allMenus();
            if (\App\Libraries\ModuleAccess::routeAllowed($package,$controller,$modules,$state)) {
                if ($probe) return service('response')->setHeader('Cache-Control', 'no-store')->setJSON(['connection' => 'restored']);
                return $request;
            }
            if ($probe) return service('response')->setStatusCode(403)->setJSON(['connection' => 'access_denied']);
        } catch (\Throwable $e) {
            log_message('error','Module permission lookup failed: {message}',['message'=>$e->getMessage()]);
            $response = service('response')->setStatusCode(503)->setHeader('Retry-After', '15');
            if ($request->isAJAX() || strpos($request->getHeaderLine('Accept'), 'application/json') !== false) {
                return $response->setJSON(['responseCode' => '01', 'responseHead' => 'error',
                    'responseDesc' => 'Koneksi layanan terganggu. Hak akses belum dapat diperiksa. Silakan coba kembali.']);
            }
            return $response->setContentType('text/html')->setBody(view('errors/html/access_unavailable', [
                'connectionFailure' => $e instanceof \CodeIgniter\Database\Exceptions\DatabaseException,
            ]));
        }
        $json = $request->isAJAX() || strpos($request->getHeaderLine('Accept'), 'application/json') !== false;
        \App\Libraries\UserActivity::record($request, 'denied', $json ? 403 : 302);
        if ($json) {
            return service('response')->setStatusCode(403)->setJSON(['responseCode'=>'01','responseDesc'=>'Akses modul belum diberikan. Hubungi pengelola akses organisasi.']);
        }
        return redirect()->to(site_url('additional/welcomepage'));

    }

    public function after(RequestInterface $request,ResponseInterface $response,$arguments = null){
        // Tidak ada proses setelah request.
    }
}

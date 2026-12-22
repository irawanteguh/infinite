<?php
namespace Modules\Klaim\Controllers;

use App\Controllers\BaseController;
use App\Models\Modelrouting;
use Modules\Klaim\Models\IntelligenceModel;
use Modules\Klaim\Services\ClaimAnalytics;
use Modules\Klaim\Services\ClaimWorkspace;

final class Intelligence extends BaseController
{
    private function context(): array
    {
        $reports = ClaimWorkspace::reports((new Modelrouting())->menu());
        $hospital = trim((string)$this->session->get('koders'));
        $provider = trim((string)$this->session->get('kodeppk'));
        return [$reports, $hospital, $provider];
    }

    public function index()
    {
        if (strtoupper(request()->getMethod()) !== 'GET') return response()->setStatusCode(405);
        [$reports, $hospital, $provider] = $this->context();
        if (!$reports) return response()->setStatusCode(403);
        $catalog = ClaimAnalytics::catalog($reports, $hospital, $provider);
        $groups = ClaimWorkspace::GROUPS;
        return response()->setHeader('Cache-Control', 'private, no-store')->setBody(view('template/dashboard-light-aside', [
            'documentTitle'=>'Claim Intelligence | Infinite',
            'contents'=>view('Modules\Klaim\Views\v_intelligence', compact('reports','catalog','groups')),
        ]));
    }

    public function explore()
    {
        $response = response()->setHeader('Cache-Control', 'private, no-store');
        if (strtoupper(request()->getMethod()) !== 'POST') return $response->setStatusCode(405)->setHeader('Allow','POST');
        try {
            [$reports, $hospital, $provider] = $this->context();
            $payload = request()->getPost();
            unset($payload[csrf_token()]);
            $scope = [
                $this->session->get('groupid'), $this->session->get('orgid'),
                $this->session->get('departmentid'), $this->session->get('userid'), session_id(),
            ];
            // The two read-only datasets must not block one another or other pages via PHP's session lock.
            $this->session->close();
            $data = (new IntelligenceModel())->analyze($payload, $reports, $hospital, $provider, $scope);
            return $response->setJSON(['responseCode'=>'00', 'responseResult'=>$data]);
        } catch (\DomainException $e) {
            return $response->setStatusCode(403)->setJSON(['responseCode'=>'01', 'responseDesc'=>'Sumber tidak tersedia untuk akun dan organisasi ini.']);
        } catch (\InvalidArgumentException $e) {
            return $response->setStatusCode(422)->setJSON(['responseCode'=>'01', 'responseDesc'=>'Periksa periode, filter, dimensi, dan ukuran yang dipilih.']);
        } catch (\Throwable $e) {
            $code = (int)$e->getCode();
            $timeout = in_array($code, [1969,3024], true);
            log_message('error', 'Analisis klaim gagal ({type}, kode {code}).', ['type'=>get_class($e), 'code'=>$code]);
            return $response->setStatusCode(503)->setJSON(['responseCode'=>'01', 'responseDesc'=>$timeout
                ? 'Waktu kueri habis. Pilih satu bulan lalu tekan Perbarui.'
                : 'Analisis gagal dimuat. Silakan coba kembali.']);
        }
    }
}

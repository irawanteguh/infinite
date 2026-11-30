<?php
namespace Modules\Satusehat\Controllers;

use App\Controllers\BaseController;
use Modules\Satusehat\Libraries\BirthWorkspace;
use Modules\Satusehat\Libraries\EncounterRegistration;
use Modules\Satusehat\Models\LocationModel;

class Location extends BaseController
{
    public function index()
    {
        if (!session()->get('loggedin')) return redirect()->to(site_url('auth/login'));
        $environments = [];
        $loadError = '';
        try {
            $workspace = new BirthWorkspace();
            $workspace->scope();
            $environments = $workspace->environments();
        } catch (\Throwable $e) {
            $loadError = 'Environment belum dapat dimuat.';
        }
        return view('template/dashboard-light-aside', ['contents' => view('Modules\Satusehat\Views\v_location', compact('environments', 'loadError')), 'environments' => $environments]);
    }

    private function execute(string $action)
    {
        $exchange = null;
        try {
            $workspace = new BirthWorkspace();
            $scope = $workspace->scope();
            $write = $action !== 'data';
            if ($write) {
                if (strtolower(request()->getMethod()) !== 'post') return response()->setStatusCode(405)->setJSON(['error' => 'Gunakan POST.']);
                service('security')->verify(request());
            }
            $input = $write ? request()->getJSON(true) : request()->getGet();
            if (!is_array($input)) throw new \InvalidArgumentException('Permintaan tidak valid.');
            $service = new EncounterRegistration();
            $env = $service->environment((string)($input['environment_id'] ?? ''));
            $group = (string)session()->get('groupid');
            $org = (string)session()->get('orgid');
            $model = new LocationModel();
            // Check storage before making any remote request.
            $records = $model->records($group, $org, $env['hash']);
            $organizations = (new \Modules\Satusehat\Models\OrganizationModel())->records($group, $org, $env['hash']);
            if (!$write) return response()->setHeader('Cache-Control', 'no-store')->setJSON(['data' => ['records' => $records, 'rootId' => $env['org_ihs'], 'organizations' => $organizations], 'csrfHash' => csrf_hash()]);
            $lock = fopen(WRITEPATH . 'location-' . $scope . '.lock', 'c');
            if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) throw new \DomainException('Location sedang diproses. Tunggu hingga selesai.');
            try {
                if ($action === 'sync') {
                    $synced = [];
                    foreach (array_unique(array_merge([$env['org_ihs']], array_column($organizations, 'id'))) as $manager) {
                        $locations = $service->resources($workspace, $group, $org, (string)session()->get('userid'), $env, 'Location', ['organization' => $manager]);
                        foreach ($locations as $location) {
                            if (basename($location['managingOrganization']['reference'] ?? '') === $manager && !empty($location['id'])) $synced[$location['id']] = $location;
                        }
                    }
                    $records = array_values($synced);
                } else {
                    $id = (string)($input['id'] ?? ''); $original = [];
                    if ($action === 'update') {
                        if (!preg_match('/^[A-Za-z0-9.-]{1,64}$/D', $id) || !in_array($id, array_column($records, 'id'), true)) throw new \InvalidArgumentException('Location tidak tersedia pada master environment aktif.');
                        $latest = $service->bridge($workspace, $group, $org, (string)session()->get('userid'), $env, 'GET', 'Location/' . $id);
                        if ($latest['status'] !== 200 || ($latest['body']['resourceType'] ?? '') !== 'Location' || ($latest['body']['id'] ?? '') !== $id) throw new \DomainException('Location terbaru belum dapat diverifikasi.');
                        $original = $latest['body'];
                    }
                    $body = \Modules\Satusehat\Libraries\LocationPayload::build($input, $env, $records, $organizations, $original);
                    $exchange = ['method' => $action === 'update' ? 'PUT' : 'POST', 'path' => $action === 'update' ? 'Location/' . $id : 'Location', 'status' => null, 'requestBody' => $body, 'responseBody' => null];
                    $result = $service->bridge($workspace, $group, $org, (string)session()->get('userid'), $env, $exchange['method'], $exchange['path'], $body);
                    $exchange['status'] = $result['status']; $exchange['responseBody'] = $result['body'];
                    if ($result['status'] < 200 || $result['status'] >= 300) throw new \DomainException('SATUSEHAT menolak Location (HTTP ' . $result['status'] . '). Lihat Response body.');
                    if ($action === 'update' && ($result['body']['id'] ?? '') !== $id) throw new \DomainException('ID response tidak sesuai. Lakukan Sync sebelum mencoba kembali.');
                    $records = [$result['body']];
                }
                $model->store($group, $org, $env['hash'], $records);
                return response()->setHeader('Cache-Control', 'no-store')->setJSON(['data' => ['count' => count($records), 'exchange' => $exchange], 'csrfHash' => csrf_hash()]);
            } finally {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Location: {message}', ['message' => $e->getMessage()]);
            $message = $e instanceof \DomainException || $e instanceof \InvalidArgumentException ? $e->getMessage() : 'Location gagal diproses. Periksa log bridging lalu lakukan Sync sebelum mengulangi penambahan.';
            return response()->setStatusCode(422)->setHeader('Cache-Control', 'no-store')->setJSON(['error' => $message, 'exchange' => $exchange, 'csrfHash' => csrf_hash()]);
        }
    }

    public function data() { return $this->execute('data'); }
    public function sync() { return $this->execute('sync'); }
    public function update() { return $this->execute('update'); }
    public function create() { return $this->execute('create'); }
}

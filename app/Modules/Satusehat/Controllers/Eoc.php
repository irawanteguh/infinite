<?php
namespace Modules\Satusehat\Controllers;

use App\Controllers\BaseController;
use Modules\Satusehat\Libraries\BirthWorkspace;
use Modules\Satusehat\Libraries\EncounterRegistration;
use Modules\Satusehat\Models\PatientModel;

class Eoc extends BaseController
{
    public function index()
    {
        $workspace = new BirthWorkspace();
        $workspace->scope();
        return view('template/dashboard-light-aside', ['contents' => view('Modules\Satusehat\Views\v_eoc', ['environments' => $workspace->environments()])]);
    }

    private function execute($action)
    {
        try {
            if (strtolower(request()->getMethod()) !== 'post') return response()->setStatusCode(405)->setJSON(['error' => 'Gunakan POST.']);
            service('security')->verify(request());
            $input = request()->getJSON(true);
            if (!is_array($input)) throw new \InvalidArgumentException('Permintaan tidak valid.');
            $workspace = new BirthWorkspace();
            $scope = $workspace->scope();
            $service = new EncounterRegistration();
            $env = $service->environment((string)($input['environment_id'] ?? ''));
            $group = (string)session()->get('groupid'); $org = (string)session()->get('orgid'); $user = (string)session()->get('userid');
            $master = new PatientModel();
            $episodes = new \Modules\Satusehat\Models\EpisodeModel();
            if ($action === 'patients') {
                $query = '';
                $data = ['patients' => array_map([$master, 'toResource'], $master->searchForOrganization($group, $org, $query, $env['sandbox']))];
            } elseif ($action === 'search') {
                $warning = null;
                try {
                    $resources = $service->resources($workspace, $group, $org, $user, $env, 'EpisodeOfCare', ['organization' => $env['org_ihs']]);
                    foreach ($resources as $episode) {
                        if (($episode['managingOrganization']['reference'] ?? '') === 'Organization/' . $env['org_ihs']) {
                            $episodes->store($group, $org, $env, $episode);
                        }
                    }
                } catch (\Throwable $e) {
                    $warning = 'Sinkronisasi SATUSEHAT belum berhasil. Menampilkan EOC yang sudah tersimpan lokal.';
                }
                $data = ['resources' => $episodes->resources($group, $org, $env), 'warning' => $warning];
            } else {
                $patient = $master->findForOrganization($group, $org, 'ihs', (string)($input['patient_id'] ?? ''), $env['sandbox']);
                if (!$patient) throw new \InvalidArgumentException('Pilih pasien dari master organisasi.');
                {
                    $body = \Modules\Satusehat\Libraries\EpisodePayload::build($input, $patient, $env);
                    $lock = fopen(WRITEPATH . 'eoc-' . $scope . '.lock', 'c');
                    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) throw new \DomainException('Pembuatan episode sedang berlangsung. Tunggu hingga selesai.');
                    try {
                        $identifier = $body['identifier'][0];
                        $existing = $service->resources($workspace, $group, $org, $user, $env, 'EpisodeOfCare', ['identifier' => $identifier['system'] . '|' . $identifier['value']]);
                        if ($existing) {
                            foreach ($existing as $episode) $episodes->store($group, $org, $env, $episode);
                            throw new \DomainException('Nomor EOC sudah tersedia dan telah disimpan lokal. Pilih ulang environment untuk memuat daftar.');
                        }
                        $result = $service->bridge($workspace, $group, $org, $user, $env, 'POST', 'EpisodeOfCare', $body);
                        $warning = null;
                        if ($result['status'] >= 200 && $result['status'] < 300 && ($result['body']['resourceType'] ?? '') === 'EpisodeOfCare') {
                            try { $episodes->store($group, $org, $env, $result['body']); }
                            catch (\Throwable $e) { $warning = 'Episode berhasil dibuat di SATUSEHAT, tetapi penyimpanan lokal belum berhasil. Pilih ulang environment untuk sinkronisasi; jangan buat ulang episode.'; }
                        }
                        $data = ['warning' => $warning, 'status' => $result['status'], 'requestBody' => $body, 'responseBody' => $result['body']];
                    } finally { flock($lock, LOCK_UN); fclose($lock); }
                }
            }
            return response()->setHeader('Cache-Control', 'no-store')->setJSON(['data' => $data, 'csrfHash' => csrf_hash()]);
        } catch (\CodeIgniter\Security\Exceptions\SecurityException $e) {
            return response()->setStatusCode(403)->setJSON(['error' => 'Sesi keamanan berakhir. Muat ulang halaman.', 'csrfHash' => csrf_hash()]);
        } catch (\InvalidArgumentException | \DomainException $e) {
            return response()->setStatusCode(422)->setJSON(['error' => $e->getMessage(), 'csrfHash' => csrf_hash()]);
        } catch (\Throwable $e) {
            return response()->setStatusCode(503)->setJSON(['error' => 'Layanan EOC belum dapat diakses. Jika pengiriman terputus, cari episode pasien sebelum mencoba kembali.', 'csrfHash' => csrf_hash()]);
        }
    }
    public function patients() { return $this->execute('patients'); }
    public function search() { return $this->execute('search'); }
    public function create() { return $this->execute('create'); }
}

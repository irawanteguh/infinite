<?php

namespace Modules\Ur\Controllers;

use App\Controllers\BaseController;
use Modules\Ur\Models\DataeklaimModel;
use Modules\Ur\Models\InternalReviewModel;

class Dataeklaim extends BaseController
{
    protected $md;

    public function __construct()
    {
        parent::__construct();
        $this->md = new DataeklaimModel();
    }

    public function index()
    {
        $periode = '';
        foreach ($this->md->periode() as $row) $periode .= '<option value="' . $row->periode . '">' . $row->periode . '</option>';
        return view('template/dashboard-light-aside', ['periode' => $periode, 'contents' => view('Modules\Ur\Views\v_dataeklaim', compact('periode'))]);
    }

    public function review()
    {
        return $this->renderReviewPage(false);
    }

    public function reviewcharts()
    {
        return $this->renderReviewPage(true);
    }

    private function renderReviewPage(bool $isReviewCharts)
    {
        $hospital = (string) $this->session->get('koders');
        if ($hospital === '') {
            return response()->setStatusCode(403)->setBody('Sesi organisasi belum tersedia.');
        }

        $year = request()->getGet('year');
        $month = request()->getGet('month');
        $service = request()->getGet('service');
        $category = request()->getGet('category');
        $after = request()->getGet('after');
        $currentYear = (int) date('Y');
        $categories = [
            'data' => 'Kelengkapan data', 'koding' => 'Review koding', 'klinis' => 'Review klinis',
            'topup' => 'Kandidat top-up', 'klaim' => 'Riwayat verifikasi klaim',
        ];
        $filters = [
            'year' => is_string($year) && ctype_digit($year) && (int) $year >= 2014 && (int) $year <= $currentYear ? (int) $year : $currentYear,
            'month' => is_string($month) && ctype_digit($month) && (int) $month >= 1 && (int) $month <= 12 ? (int) $month : 0,
            'service' => in_array($service, ['1', '2'], true) ? $service : '',
            'category' => is_string($category) && isset($categories[$category]) ? $category : '',
            'after' => is_string($after) && strlen($after) <= 100 ? $after : '',
        ];
        if ($isReviewCharts) {
            return view('template/dashboard-light-aside', [
                'reviewFilters' => $filters,
                'currentYear' => $currentYear,
                'isReviewCharts' => true,
                'contents' => view('Modules\Ur\Views\v_dataeklaimreviewcharts', compact('filters', 'categories')),
            ]);
        }

        $error = '';
        $data = ['rows' => [], 'history' => [], 'next' => ''];
        try {
            if (request()->isAJAX()) $data = (new InternalReviewModel())->queue(
                $hospital, (string) $this->session->get('kodeppk'), $filters
            );
        } catch (\DomainException $e) {
            response()->setStatusCode(503);
            $error = $e->getMessage();
        } catch (\Throwable $e) {
            log_message('error', 'Antrean review E-Klaim gagal dimuat ({type}, kode {code}).', [
                'type' => get_class($e), 'code' => $e->getCode(),
            ]);
            response()->setStatusCode(503);
            $error = 'Antrean belum dapat dimuat. Silakan coba kembali.';
        }

        if (request()->isAJAX()) return response()->setHeader('Cache-Control', 'private, no-store')->setBody(view('Modules\\Ur\\Views\\v_dataeklaimreview', $data + compact('filters', 'categories', 'error')));

        return view('template/dashboard-light-aside', [
            'reviewFilters' => $filters,
            'currentYear' => $currentYear,
            'contents' => view('Modules\Ur\Views\v_dataeklaimreview', $data + compact('filters', 'categories', 'error')),
        ]);
    }

    public function reviewtrend()
    {
        $hospital = (string) $this->session->get('koders');
        if ($hospital === '') {
            return response()->setStatusCode(403)->setJSON(['message' => 'Sesi organisasi belum tersedia.']);
        }

        $year = request()->getGet('year');
        $service = request()->getGet('service') ?? '';
        if (!is_string($year) || !preg_match('/^[0-9]{4}$/D', $year) || (int) $year < 2014
            || (int) $year > (int) date('Y') || !in_array($service, ['', '1', '2'], true)) {
            return response()->setStatusCode(422)->setJSON(['message' => 'Filter tren tidak valid.']);
        }

        try {
            $months = (new InternalReviewModel())->trend(
                $hospital, (string) $this->session->get('kodeppk'), (int) $year, $service
            );
            return response()->setJSON(['months' => $months, 'next' => '']);
        } catch (\Throwable $e) {
            log_message('error', 'Tren review E-Klaim gagal dimuat ({type}, kode {code}).', [
                'type' => get_class($e), 'code' => $e->getCode(),
            ]);
            return response()->setStatusCode(503)->setJSON(['message' => 'Tren belum dapat dimuat.']);
        }
    }

    public function dataraweklaim()
    {
        $draw = request()->getPost('draw');
        $draw = is_scalar($draw) && ctype_digit((string) $draw) ? (int) $draw : 0;
        try {
            $koders = $this->session->get('koders');
            if (!$koders) return response()->setStatusCode(403)->setJSON(['draw' => $draw, 'responseDesc' => 'Sesi organisasi belum tersedia. Silakan masuk kembali.']);
            [$year, $service, $month] = $this->tariffScope();
            $flags = [];
            foreach (['flag_inacbg', 'flag_idrg'] as $key) {
                $value = request()->getPost($key) ?? '';
                if (!is_string($value) || !in_array($value, ['', 'Sama', 'Lebih tinggi', 'Lebih rendah'], true)) {
                    throw new \InvalidArgumentException('Filter flag tidak valid.');
                }
                $flags[] = $value;
            }
            $start = request()->getPost('start') ?? '0';
            $length = request()->getPost('length') ?? '10';
            $search = request()->getPost('search');
            $term = is_array($search) ? ($search['value'] ?? '') : '';
            if (!is_scalar($start) || !ctype_digit((string) $start) || (int) $start > 10000000 || !is_scalar($length) || !ctype_digit((string) $length) || !in_array((int) $length, [10, 25, 50, 100], true)) throw new \InvalidArgumentException('Parameter halaman tidak valid.');
            if (!is_string($term) || mb_strlen($term) > 200) throw new \InvalidArgumentException('Pencarian maksimal 200 karakter.');
            $result = $this->md->page((string) $koders, (int) $year, (int) $start, (int) $length, trim($term), request()->getPost('refreshSummary') === '1', $service, (int) $month, $flags[0], $flags[1]);
            return response()->setJSON(['draw' => $draw, 'responseCode' => '00'] + $result);
        } catch (\InvalidArgumentException $e) {
            return response()->setStatusCode(422)->setJSON(['draw' => $draw, 'responseDesc' => $e->getMessage()]);
        } catch (\Throwable $e) {
            log_message('error', 'Data E-Klaim: {message}', ['message' => $e->getMessage()]);
            return response()->setStatusCode(503)->setJSON(['draw' => $draw, 'responseDesc' => 'Data belum dapat dimuat dari database. Silakan muat ulang.']);
        }
    }

    public function reviewstatus()
    {
        return $this->reviewWrite(function () {
            $id=request()->getPost('finding_id'); $status=request()->getPost('review_status');
            if (!is_string($id) || !is_string($status)) throw new \InvalidArgumentException('Status review tidak valid.');
            if (!(new \Modules\Ur\Models\ReviewFindingModel())->setStatus((string)$this->session->get('koders'),(string)$this->session->get('kodeppk'),$id,$status,(string)$this->session->get('userid'))) throw new \RuntimeException('Status belum tersimpan.');
            return ['review_status'=>$status];
        });
    }

    private function reviewWrite(callable $callback)
    {
        if (strtoupper(request()->getMethod())!=='POST') return $this->syncResponse(405,'Gunakan POST.')->setHeader('Allow','POST');
        if (!$this->session->get('loggedin') || !$this->session->get('koders')) return $this->syncResponse(403,'Sesi organisasi belum tersedia.');
        try {
            service('security')->verify(request());
            return $this->syncResponse(200,'Berhasil.')->setJSON(['responseCode'=>'00','result'=>$callback(),'csrfName'=>csrf_token(),'csrfHash'=>csrf_hash()]);
        } catch (\CodeIgniter\Security\Exceptions\SecurityException $e) {
            return $this->syncResponse(403,'Token keamanan berakhir. Muat ulang halaman.');
        } catch (\DomainException | \InvalidArgumentException $e) {
            return $this->syncResponse(422,$e->getMessage());
        } catch (\Throwable $e) {
            log_message('error','Penyimpanan review gagal ({type}).',['type'=>get_class($e)]);
            return $this->syncResponse(503,'Pemeriksaan belum selesai. Batch sebelumnya tetap tersimpan; silakan coba lagi.');
        }
    }

    public function synctariffs()
    {
        if (strtoupper(request()->getMethod()) !== 'POST') {
            return $this->syncResponse(405, 'Gunakan POST untuk Automated Flag.')->setHeader('Allow', 'POST');
        }
        $koders = (string) $this->session->get('koders');
        if (!$this->session->get('loggedin') || $koders === '') {
            return $this->syncResponse(403, 'Sesi organisasi belum tersedia. Silakan masuk kembali.');
        }
        try {
            service('security')->verify(request());
            $selection = request()->getPost('selection');
            if (!is_string($selection) || !in_array($selection, ['unsynced', 'synced', 'all'], true)) {
                throw new \InvalidArgumentException('Pilih baris belum diproses, sudah diproses, atau semua baris.');
            }
            if (request()->getPost('mode') === 'review') {
                $year=request()->getPost('year'); $after=request()->getPost('after') ?? '';
                if (!is_string($year) || !preg_match('/^[0-9]{4}$/D',$year) || (int)$year<2014 || (int)$year>(int)date('Y')
                    || !is_string($after) || strlen($after)>100) throw new \InvalidArgumentException('Batch temuan tidak valid.');
                $result=(new InternalReviewModel())->buildBatch($koders,(string)$this->session->get('kodeppk'),(int)$year,'',$after);
                return $this->syncResponse(200,'Pemeriksaan temuan tersimpan.')->setJSON(['responseCode'=>'00','review'=>$result,'csrfName'=>csrf_token(),'csrfHash'=>csrf_hash()]);
            }
            if (request()->getPost('mode') === 'plan') {
                $reviewPlan=(new InternalReviewModel())->automatedReviewPlan($koders);
                $plan = $this->md->tariffSyncPlan($koders, $selection);
                return $this->syncResponse(200, 'Cakupan siap.')->setJSON([
                    'responseCode' => '00', 'plan' => $plan, 'reviewPlan' => $reviewPlan, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash(),
                ]);
            }
            $day = request()->getPost('day');
            if (!is_string($day) || ($day !== 'undated' && !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $day))) throw new \InvalidArgumentException('Tanggal batch tidak valid.');
            $updated = $this->md->syncSelectedTariffs($koders, $selection, $day);
            return $this->syncResponse(200, 'Automated Flag selesai sesuai pilihan cakupan.', $updated);
        } catch (\CodeIgniter\Security\Exceptions\SecurityException $e) {
            return $this->syncResponse(403, 'Token keamanan berakhir. Muat ulang halaman lalu coba lagi.');
        } catch (\InvalidArgumentException $e) {
            return $this->syncResponse(422, $e->getMessage());
        } catch (\DomainException $e) {
            return $this->syncResponse(503, $e->getMessage());
        } catch (\Throwable $e) {
            log_message('error', 'Sinkronisasi perbandingan E-Klaim gagal ({type}, kode {code}).', [
                'type' => get_class($e), 'code' => $e->getCode(),
            ]);
            return $this->syncResponse(503, 'Automated Flag belum dapat diselesaikan. Muat ulang data untuk memeriksa hasil sebelum mencoba lagi.');
        }
    }

    private function tariffScope(): array
    {
        $year = request()->getPost('selectperiode');
        $service = request()->getPost('service') ?? '';
        $month = request()->getPost('month') ?? '';
        if (!is_string($year) || !preg_match('/^[0-9]{4}$/D', $year) || (int) $year < 2014 || (int) $year > (int) date('Y')) {
            throw new \InvalidArgumentException('Pilih periode tahun yang valid.');
        }
        if (!is_string($service) || !in_array($service, ['', '1', '2'], true)) {
            throw new \InvalidArgumentException('Jenis layanan tidak valid.');
        }
        if (!is_string($month) || ($month !== '' && !preg_match('/^(?:[1-9]|1[0-2])$/D', $month))) {
            throw new \InvalidArgumentException('Pilih bulan yang valid.');
        }
        return [(int) $year, $service, (int) $month];
    }

    private function syncResponse(int $status, string $message, int $updated = 0)
    {
        return response()->setStatusCode($status)->setHeader('Cache-Control', 'private, no-store')->setJSON([
            'responseCode' => $status === 200 ? '00' : '01', 'responseDesc' => $message, 'updated' => $updated,
            'csrfName' => csrf_token(), 'csrfHash' => csrf_hash(),
        ]);
    }
}

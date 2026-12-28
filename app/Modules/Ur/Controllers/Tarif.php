<?php

namespace Modules\Ur\Controllers;

use App\Controllers\BaseController;
use Modules\Ur\Models\TarifpositifModel;

class Tarif extends BaseController
{
    protected $md;
    private $tariffType;

    public function __construct()
    {
        parent::__construct();
        $this->tariffType = request()->getGet('type') ?? 'positif';
        if (in_array($this->tariffType, ['positif', 'negatif'], true)) {
            $this->md = $this->tariffType === 'positif' ? new TarifpositifModel() : new \Modules\Ur\Models\TarifnegatifModel();
        }
    }

    public function index()
    {
        return $this->renderPage('v_tarif');
    }

    public function detail()
    {
        return $this->renderPage('v_tarifdetail');
    }

    private function validYear($year): bool
    {
        return is_scalar($year) && preg_match('/^\d{4}$/', (string) $year)
            && (int) $year >= 2014 && (int) $year <= (int) date('Y');
    }

    private function renderPage(string $view)
    {
        if (!$this->md) return $this->errorResponse(422, 'Jenis selisih tarif tidak valid.');
        $year = request()->getGet('year');
        $selectedYear = $this->validYear($year) ? (int) $year : (int) date('Y');
        $month = request()->getGet('month');
        $selectedMonth = is_string($month) && preg_match('/^(?:[1-9]|1[0-2])$/', $month) ? (int) $month : 0;
        $service = request()->getGet('service');
        $selectedService = in_array($service, ['1', '2'], true) ? $service : '';
        $periode = '';
        foreach ($this->md->periode() as $row) {
            $year = (int) $row->periode;
            $selected = $year === $selectedYear ? ' selected' : '';
            $periode .= '<option value="' . $year . '"' . $selected . '>' . $year . '</option>';
        }
        return view('template/dashboard-light-aside', [
            'contents' => view('Modules\\Ur\\Views\\' . $view, [
                'periode' => $periode,
                'selectedMonth' => $selectedMonth,
                'selectedYear' => $selectedYear,
                'selectedService' => $selectedService,
                'tariffType' => $this->tariffType,
            ]),
        ]);
    }

    private function dataResponse($method)
    {
        if (!$this->md) return $this->errorResponse(422, 'Jenis selisih tarif tidak valid.');
        if (strtoupper(request()->getMethod()) !== 'POST') return $this->errorResponse(405, 'Gunakan metode POST.');
        $post = request()->getPost();
        $year = $post['selectperiode'] ?? '';
        if (!$this->validYear($year)) {
            return $this->errorResponse(422, 'Periode tahun tidak valid.');
        }
        $koders = $this->session->get('koders');
        if (!$koders) {
            return $this->errorResponse(403, 'Rumah sakit pada sesi belum dipilih.');
        }
        try {
            if ($method === 'cases') {
                $month = $post['month'] ?? '';
                $service = $post['service'] ?? '';
                $search = $post['search'] ?? '';
                $sort = $post['sort'] ?? 'gap';
                $offset = $post['offset'] ?? '0';
                $limit = $post['limit'] ?? '25';
                if (!is_scalar($month) || !preg_match('/^(?:|[1-9]|1[0-2])$/', (string) $month)
                    || !is_string($service) || !in_array($service, ['', '1', '2'], true)
                    || !is_string($search) || strlen($search) > 200
                    || !is_string($sort) || !in_array($sort, ['gap', 'date', 'tariff'], true)
                    || !is_scalar($offset) || !ctype_digit((string) $offset) || (float) $offset > 10000000
                    || !is_scalar($limit) || !in_array((string) $limit, ['10', '25', '50', '100'], true)) {
                    return $this->errorResponse(422, 'Filter atau halaman tidak valid.');
                }
                $result = $this->md->cases($koders, (int) $year, (int) $month, $service, trim($search), (int) $offset, (int) $limit, $sort);
            } else {
                $result = $this->md->$method($koders, (int) $year);
            }
            return response()->setJSON(['responseCode' => '00', 'responseHead' => 'success', 'responseDesc' => 'Data berhasil dimuat.', 'responseResult' => $result]);
        } catch (\Throwable $e) {
            log_message('error', 'UR tariff query failed.');
            return $this->errorResponse(500, 'Data gagal dimuat. Silakan coba kembali.');
        }
    }

    private function errorResponse($status, $message)
    {
        return response()->setStatusCode($status)->setJSON(['responseCode' => '01', 'responseDesc' => $message, 'responseResult' => []]);
    }

    public function summary() { return $this->dataResponse('summary'); }
    public function cases() { return $this->dataResponse('cases'); }
    public function rawdata() { return $this->dataResponse('rawdata'); }
}

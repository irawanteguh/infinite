<?php

namespace Modules\Pe\Controllers;

use Modules\Pe\Models\SkmModel;

class Skm extends Prem
{
    protected $modelClass = SkmModel::class;
    protected $formTokenKey = 'premgeneral_form_tokens';
    protected $surveyPath = 'pe/skm';
    protected $surveyType = 'SKM';

    public function index()
    {
        $tenant = ['group_id' => '', 'org_id' => ''];
        $instruments = [];
        $error = '';
        try {
            $tenant = $this->publicScope();
            $model = new SkmModel();
            $instruments = $model->availableInstruments($tenant['group_id'], $tenant['org_id']);
            $id = request()->getGet('instrument_id');
            if ($id !== null) {
                if (!is_string($id) || !preg_match('/^[a-f0-9-]{36}$/i', $id)) throw new \InvalidArgumentException('Tautan kuesioner tidak valid.');
                $instrument = $model->resolveInstrument($id, $tenant['group_id'], $tenant['org_id']);
                if (!$instrument || !in_array($id, array_column($instruments, 'instrument_id'), true)) {
                    throw new \InvalidArgumentException('Kuesioner tidak tersedia pada rumah sakit ini.');
                }
                if (!$model->responsesReady()) throw new \RuntimeException('PE response tables are not ready.');
                return $this->formPage($instrument, $model->questions($id));
            }
        } catch (\InvalidArgumentException $e) {
            $error = $e->getMessage();
            response()->setStatusCode(422);
        } catch (\Throwable $e) {
            log_message('error', 'SKM: {message}', ['message' => $e->getMessage()]);
            $error = 'Kuesioner belum dapat dimuat. Silakan hubungi petugas.';
            response()->setStatusCode(503);
        }
        return view('template/dashboard-light-blank', [
            'contents' => view('Modules\Pe\Views\v_skm', compact('tenant', 'instruments', 'error')),
        ]);
    }

    protected function formPage(array $instrument, array $questions, ?string $phase = null)
    {
        $token = request()->getGet('form');
        $tokens = $this->formTokens();
        if (is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token) && isset($tokens[$token])
            && ($tokens[$token]['instrument_id'] ?? '') === $instrument['instrument_id']
            && ($tokens[$token]['group_id'] ?? '') === $instrument['group_id']
            && ($tokens[$token]['org_id'] ?? '') === $instrument['org_id']) {
            $source = (new SkmModel())->submitted($instrument['instrument_id'], hash('sha256', $token));
            if ($source) {
                if (request()->getGet('edit') === '1') return $this->visitPage($instrument, $token, $tokens[$token]);
                $tenant = ['group_id' => $instrument['group_id'], 'org_id' => $instrument['org_id']];
                return view('template/dashboard-light-blank', [
                    'contents' => $this->continuationHtml($source['response_id'], $token, $tenant),
                ]);
            }
        }
        return parent::formPage($instrument, $questions, $phase);
    }

    public function visit()
    {
        $result = parent::visit();
        if (!($result instanceof \CodeIgniter\HTTP\ResponseInterface) || $result->getStatusCode() !== 303) return $result;
        $token = request()->getPost('submission_token');
        $context = ($this->formTokens())[$token] ?? null;
        if (!$context) return $result;
        $source = (new SkmModel())->submitted($context['instrument_id'], hash('sha256', $token));
        if (!$source) return $result;
        $updates = array_intersect_key($context, array_flip(array_merge(
            ['medical_record_number'], \Modules\Pe\Config\InpatientRespondent::FIELDS
        )));
        db_connect()->table('dt01_pe_skm_response_hd')->where('response_id', $source['response_id'])
            ->where('active', '1')
            ->where('group_id', $context['group_id'])->where('org_id', $context['org_id'])
            ->update($updates + ['respondent_phone' => $context['respondent_phone'], 'ward_floor' => $context['ward_floor']]);
        db_connect()->table('dt01_pe_prem_response_hd')->where('skm_response_id', $source['response_id'])
            ->where('active', '1')
            ->where('group_id', $context['group_id'])->where('org_id', $context['org_id'])->update($updates);
        return $result;
    }

    protected function combinedProgress(array $instrument, array $questions): array
    {
        $service = \Modules\Pe\Config\GeneralQuestionnaires::instrumentService($instrument);
        $linked = $service === null ? null : (new SkmModel())->linkedPrem($service, $instrument['group_id'], $instrument['org_id']);
        $premQuestions = $linked ? (new \Modules\Pe\Models\PremModel())->questions($linked['instrument_id']) : [];
        $domains = [];
        foreach ($premQuestions as $question) {
            $domains[$question['domain_id']] = $question['domain'];
        }
        return ['completed' => 0, 'total' => count($questions) + count($premQuestions), 'upcomingDomains' => array_values($domains)];
    }

    public function submitprem()
    {
        // The second stage stays on the SKM page, but uses PREM validation and transaction tables.
        return (new Prem())->submit();
    }

    protected function success($id)
    {
        $payload = ['success' => true, 'responseId' => $id, 'csrfHash' => csrf_hash()];
        try {
            $token = request()->getPost('submission_token');
            if (!is_string($token)) throw new \InvalidArgumentException('Tautan pengisian tidak tersedia.');
            $payload['nextHtml'] = $this->continuationHtml($id, $token, $this->publicScope());
        } catch (\Throwable $e) {
            // The SKM response is committed; preserve success even if the next stage cannot be loaded.
            log_message('error', 'SKM inline PREM: {message}', ['message' => $e->getMessage()]);
            $payload['continuationMessage'] = 'Jawaban SKM sudah tersimpan. Tahap PREM belum dapat dimuat. Muat ulang halaman ini atau hubungi petugas.';
        }
        return response()->setJSON($payload);
    }

    protected function continuationHtml(string $id, string $sourceToken, array $tenant): string
    {
        $source = (new SkmModel())->responseHeader($id, $tenant['group_id'], $tenant['org_id']);
        $sourceTokens = $this->formTokens();
        if (!$source || !isset($sourceTokens[$sourceToken])
            || ($sourceTokens[$sourceToken]['instrument_id'] ?? '') !== $source['instrument_id']
            || ($sourceTokens[$sourceToken]['group_id'] ?? '') !== $tenant['group_id']
            || ($sourceTokens[$sourceToken]['org_id'] ?? '') !== $tenant['org_id']) {
            throw new \InvalidArgumentException('Tautan lanjutan tidak sesuai dengan respons SKM.');
        }
        $completed = db_connect()->table('dt01_pe_prem_response_hd')->where('skm_response_id', $id)
            ->where('active', '1')
            ->where('group_id', $tenant['group_id'])->where('org_id', $tenant['org_id'])->countAllResults() > 0;
        if ($completed) return view('Modules\Pe\Views\v_skm_complete', ['tenant' => $tenant, 'premCompleted' => true]);

        $instrument = (new SkmModel())->linkedPrem($source['service_type'], $tenant['group_id'], $tenant['org_id']);
        if (!$instrument) return view('Modules\Pe\Views\v_skm_complete', ['tenant' => $tenant, 'premCompleted' => false]);

        $prem = new \Modules\Pe\Models\PremModel();
        $questions = $prem->questions($instrument['instrument_id']);
        if ((string) $instrument['active'] !== '1' || !$prem->responsesReady() || !$questions) {
            throw new \InvalidArgumentException('Instrumen PREM lanjutan belum tersedia.');
        }
        $premTokens = [];
        $nextToken = $sourceTokens[$sourceToken]['prem_continuation_token'] ?? null;
        if (is_string($nextToken) && preg_match('/^[a-f0-9]{64}$/', $nextToken)) {
            $saved = cache()->get('prem_form_tokens_' . $nextToken);
            if (is_array($saved) && ($saved['instrument_id'] ?? '') === $instrument['instrument_id']) {
                $premTokens[$nextToken] = $saved;
            }
        }
        if (!is_string($nextToken) || !isset($premTokens[$nextToken])) {
            $nextToken = bin2hex(random_bytes(32));
            $context = $tenant + [
                'instrument_id' => $instrument['instrument_id'], 'service_type' => $source['service_type'],
                'medical_record_number' => $source['medical_record_number'], 'skm_response_id' => $id,
            ];
            foreach (\Modules\Pe\Config\InpatientRespondent::FIELDS as $field) {
                if (isset($source[$field])) $context[$field] = $source[$field];
            }
            $premTokens[$nextToken] = $context;
            $this->saveFormTokens($premTokens, 'prem_form_tokens');
            $sourceTokens[$sourceToken]['prem_continuation_token'] = $nextToken;
            $this->saveFormTokens($sourceTokens);
        }
        // Refresh the continuation context after editing the shared respondent data.
        foreach (array_merge(['medical_record_number'], \Modules\Pe\Config\InpatientRespondent::FIELDS) as $field) {
            if (array_key_exists($field, $source)) $premTokens[$nextToken][$field] = $source[$field];
        }
        $this->saveFormTokens($premTokens, 'prem_form_tokens');
        $skmAnswers = (new SkmModel())->responseDetails($id, $tenant['group_id'], $tenant['org_id']);
        $completedDomains = [];
        foreach ($skmAnswers as $answer) {
            $completedDomains[$answer['domain_id']] = $answer['domain_name'];
        }
        return view('Modules\Pe\Views\v_prem', [
            'surveyType' => 'PREM', 'surveyPath' => 'pe/skm', 'phase' => null,
            'instrument' => $instrument, 'questions' => $questions, 'error' => '', 'tenant' => $tenant,
            'submissionToken' => $nextToken, 'revision' => \Modules\Pe\Models\PremModel::revision($questions),
            'visit' => $premTokens[$nextToken],
            'combinedProgress' => ['completed' => count($skmAnswers), 'total' => count($skmAnswers) + count($questions), 'completedDomains' => array_values($completedDomains)],
            'skmReview' => ['answers' => $skmAnswers, 'suggestions' => $source['suggestions'] ?? ''],
            'respondentEditUrl' => site_url('pe/skm') . '?' . http_build_query($tenant + [
                'instrument_id' => $source['instrument_id'], 'form' => $sourceToken, 'edit' => '1',
            ]),
            'submissionUrl' => site_url('pe/skm/submitprem') . '?' . http_build_query($tenant),
        ]);
    }
}

<?php

namespace Modules\Pe\Models;

use Modules\Pe\Config\GeneralQuestionnaires;

class SkmModel extends PremModel
{
    protected $responseHeader = 'dt01_pe_skm_response_hd';
    protected $responseDetail = 'dt01_pe_skm_response_dt';
    protected $skmTransactions = true;
    protected $instrumentType = 'SKM';

    public function responsesReady(): bool
    {
        return parent::responsesReady() && $this->db->fieldExists('respondent_phone', $this->responseHeader);
    }

    public function validateRespondentPhone($phone): ?string
    {
        if ($phone === null || (is_string($phone) && trim($phone) === '')) {
            return null;
        }
        if (!is_string($phone) || strlen($phone) > 30 || !preg_match('/\A\+?[0-9][0-9 ()-]*\z/', trim($phone))) {
            throw new \InvalidArgumentException('Jika diisi, No. HP maksimal 30 karakter dan dapat menggunakan angka, awalan +, spasi, tanda kurung, atau tanda hubung.');
        }
        return trim($phone);
    }

    protected function responseMetadata(array $context): array
    {
        return parent::responseMetadata($context) + [
            'respondent_phone' => $this->validateRespondentPhone($context['respondent_phone'] ?? null),
        ];
    }

    public function availableInstruments(string $group, string $org): array
    {
        $result = [];
        foreach (GeneralQuestionnaires::SERVICES as $service => $definition) {
            $instrument = $this->db->table('dt01_pe_instrument_ms')->where('group_id', $group)->where('org_id', $org)
                ->where('type', 'SKM')->where('code', $definition['code'])->where('active', '1')->get()->getRowArray();
            if (!$instrument) continue;
            $count = count($this->questions($instrument['instrument_id']));
            if (!$count) continue;
            $result[$service] = $instrument + $definition + ['service' => $service, 'question_count' => $count];
        }
        return $result;
    }

    public function resolveInstrument($id = null, $group = null, $org = null): ?array
    {
        if (!$group || !$org || !$id) return null;
        $instrument = parent::resolveInstrument($id, $group, $org);
        return $instrument && GeneralQuestionnaires::service($instrument['code']) !== null ? $instrument : null;
    }
}

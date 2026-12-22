<?php

namespace Modules\Pe\Models;

use Modules\Pe\Config\GeneralQuestionnaires;
use Modules\Pe\Config\InpatientRespondent;

class SkmModel extends PremModel
{
    protected $responseHeader = 'dt01_pe_skm_response_hd';
    protected $responseDetail = 'dt01_pe_skm_response_dt';
    protected $skmTransactions = true;
    protected $instrumentType = 'SKM';

    public function linkedPrem(string $service, string $group, string $org): ?array
    {
        $field = GeneralQuestionnaires::PREM_LINKS[$service] ?? null;
        if ($field === null) {
            throw new \InvalidArgumentException('Jenis pelayanan SKM tidak valid.');
        }
        $query = $this->db->table('dt01_pe_instrument_ms')->where('group_id', $group)->where('org_id', $org)
            ->where('type', 'PREM');
        if (!$this->db->fieldExists($field, 'dt01_pe_instrument_ms')) {
            return $query->where('code', 'PREM_RS')->where('active', '1')->get()->getRowArray();
        }
        return $query->where($field, '1')->get()->getRowArray();
    }

    public function responsesReady(): bool
    {
        return parent::responsesReady() && $this->db->fieldExists('respondent_phone', $this->responseHeader)
            && $this->db->fieldExists('ward_floor', $this->responseHeader);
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
            'ward_floor' => InpatientRespondent::validateFloor($context['ward_floor'] ?? null, $context['service_type'] ?? ''),
        ];
    }

    public function availableInstruments(string $group, string $org): array
    {
        $result = [];
        $query = $this->db->table('dt01_pe_instrument_ms')->where('group_id', $group)->where('org_id', $org)
            ->where('type', 'SKM')->where('active', '1');
        if ($this->db->fieldExists('skm_published', 'dt01_pe_instrument_ms')) {
            $query->where('skm_published', '1');
        }
        foreach ($query->orderBy('name')->get()->getResultArray() as $instrument) {
            $service = GeneralQuestionnaires::instrumentService($instrument);
            if ($service === null) continue;

            $count = count($this->questions($instrument['instrument_id']));
            if (!$count) continue;
            $result[] = $instrument + ($service !== null ? GeneralQuestionnaires::SERVICES[$service] : ['icon' => 'bi-clipboard-check', 'description' => 'Survei Kepuasan Masyarakat']) + ['service' => $service, 'question_count' => $count];
        }
        return $result;
    }

    public function resolveInstrument($id = null, $group = null, $org = null): ?array
    {
        if (!$group || !$org || !$id) return null;
        $query = $this->db->table('dt01_pe_instrument_ms')
            ->where('instrument_id', $id)->where('group_id', $group)->where('org_id', $org)
            ->where('type', 'SKM')->where('active', '1');
        if ($this->db->fieldExists('skm_published', 'dt01_pe_instrument_ms')) {
            $query->where('skm_published', '1');
        }
        return $query->get()->getRowArray();
    }
}

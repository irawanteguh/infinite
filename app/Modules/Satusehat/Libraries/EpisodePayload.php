<?php
namespace Modules\Satusehat\Libraries;

class EpisodePayload
{
    public static function build(array $input, array $patient, array $env): array
    {
        $type = $input['type'] ?? '';
        if (!in_array($type, ['ANC', 'Neonate'], true)) throw new \InvalidArgumentException('Pilih jenis ANC atau Neonate.');
        $number = trim((string)($input['number'] ?? ''));
        if ($number === '' || strlen($number) > 100) throw new \InvalidArgumentException('Isi nomor EOC maksimal 100 karakter.');
        $start = $input['start'] ?? '';
        if (!is_string($start) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{3})?(?:Z|[+-]\d{2}:\d{2})$/D', $start)) throw new \InvalidArgumentException('Isi waktu mulai dengan zona waktu.');
        $date = new \DateTimeImmutable($start);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($errors && ($errors['warning_count'] || $errors['error_count'])) throw new \InvalidArgumentException('Tanggal mulai tidak valid.');
        $time = $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:sP');
        return [
            'resourceType' => 'EpisodeOfCare',
            'identifier' => [['system' => 'http://sys-ids.kemkes.go.id/episode-of-care/' . $env['org_ihs'], 'value' => $number]],
            'status' => 'active', 'statusHistory' => [['status' => 'active', 'period' => ['start' => $time]]],
            'type' => [['coding' => [['system' => 'http://terminology.kemkes.go.id/CodeSystem/episodeofcare-type', 'code' => $type, 'display' => $type]]]],
            'patient' => ['reference' => 'Patient/' . $patient['ihs_number'], 'display' => $patient['name']],
            'managingOrganization' => ['reference' => 'Organization/' . $env['org_ihs']],
            'period' => ['start' => $time],
        ];
    }
}

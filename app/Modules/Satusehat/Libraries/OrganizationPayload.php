<?php
namespace Modules\Satusehat\Libraries;

class OrganizationPayload
{
    public static function build(array $input, array $env, array $records, array $original = []): array
    {
        $get = static function ($key, $max = 200) use ($input) {
            $value = $input[$key] ?? '';
            if (!is_string($value) || strlen(trim($value)) > $max) throw new \InvalidArgumentException('Isian ' . $key . ' tidak valid.');
            return trim($value);
        };
        $name = $get('name'); $code = $get('code', 100); $type = $get('type', 64); $parent = $get('part_of', 64);
        if ($name === '' || $code === '') throw new \InvalidArgumentException('Isi kode dan nama Organization.');
        $types = ['dept' => 'Hospital Department', 'team' => 'Organizational team', 'other' => 'Other'];
        $originalCodes = [];
        foreach ($original['type'] ?? [] as $item) foreach ($item['coding'] ?? [] as $coding) $originalCodes[] = $coding['code'] ?? '';
        if (!isset($types[$type]) && !in_array($type, $originalCodes, true)) throw new \InvalidArgumentException('Pilih jenis Organization.');
        $map = array_column($records, null, 'id');
        if ($parent !== $env['org_ihs'] && !isset($map[$parent])) throw new \InvalidArgumentException('Pilih induk dari master environment aktif.');
        $id = $original['id'] ?? '';
        if ($id === $env['org_ihs']) throw new \InvalidArgumentException('Organisasi utama tidak dapat diubah dari daftar suborganisasi.');
        $seen = []; $cursor = $parent;
        while ($cursor !== '' && $cursor !== $env['org_ihs']) {
            if ($cursor === $id || isset($seen[$cursor])) throw new \InvalidArgumentException('Induk organisasi menyebabkan hierarki melingkar.');
            $seen[$cursor] = true;
            $cursor = basename($map[$cursor]['partOf']['reference'] ?? '');
        }
        $system = 'http://sys-ids.kemkes.go.id/organization/' . $env['org_ihs'];
        foreach ($records as $record) {
            if (($record['id'] ?? '') === $id) continue;
            foreach ($record['identifier'] ?? [] as $identifier) {
                if (($identifier['system'] ?? '') === $system && ($identifier['value'] ?? '') === $code) throw new \DomainException('Kode Organization sudah digunakan.');
            }
        }
        $body = $original ?: ['resourceType' => 'Organization'];
        unset($body['meta'], $body['text']);
        $body['name'] = $name;
        if (!is_bool($input['active'] ?? null)) throw new \InvalidArgumentException('Status Organization tidak valid.');
        $body['active'] = $input['active'];
        $identifiers = array_values(array_filter($body['identifier'] ?? [], static fn($item) => ($item['system'] ?? '') !== $system));
        $identifiers[] = ['use' => 'official', 'system' => $system, 'value' => $code];
        $body['identifier'] = $identifiers;
        if (!in_array($type, $originalCodes, true)) $body['type'] = [['coding' => [['system' => 'http://terminology.hl7.org/CodeSystem/organization-type', 'code' => $type, 'display' => $types[$type]]]]];
        $body['partOf'] = ['reference' => 'Organization/' . $parent];
        $telecom = array_values(array_filter($body['telecom'] ?? [], static fn($item) => !in_array($item['system'] ?? '', ['phone', 'email', 'url'], true) || ($item['use'] ?? '') !== 'work'));
        foreach (['phone', 'email', 'url'] as $key) {
            $value = $get($key);
            if ($key === 'email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) throw new \InvalidArgumentException('Email tidak valid.');
            if ($value !== '') $telecom[] = ['system' => $key, 'value' => $value, 'use' => 'work'];
        }
        if ($telecom) $body['telecom'] = $telecom; else unset($body['telecom']);
        $addresses = $body['address'] ?? [];
        $addressIndex = 0;
        foreach ($addresses as $index => $address) if (($address['use'] ?? '') === 'work') { $addressIndex = $index; break; }
        $address = $addresses[$addressIndex] ?? [];
        $line = $get('address', 500); $city = $get('city'); $postal = $get('postal_code', 10);
        $admin = [];
        foreach (['province' => 2, 'city_code' => 4, 'district' => 6, 'village' => null] as $key => $length) {
            $value = $get($key, 10);
            if ($value !== '') {
                if (!preg_match($length ? '/^[0-9]{' . $length . '}$/D' : '/^[0-9]{8,10}$/D', $value)) throw new \InvalidArgumentException('Kode wilayah ' . $key . ' tidak valid.');
                $admin[] = ['url' => $key === 'city_code' ? 'city' : $key, 'valueCode' => $value];
            }
        }
        if ($line !== '' || $city !== '' || $postal !== '' || $admin || $address) {
            $address = array_merge($address, ['use' => 'work', 'type' => 'both', 'line' => $line === '' ? [] : [$line], 'city' => $city, 'postalCode' => $postal, 'country' => 'ID']);
            $extensions = array_values(array_filter($address['extension'] ?? [], static fn($item) => ($item['url'] ?? '') !== 'https://fhir.kemkes.go.id/r4/StructureDefinition/administrativeCode'));
            if ($admin) $extensions[] = ['url' => 'https://fhir.kemkes.go.id/r4/StructureDefinition/administrativeCode', 'extension' => $admin];
            if ($extensions) $address['extension'] = $extensions; else unset($address['extension']);
            $addresses[$addressIndex] = $address; $body['address'] = $addresses;
        }
        return $body;
    }
}

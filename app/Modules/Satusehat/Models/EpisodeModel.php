<?php
namespace Modules\Satusehat\Models;

use CodeIgniter\Model;
use Modules\Satusehat\Database\CreateEpisodeMaster;

class EpisodeModel extends Model
{
    public function store(string $group, string $org, array $env, array $episode): void
    {
        if (($episode['resourceType'] ?? '') !== 'EpisodeOfCare' || empty($episode['id']) ||
            ($episode['managingOrganization']['reference'] ?? '') !== 'Organization/' . $env['org_ihs']) {
            throw new \InvalidArgumentException('Resource EOC tidak sesuai organisasi environment.');
        }
        $scope = ['group_id' => $group, 'org_id' => $org, 'target_hash' => $env['hash'], 'satusehat_id' => $episode['id']];
        $data = ['environment_id' => $env['id'], 'patient_ihs' => basename($episode['patient']['reference'] ?? ''),
            'status' => $episode['status'] ?? '', 'resource_json' => json_encode($episode, JSON_THROW_ON_ERROR), 'updated_at' => date('Y-m-d H:i:s')];
        $builder = $this->db->table(CreateEpisodeMaster::TABLE);
        if ($builder->where($scope)->countAllResults()) {
            $ok = $builder->where($scope)->update($data);
        } else {
            $ok = $builder->insert($scope + $data + ['created_at' => $data['updated_at']]);
        }
        if (!$ok) throw new \RuntimeException('EOC belum tersimpan lokal.');
    }

    public function resources(string $group, string $org, array $env): array
    {
        $rows = $this->db->table(CreateEpisodeMaster::TABLE)->select('resource_json')
            ->where(['group_id' => $group, 'org_id' => $org, 'target_hash' => $env['hash']])
            ->orderBy('updated_at', 'DESC')->get()->getResultArray();
        return array_map(static fn($row) => json_decode($row['resource_json'], true, 512, JSON_THROW_ON_ERROR), $rows);
    }
}

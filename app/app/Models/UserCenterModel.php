<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * Relación muchos-a-muchos entre usuarios (ej. médicos) y centros médicos.
 */
class UserCenterModel extends Model
{
    protected $table         = 'user_centers';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = ['user_id', 'center_id', 'created_at'];

    /**
     * Devuelve los IDs de centros asignados a un usuario.
     *
     * @return list<int>
     */
    public function getCenterIdsForUser(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $rows = $this->select('center_id')
            ->where('user_id', $userId)
            ->orderBy('center_id', 'ASC')
            ->findAll();

        $ids = [];
        foreach ($rows as $row) {
            $cid = (int) ($row['center_id'] ?? 0);
            if ($cid > 0) {
                $ids[] = $cid;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Mapa user_id => list<int> de center_ids para múltiples usuarios.
     *
     * @param list<int> $userIds
     * @return array<int, list<int>>
     */
    public function mapCenterIdsByUsers(array $userIds): array
    {
        $clean = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn (int $id): bool => $id > 0)));
        if ($clean === []) {
            return [];
        }

        $rows = $this->select('user_id, center_id')
            ->whereIn('user_id', $clean)
            ->orderBy('center_id', 'ASC')
            ->findAll();

        $map = [];
        foreach ($rows as $row) {
            $uid = (int) ($row['user_id'] ?? 0);
            $cid = (int) ($row['center_id'] ?? 0);
            if ($uid > 0 && $cid > 0) {
                $map[$uid][] = $cid;
            }
        }

        return $map;
    }

    /**
     * Sincroniza la lista de centros de un usuario (borra anteriores e inserta los nuevos).
     *
     * @param list<int> $centerIds
     */
    public function syncUserCenters(int $userId, array $centerIds): void
    {
        if ($userId <= 0) {
            return;
        }

        $clean = array_values(array_unique(array_filter(array_map('intval', $centerIds), static fn (int $id): bool => $id > 0)));
        $this->where('user_id', $userId)->delete();

        $now = date('Y-m-d H:i:s');
        foreach ($clean as $cid) {
            $this->insert([
                'user_id'    => $userId,
                'center_id'  => $cid,
                'created_at' => $now,
            ]);
        }
    }
}

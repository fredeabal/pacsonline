<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUserCentersTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INTEGER',
                'auto_increment' => true,
            ],
            'user_id' => [
                'type' => 'INTEGER',
            ],
            'center_id' => [
                'type' => 'INTEGER',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['user_id', 'center_id']);
        $this->forge->addKey('user_id');
        $this->forge->addKey('center_id');
        $this->forge->createTable('user_centers', true);

        // Migrar asignaciones existentes de users.center_id a user_centers
        $rows = $this->db->table('users')
            ->select('id, center_id')
            ->where('center_id IS NOT NULL', null, false)
            ->where('center_id >', 0)
            ->get()
            ->getResultArray();

        $now = date('Y-m-d H:i:s');
        foreach ($rows as $r) {
            $uid = (int) ($r['id'] ?? 0);
            $cid = (int) ($r['center_id'] ?? 0);
            if ($uid <= 0 || $cid <= 0) {
                continue;
            }
            $exists = $this->db->table('user_centers')
                ->where('user_id', $uid)
                ->where('center_id', $cid)
                ->countAllResults();
            if ($exists === 0) {
                $this->db->table('user_centers')->insert([
                    'user_id'    => $uid,
                    'center_id'  => $cid,
                    'created_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('user_centers', true);
    }
}

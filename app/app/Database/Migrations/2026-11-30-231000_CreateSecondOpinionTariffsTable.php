<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSecondOpinionTariffsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INTEGER',
                'auto_increment' => true,
            ],
            'modality' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
            ],
            'with_contrast' => [
                'type'    => 'INTEGER',
                'default' => 0,
            ],
            'label' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'price_cents' => [
                'type'    => 'INTEGER',
                'default' => 0,
            ],
            'currency' => [
                'type'       => 'VARCHAR',
                'constraint' => 8,
                'default'    => 'EUR',
            ],
            'estimated_hours' => [
                'type'    => 'INTEGER',
                'default' => 48,
            ],
            'active' => [
                'type'    => 'INTEGER',
                'default' => 1,
            ],
            'sort_order' => [
                'type'    => 'INTEGER',
                'default' => 0,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['modality', 'with_contrast']);
        $this->forge->addKey('active');
        $this->forge->createTable('second_opinion_tariffs', true);

        // Semilla inicial de tarifas base en EUR (editables desde el panel)
        $existing = $this->db->table('second_opinion_tariffs')->countAllResults();
        if ($existing === 0) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('second_opinion_tariffs')->insertBatch([
                [
                    'modality'        => 'RX',
                    'with_contrast'   => 0,
                    'label'           => 'Radiografía (RX)',
                    'description'     => 'Lectura especializada e informe médico firmado de 1 estudio de radiografía.',
                    'price_cents'     => 3500,
                    'currency'        => 'EUR',
                    'estimated_hours' => 24,
                    'active'          => 1,
                    'sort_order'      => 10,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ],
                [
                    'modality'        => 'TC',
                    'with_contrast'   => 0,
                    'label'           => 'Tomografía Computarizada (TC) sin contraste',
                    'description'     => 'Informe radiológico especializado para 1 estudio de TC / TAC sin contraste intravenoso.',
                    'price_cents'     => 7500,
                    'currency'        => 'EUR',
                    'estimated_hours' => 48,
                    'active'          => 1,
                    'sort_order'      => 20,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ],
                [
                    'modality'        => 'TC',
                    'with_contrast'   => 1,
                    'label'           => 'Tomografía Computarizada (TC) con contraste',
                    'description'     => 'Informe radiológico especializado para 1 estudio de TC / TAC con contraste intravenoso.',
                    'price_cents'     => 9500,
                    'currency'        => 'EUR',
                    'estimated_hours' => 48,
                    'active'          => 1,
                    'sort_order'      => 30,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ],
                [
                    'modality'        => 'RM',
                    'with_contrast'   => 0,
                    'label'           => 'Resonancia Magnética (RM) sin contraste',
                    'description'     => 'Informe radiológico especializado para 1 estudio de Resonancia Magnética sin contraste.',
                    'price_cents'     => 9000,
                    'currency'        => 'EUR',
                    'estimated_hours' => 48,
                    'active'          => 1,
                    'sort_order'      => 40,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ],
                [
                    'modality'        => 'RM',
                    'with_contrast'   => 1,
                    'label'           => 'Resonancia Magnética (RM) con contraste',
                    'description'     => 'Informe radiológico especializado para 1 estudio de Resonancia Magnética con gadolinio/contraste.',
                    'price_cents'     => 11500,
                    'currency'        => 'EUR',
                    'estimated_hours' => 48,
                    'active'          => 1,
                    'sort_order'      => 50,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('second_opinion_tariffs', true);
    }
}

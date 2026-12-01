<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAllStandardSecondOpinionTariffs extends Migration
{
    public function up(): void
    {
        $now  = date('Y-m-d H:i:s');
        $rows = [
            [
                'modality'        => 'MG',
                'with_contrast'   => 0,
                'label'           => 'Mamografía (MG)',
                'description'     => 'Lectura especializada de estudio mamográfico digital o tomosíntesis (1 estudio).',
                'price_cents'     => 6000,
                'currency'        => 'EUR',
                'estimated_hours' => 48,
                'active'          => 0,
                'sort_order'      => 70,
            ],
            [
                'modality'        => 'US',
                'with_contrast'   => 0,
                'label'           => 'Ecografía (US)',
                'description'     => 'Revisión e informe médico radiológico de imágenes de ecografía diagnóstica (1 estudio).',
                'price_cents'     => 5500,
                'currency'        => 'EUR',
                'estimated_hours' => 48,
                'active'          => 0,
                'sort_order'      => 80,
            ],
            [
                'modality'        => 'NM',
                'with_contrast'   => 0,
                'label'           => 'Medicina Nuclear / Gammagrafía (NM)',
                'description'     => 'Valoración e informe de estudio de gammagrafía o SPECT de medicina nuclear (1 estudio).',
                'price_cents'     => 12000,
                'currency'        => 'EUR',
                'estimated_hours' => 72,
                'active'          => 0,
                'sort_order'      => 90,
            ],
            [
                'modality'        => 'DEXA',
                'with_contrast'   => 0,
                'label'           => 'Densitometría Ósea (DEXA)',
                'description'     => 'Interpretación e informe médico de estudio de densitometría ósea (1 estudio).',
                'price_cents'     => 4500,
                'currency'        => 'EUR',
                'estimated_hours' => 48,
                'active'          => 0,
                'sort_order'      => 100,
            ],
        ];

        $table = $this->db->table('second_opinion_tariffs');
        foreach ($rows as $row) {
            $exists = $table->where('modality', $row['modality'])
                ->where('with_contrast', $row['with_contrast'])
                ->countAllResults();

            if ($exists === 0) {
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
                $this->db->table('second_opinion_tariffs')->insert($row);
            }
        }
    }

    public function down(): void
    {
        $this->db->table('second_opinion_tariffs')
            ->whereIn('modality', ['MG', 'US', 'NM', 'DEXA'])
            ->delete();
    }
}

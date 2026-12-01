<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPetCtToSecondOpinionTariffs extends Migration
{
    public function up(): void
    {
        $exists = $this->db->table('second_opinion_tariffs')
            ->where('modality', 'PET-CT')
            ->where('with_contrast', 0)
            ->countAllResults();

        if ($exists === 0) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('second_opinion_tariffs')->insert([
                'modality'        => 'PET-CT',
                'with_contrast'   => 0,
                'label'           => 'Medicina Nuclear (PET-CT)',
                'description'     => 'Informe especializado de Medicina Nuclear para 1 estudio PET-CT.',
                'price_cents'     => 15000,
                'currency'        => 'EUR',
                'estimated_hours' => 48,
                'active'          => 1,
                'sort_order'      => 60,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }
    }

    public function down(): void
    {
        $this->db->table('second_opinion_tariffs')
            ->where('modality', 'PET-CT')
            ->delete();
    }
}

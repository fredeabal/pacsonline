<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRxContrastSecondOpinionTariff extends Migration
{
    public function up(): void
    {
        $exists = $this->db->table('second_opinion_tariffs')
            ->where('modality', 'RX')
            ->where('with_contrast', 1)
            ->countAllResults();

        if ($exists === 0) {
            $now = date('Y-m-d H:i:s');
            $this->db->table('second_opinion_tariffs')->insert([
                'modality'        => 'RX',
                'with_contrast'   => 1,
                'label'           => 'Radiografía (RX) con contraste',
                'description'     => 'Informe médico de estudio radiográfico contrastado o fluoroscopia (tránsito, urografía, enema, etc.) — 1 estudio.',
                'price_cents'     => 5000,
                'currency'        => 'EUR',
                'estimated_hours' => 48,
                'active'          => 0,
                'sort_order'      => 15,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }
    }

    public function down(): void
    {
        $this->db->table('second_opinion_tariffs')
            ->where('modality', 'RX')
            ->where('with_contrast', 1)
            ->delete();
    }
}

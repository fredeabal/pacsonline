<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddContrastSurchargeToBillingTariffs extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('contrast_surcharge', 'billing_tariffs')) {
            $this->forge->addColumn('billing_tariffs', [
                'contrast_surcharge' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '10,2',
                    'default'    => 0.00,
                    'after'      => 'base_price',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('contrast_surcharge', 'billing_tariffs')) {
            $this->forge->dropColumn('billing_tariffs', 'contrast_surcharge');
        }
    }
}

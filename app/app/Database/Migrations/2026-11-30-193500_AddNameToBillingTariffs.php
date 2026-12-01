<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddNameToBillingTariffs extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('name', 'billing_tariffs')) {
            $this->forge->addColumn('billing_tariffs', [
                'name' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 120,
                    'null'       => true,
                    'after'      => 'id',
                ],
            ]);
        }
    }

    public function down(): void
    {
        if ($this->db->fieldExists('name', 'billing_tariffs')) {
            $this->forge->dropColumn('billing_tariffs', 'name');
        }
    }
}

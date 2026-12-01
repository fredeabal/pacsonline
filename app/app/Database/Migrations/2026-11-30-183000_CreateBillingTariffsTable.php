<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBillingTariffsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INTEGER',
                'auto_increment' => true,
            ],
            'center_id' => [
                'type' => 'INTEGER',
                'null' => true,
            ],
            'doctor_user_id' => [
                'type' => 'INTEGER',
                'null' => true,
            ],
            'modality' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => '*',
            ],
            'procedure_keyword' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'base_price' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => 0.00,
            ],
            'urgent_surcharge' => [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'default'    => 0.00,
            ],
            'currency' => [
                'type'       => 'VARCHAR',
                'constraint' => 8,
                'default'    => 'EUR',
            ],
            'active' => [
                'type'    => 'INTEGER',
                'default' => 1,
            ],
            'notes' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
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
        $this->forge->addKey('center_id');
        $this->forge->addKey('doctor_user_id');
        $this->forge->addKey('modality');
        $this->forge->addKey('active');
        $this->forge->createTable('billing_tariffs', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('billing_tariffs', true);
    }
}

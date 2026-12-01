<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateReportKeyImagesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INTEGER',
                'auto_increment' => true,
            ],
            'study_instance_uid' => [
                'type'       => 'VARCHAR',
                'constraint' => 128,
            ],
            'uploaded_by_user_id' => [
                'type' => 'INTEGER',
            ],
            'stored_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'caption' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'sort_order' => [
                'type'    => 'INTEGER',
                'default' => 1,
            ],
            'mime_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'image/jpeg',
            ],
            'file_size' => [
                'type'    => 'INTEGER',
                'default' => 0,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('study_instance_uid');
        $this->forge->createTable('report_key_images', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('report_key_images', true);
    }
}

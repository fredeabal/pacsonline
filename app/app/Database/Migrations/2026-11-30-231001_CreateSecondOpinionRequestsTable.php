<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSecondOpinionRequestsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INTEGER',
                'auto_increment' => true,
            ],
            'tracking_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
            ],
            'public_token' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'requester_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
                'default'    => 'patient',
            ],
            'requester_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'requester_email' => [
                'type'       => 'VARCHAR',
                'constraint' => 180,
            ],
            'requester_phone' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
            ],
            'patient_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'patient_document' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'patient_birth_date' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
            ],
            'clinical_reason' => [
                'type' => 'TEXT',
            ],
            'prior_report_filename' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'prior_report_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'tariff_id' => [
                'type' => 'INTEGER',
                'null' => true,
            ],
            'declared_modality' => [
                'type'       => 'VARCHAR',
                'constraint' => 16,
            ],
            'declared_contrast' => [
                'type'    => 'INTEGER',
                'default' => 0,
            ],
            'amount_cents' => [
                'type'    => 'INTEGER',
                'default' => 0,
            ],
            'currency' => [
                'type'       => 'VARCHAR',
                'constraint' => 8,
                'default'    => 'EUR',
            ],
            'stripe_session_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 128,
                'null'       => true,
            ],
            'stripe_payment_intent_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 128,
                'null'       => true,
            ],
            'stripe_payment_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'default'    => 'unpaid',
            ],
            'stripe_receipt_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => true,
            ],
            'paid_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'study_instance_uid' => [
                'type'       => 'VARCHAR',
                'constraint' => 128,
                'null'       => true,
            ],
            'orthanc_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 128,
                'null'       => true,
            ],
            'uploaded_files_count' => [
                'type'    => 'INTEGER',
                'default' => 0,
            ],
            'detected_studies_count' => [
                'type'    => 'INTEGER',
                'default' => 0,
            ],
            'detected_modality' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'null'       => true,
            ],
            'modality_mismatch' => [
                'type'    => 'INTEGER',
                'default' => 0,
            ],
            'uploaded_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'default'    => 'awaiting_payment',
            ],
            'assigned_doctor_id' => [
                'type' => 'INTEGER',
                'null' => true,
            ],
            'patient_access_link_id' => [
                'type' => 'INTEGER',
                'null' => true,
            ],
            'admin_notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'consent_accepted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'consent_ip' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'consent_version' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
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
        $this->forge->addUniqueKey('tracking_code');
        $this->forge->addUniqueKey('public_token');
        $this->forge->addKey('stripe_session_id');
        $this->forge->addKey('study_instance_uid');
        $this->forge->addKey('status');
        $this->forge->addKey('assigned_doctor_id');
        $this->forge->createTable('second_opinion_requests', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('second_opinion_requests', true);
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * Solicitudes públicas de Segunda Opinión con pago Stripe y vinculación a estudio DICOM.
 */
class SecondOpinionRequestModel extends Model
{
    public const STATUS_AWAITING_PAYMENT     = 'awaiting_payment';
    public const STATUS_PAID_AWAITING_UPLOAD = 'paid_awaiting_upload';
    public const STATUS_PROCESSING_UPLOAD    = 'processing_upload';
    public const STATUS_PENDING_REVIEW       = 'pending_review';
    public const STATUS_ASSIGNED             = 'assigned';
    public const STATUS_COMPLETED            = 'completed';
    public const STATUS_CANCELLED            = 'cancelled';
    public const STATUS_REFUNDED             = 'refunded';

    public const STATUS_META = [
        self::STATUS_AWAITING_PAYMENT => [
            'label' => 'Pend. pago',
            'badge' => 'bg-secondary-subtle text-secondary',
        ],
        self::STATUS_PAID_AWAITING_UPLOAD => [
            'label' => 'Pend. subida',
            'badge' => 'bg-info-subtle text-info',
        ],
        self::STATUS_PROCESSING_UPLOAD => [
            'label' => 'Procesando',
            'badge' => 'bg-primary-subtle text-primary',
        ],
        self::STATUS_PENDING_REVIEW => [
            'label' => 'Por revisar',
            'badge' => 'bg-warning-subtle text-warning',
        ],
        self::STATUS_ASSIGNED => [
            'label' => 'En lectura',
            'badge' => 'bg-primary-subtle text-primary',
        ],
        self::STATUS_COMPLETED => [
            'label' => 'Entregado',
            'badge' => 'bg-success-subtle text-success',
        ],
        self::STATUS_CANCELLED => [
            'label' => 'Cancelado',
            'badge' => 'bg-dark-subtle text-dark',
        ],
        self::STATUS_REFUNDED => [
            'label' => 'Reembolsado',
            'badge' => 'bg-danger-subtle text-danger',
        ],
    ];

    protected $table         = 'second_opinion_requests';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'tracking_code',
        'public_token',
        'requester_type',
        'requester_name',
        'requester_email',
        'requester_phone',
        'patient_name',
        'patient_document',
        'patient_birth_date',
        'clinical_reason',
        'prior_report_filename',
        'prior_report_path',
        'tariff_id',
        'declared_modality',
        'declared_contrast',
        'amount_cents',
        'currency',
        'stripe_session_id',
        'stripe_payment_intent_id',
        'stripe_payment_status',
        'stripe_receipt_url',
        'paid_at',
        'study_instance_uid',
        'orthanc_id',
        'uploaded_files_count',
        'detected_studies_count',
        'detected_modality',
        'modality_mismatch',
        'uploaded_at',
        'status',
        'assigned_doctor_id',
        'patient_access_link_id',
        'admin_notes',
        'consent_accepted_at',
        'consent_ip',
        'consent_version',
    ];

    public function findByPublicToken(string $token): ?array
    {
        return $this->where('public_token', $token)->first();
    }

    public function findByStripeSessionId(string $sessionId): ?array
    {
        return $this->where('stripe_session_id', $sessionId)->first();
    }

    public function findByStudyUid(string $studyUid): ?array
    {
        return $this->where('study_instance_uid', $studyUid)->first();
    }

    public function generateTrackingCode(): string
    {
        $year = date('Y');
        for ($i = 0; $i < 10; $i++) {
            $suffix = strtoupper(bin2hex(random_bytes(3)));
            $code   = "INF-{$year}-{$suffix}";
            if ($this->where('tracking_code', $code)->first() === null) {
                return $code;
            }
        }

        return 'INF-' . $year . '-' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 8));
    }

    /**
     * Comprueba si la modalidad DICOM detectada en Orthanc coincide con la modalidad declarada al pagar.
     */
    public static function isModalityMismatch(string $declaredModality, ?string $detectedModality): bool
    {
        $declared = strtoupper(trim($declaredModality));
        $detected = strtoupper(trim((string) $detectedModality));

        if ($detected === '' || $detected === 'DICOM') {
            return false;
        }

        $allowedMap = [
            'RX'     => ['CR', 'DX', 'RX', 'XA', 'RF', 'MG', 'PX', 'IO', 'OT'],
            'TC'     => ['CT', 'TC'],
            'RM'     => ['MR', 'RM'],
            'PET-CT' => ['PT', 'NM', 'CT', 'PET', 'PET-CT'],
            'MG'     => ['MG', 'DX', 'CR'],
            'US'     => ['US', 'SC'],
            'NM'     => ['NM', 'PT'],
            'DEXA'   => ['BMD', 'DX', 'DEXA'],
        ];

        $allowed = $allowedMap[$declared] ?? [$declared];

        // Si el estudio contiene varias modalidades separadas por "/" o "," comprobamos si alguna encaja
        $tokens = preg_split('/[\s,\/\\\\]+/', $detected) ?: [$detected];
        foreach ($tokens as $tok) {
            $tok = trim($tok);
            if ($tok !== '' && in_array($tok, $allowed, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{label: string, badge: string}
     */
    public static function statusMeta(string $status): array
    {
        return self::STATUS_META[$status] ?? [
            'label' => $status,
            'badge' => 'bg-secondary-subtle text-secondary',
        ];
    }

    /**
     * Solo se permite borrar una solicitud si aún no ha sido pagada ni tiene estudio vinculado.
     */
    public static function canBeDeleted(array $soRequest): bool
    {
        return ($soRequest['status'] ?? '') === self::STATUS_AWAITING_PAYMENT
            && empty($soRequest['paid_at'])
            && strtolower((string) ($soRequest['stripe_payment_status'] ?? '')) !== 'paid'
            && empty($soRequest['stripe_payment_intent_id'])
            && empty($soRequest['study_instance_uid']);
    }
}

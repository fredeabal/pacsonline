<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * Tarifario público de Segunda Opinión (RX, TC, RM con/sin contraste).
 */
class SecondOpinionTariffModel extends Model
{
    public const MODALITIES = [
        'RX'     => 'Radiografía (RX)',
        'TC'     => 'Tomografía Computarizada (TC)',
        'RM'     => 'Resonancia Magnética (RM)',
        'PET-CT' => 'Medicina Nuclear (PET-CT)',
    ];

    protected $table         = 'second_opinion_tariffs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'modality',
        'with_contrast',
        'label',
        'description',
        'price_cents',
        'currency',
        'estimated_hours',
        'active',
        'sort_order',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function findActiveOrdered(): array
    {
        return $this->where('active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findAllOrdered(): array
    {
        return $this->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    public function findByModalityAndContrast(string $modality, bool $withContrast): ?array
    {
        $mod = strtoupper(trim($modality));
        $con = $withContrast ? 1 : 0;

        $exact = $this->where('modality', $mod)
            ->where('with_contrast', $con)
            ->where('active', 1)
            ->first();

        if ($exact !== null || $con === 0) {
            return $exact;
        }

        return $this->where('modality', $mod)
            ->where('with_contrast', 0)
            ->where('active', 1)
            ->first();
    }

    public static function formatPrice(int $priceCents, string $currency = 'EUR'): string
    {
        $amount = number_format($priceCents / 100, 2, ',', '.');

        return match (strtoupper($currency)) {
            'EUR'   => $amount . ' €',
            'USD'   => '$' . $amount,
            default => $amount . ' ' . strtoupper($currency),
        };
    }
}

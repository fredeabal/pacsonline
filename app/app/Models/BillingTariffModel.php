<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * Modelo de tarifas por modalidad (con recargo de contraste y recargo de urgencia)
 * para liquidación / facturación mensual de estudios informados.
 */
class BillingTariffModel extends Model
{
    public const MODALITIES = [
        '*'  => 'Todas las modalidades (*)',
        'CT' => 'CT — Tomografía Computarizada',
        'MR' => 'MR — Resonancia Magnética',
        'CR' => 'CR — Radiografía Computarizada',
        'DX' => 'DX — Radiografía Digital',
        'US' => 'US — Ecografía / Ultrasonido',
        'MG' => 'MG — Mamografía',
        'XA' => 'XA — Angiografía',
        'RF' => 'RF — Fluoroscopia',
        'NM' => 'NM — Medicina Nuclear',
        'PT' => 'PT — PET',
        'ES' => 'ES — Endoscopia',
        'OT' => 'OT — Otras modalidades',
    ];

    public const CURRENCIES = [
        'EUR' => 'EUR (€)',
        'USD' => 'USD ($)',
        'MXN' => 'MXN ($)',
        'COP' => 'COP ($)',
        'ARS' => 'ARS ($)',
        'CLP' => 'CLP ($)',
        'PEN' => 'PEN (S/)',
    ];

    protected $table         = 'billing_tariffs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'name',
        'center_id',
        'doctor_user_id',
        'modality',
        'procedure_keyword',
        'base_price',
        'contrast_surcharge',
        'urgent_surcharge',
        'currency',
        'active',
        'notes',
    ];

    /**
     * Devuelve todas las tarifas activas ordenadas por modalidad.
     *
     * @return list<array<string, mixed>>
     */
    public function findActiveTariffs(): array
    {
        return $this->where('active', 1)
            ->orderBy('modality', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    /**
     * Resuelve la tarifa más específica por modalidad, centro y médico.
     *
     * Prioridad determinista:
     * - Modalidad exacta (+20) vs comodín '*' (+1)
     * - Médico específico (+15) vs cualquiera (0)
     * - Centro específico (+10) vs cualquiera (0)
     *
     * @param list<array<string, mixed>> $tariffs
     * @return array<string, mixed>|null
     */
    public static function resolveTariff(
        array $tariffs,
        ?int $centerId,
        ?int $doctorUserId,
        string $modality
    ): ?array {
        $normModality = strtoupper(trim($modality));

        $bestTariff = null;
        $bestScore  = -1;

        foreach ($tariffs as $tariff) {
            if (empty($tariff['active'])) {
                continue;
            }

            $tModality = strtoupper(trim((string) ($tariff['modality'] ?? '*')));
            if ($tModality === '') {
                $tModality = '*';
            }

            if ($tModality !== '*' && $tModality !== $normModality) {
                continue;
            }

            $tCenterId = ! empty($tariff['center_id']) ? (int) $tariff['center_id'] : null;
            if ($tCenterId !== null && $tCenterId !== $centerId) {
                continue;
            }

            $tDoctorId = ! empty($tariff['doctor_user_id']) ? (int) $tariff['doctor_user_id'] : null;
            if ($tDoctorId !== null && $tDoctorId !== $doctorUserId) {
                continue;
            }

            $score = 0;
            $score += ($tModality === '*') ? 1 : 20;
            $score += ($tDoctorId !== null) ? 15 : 0;
            $score += ($tCenterId !== null) ? 10 : 0;

            if ($score > $bestScore) {
                $bestScore  = $score;
                $bestTariff = $tariff;
            }
        }

        return $bestTariff;
    }

    /**
     * Detecta automáticamente si un estudio lleva contraste a partir de su descripción DICOM.
     * Respeta negaciones como "SIN CONTRASTE" o "S/C" salvo cuando indica "SIMPLE Y CONTRASTADO" / "CON Y SIN".
     */
    public static function hasContrast(string $studyDescription): bool
    {
        $desc = self::normalizeText($studyDescription);
        if ($desc === '') {
            return false;
        }

        // Casos combinados ("con y sin contraste", "simple y contrastado") SÍ llevan contraste
        if (preg_match('/\b(con y sin|sin y con|simple y contrastad|s\/c y c\/c)\b/', $desc) === 1) {
            return true;
        }

        // Negaciones explícitas ("sin contraste", "s/c", "s/cte", "without contrast")
        if (preg_match('/(?:^|[^a-z0-9])(sin contraste|sin cte|sin gadolinio|s\/c|s\/cte|without contrast|no contrast)(?:$|[^a-z0-9])/', $desc) === 1) {
            return false;
        }

        // Patrones positivos de contraste
        if (preg_match('/(?:^|[^a-z0-9])(con contraste|contrastad[oa]|contraste|gadolinio|angio[a-z]*|trifasic[oa]|bifasic[oa]|urotac|c\/c|c\/cte|\+c|\+cte)(?:$|[^a-z0-9])/', $desc) === 1) {
            return true;
        }

        // Siglas cortas exactas ("cte", "iv", "ev")
        if (preg_match('/(?<![a-z0-9])(cte|iv|ev)(?![a-z0-9])/', $desc) === 1) {
            return true;
        }

        return false;
    }

    /**
     * Normaliza texto a minúsculas sin tildes para comparar términos médicos de forma tolerante.
     */
    public static function normalizeText(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');
        if ($text === '') {
            return '';
        }

        $text = strtr($text, [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n', 'ç' => 'c',
        ]);

        return (string) preg_replace('/\s+/', ' ', $text);
    }

    public static function displayName(array $tariff): string
    {
        $name = trim((string) ($tariff['name'] ?? ''));
        if ($name !== '') {
            return $name;
        }

        $mod = strtoupper(trim((string) ($tariff['modality'] ?? '*')));

        return $mod === '*' ? 'Tarifa general' : ('Tarifa ' . $mod);
    }

    public static function currencySymbol(string $currency): string
    {
        return match (strtoupper(trim($currency))) {
            'EUR'   => '€',
            'PEN'   => 'S/',
            'USD', 'MXN', 'COP', 'ARS', 'CLP' => '$',
            default => strtoupper(trim($currency)) ?: '€',
        };
    }
}

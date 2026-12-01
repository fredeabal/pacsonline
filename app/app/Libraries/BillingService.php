<?php

declare(strict_types=1);

namespace App\Libraries;

use App\Models\BillingTariffModel;
use App\Models\MedicalCenterModel;
use CodeIgniter\Shield\Entities\User;

/**
 * Servicio de cálculo, aislamiento por rol y agregación de liquidaciones / facturación mensual.
 */
class BillingService
{
    /**
     * Determina el alcance de visibilidad de liquidación para el usuario autenticado.
     *
     * @return array{mode: string, center_id: ?int, doctor_id: ?int, label: string}|null
     */
    public function resolveScope(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }

        $scopedCenterIds = user_center_ids($user);
        $scopedCenterId  = $scopedCenterIds !== null ? $scopedCenterIds[0] : null;

        if ($scopedCenterIds === null && $user->can('billing.view_all')) {
            return [
                'mode'       => 'all',
                'center_id'  => null,
                'center_ids' => null,
                'doctor_id'  => null,
                'label'      => 'Global',
            ];
        }

        if ($user->can('billing.view_center') && $scopedCenterIds !== null) {
            $centers = model(MedicalCenterModel::class)->whereIn('id', $scopedCenterIds)->orderBy('name', 'ASC')->findAll();
            $names   = array_values(array_filter(array_map(static fn (array $c): string => (string) ($c['name'] ?? ''), $centers)));
            $cName   = $names !== [] ? implode(' · ', $names) : ('Centro #' . $scopedCenterId);

            return [
                'mode'       => 'center',
                'center_id'  => $scopedCenterId,
                'center_ids' => $scopedCenterIds,
                'doctor_id'  => null,
                'label'      => 'Centro: ' . $cName,
            ];
        }

        if ($user->can('billing.view_own')) {
            $docName = trim((string) ($user->full_name ?: $user->username));

            return [
                'mode'       => 'own',
                'center_id'  => $scopedCenterId,
                'center_ids' => $scopedCenterIds,
                'doctor_id'  => (int) $user->id,
                'label'      => 'Médico: ' . $docName,
            ];
        }

        return null;
    }

    /**
     * Recopila estudios informados, aplica el tarifario y devuelve KPIs, agrupaciones y detalle.
     *
     * @param array<string, mixed> $rawFilters
     * @param array{mode: string, center_id: ?int, doctor_id: ?int, label: string} $scope
     * @return array<string, mixed>
     */
    public function buildReport(array $rawFilters, array $scope): array
    {
        $filters = $this->normalizeFilters($rawFilters, $scope);

        $db      = db_connect();
        $builder = $db->table('medical_reports mr');
        $builder->select([
            'mr.id AS report_id',
            'mr.study_instance_uid',
            'mr.doctor_user_id',
            'mr.reported_at',
            'mr.updated_at AS report_updated_at',
            'mr.created_at AS report_created_at',
            's.center_id',
            's.modality',
            's.study_description',
            's.patient_name',
            's.study_date',
            's.priority',
            'c.name AS center_name',
            'c.ae_title AS center_ae_title',
            'u.full_name AS doctor_full_name',
            'u.username AS doctor_username',
            'u.specialty AS doctor_specialty',
            'u.license_number AS doctor_license',
        ]);
        $builder->join('studies s', 's.study_instance_uid = mr.study_instance_uid', 'left');
        $builder->join('medical_centers c', 'c.id = s.center_id', 'left');
        $builder->join('users u', 'u.id = mr.doctor_user_id', 'left');
        $builder->where('mr.status', 'reported');

        $dateExpr = 'COALESCE(mr.reported_at, mr.updated_at, mr.created_at)';
        $builder->where($dateExpr . ' >=', $filters['date_from'] . ' 00:00:00');
        $builder->where($dateExpr . ' <=', $filters['date_to'] . ' 23:59:59');

        // Aislamiento estricto por rol (nunca puede ser evadido por query string)
        $scopeCenterIds = $scope['center_ids'] ?? ($scope['center_id'] !== null ? [(int) $scope['center_id']] : null);
        if ($scope['mode'] === 'center' && $scopeCenterIds !== null) {
            $builder->whereIn('s.center_id', $scopeCenterIds);
        } elseif ($scope['mode'] === 'own' && $scope['doctor_id'] !== null) {
            $builder->where('mr.doctor_user_id', $scope['doctor_id']);
            if ($scopeCenterIds !== null) {
                $builder->whereIn('s.center_id', $scopeCenterIds);
            }
        }

        // Filtros opcionales del usuario (respetando el alcance)
        if ($filters['center_id'] !== null && $scope['mode'] !== 'center') {
            if ($filters['center_id'] === 0) {
                $builder->where('s.center_id IS NULL', null, false);
            } else {
                $builder->where('s.center_id', $filters['center_id']);
            }
        }

        if ($filters['doctor_id'] !== null && $scope['mode'] !== 'own') {
            $builder->where('mr.doctor_user_id', $filters['doctor_id']);
        }

        if ($filters['modality'] !== '') {
            $builder->where('UPPER(COALESCE(s.modality, \'\'))', $filters['modality']);
        }

        if ($filters['priority'] !== '') {
            $builder->where('s.priority', $filters['priority']);
        }

        $builder->orderBy($dateExpr, 'DESC', false);
        $rawRows = $builder->get()->getResultArray();

        $tariffs = model(BillingTariffModel::class)->findActiveTariffs();

        $details               = [];
        $byDoctor              = [];
        $byCenter              = [];
        $byModalityProcedure   = [];
        $byDoctorCenterMod     = [];
        $currenciesSeen        = [];
        $totalStudies          = 0;
        $urgentStudies         = 0;
        $contrastStudies       = 0;
        $totalBase             = 0.0;
        $totalContrast         = 0.0;
        $totalUrgent           = 0.0;
        $grandTotal            = 0.0;
        $unmatchedCount        = 0;

        foreach ($rawRows as $row) {
            $doctorId   = ! empty($row['doctor_user_id']) ? (int) $row['doctor_user_id'] : 0;
            $doctorName = trim((string) ($row['doctor_full_name'] ?: ($row['doctor_username'] ?: 'Sin médico')));
            $centerId   = ! empty($row['center_id']) ? (int) $row['center_id'] : 0;
            $centerName = trim((string) ($row['center_name'] ?: 'Sin centro asignado'));
            $centerAe   = trim((string) ($row['center_ae_title'] ?? ''));
            $modality   = strtoupper(trim((string) ($row['modality'] ?? '')));
            if ($modality === '') {
                $modality = 'OT';
            }
            $procedure  = trim((string) ($row['study_description'] ?? ''));
            if ($procedure === '') {
                $procedure = 'Sin descripción';
            }
            $priority    = strtolower(trim((string) ($row['priority'] ?? 'normal'))) === 'urgent' ? 'urgent' : 'normal';
            $isUrgent    = $priority === 'urgent';
            $hasContrast = BillingTariffModel::hasContrast($procedure);
            $reportedAt  = (string) ($row['reported_at'] ?: ($row['report_updated_at'] ?: ($row['report_created_at'] ?? '')));

            $tariff = BillingTariffModel::resolveTariff(
                $tariffs,
                $centerId > 0 ? $centerId : null,
                $doctorId > 0 ? $doctorId : null,
                $modality
            );

            $basePrice         = $tariff !== null ? round((float) ($tariff['base_price'] ?? 0), 2) : 0.0;
            $contrastSurcharge = ($tariff !== null && $hasContrast) ? round((float) ($tariff['contrast_surcharge'] ?? 0), 2) : 0.0;
            $urgentSurcharge   = ($tariff !== null && $isUrgent) ? round((float) ($tariff['urgent_surcharge'] ?? 0), 2) : 0.0;
            $lineTotal         = round($basePrice + $contrastSurcharge + $urgentSurcharge, 2);
            $currency          = $tariff !== null ? strtoupper(trim((string) ($tariff['currency'] ?? 'EUR'))) : 'EUR';
            $tariffMatched     = $tariff !== null;
            $tariffName        = $tariff !== null ? BillingTariffModel::displayName($tariff) : '';

            if ($tariffMatched) {
                $currenciesSeen[$currency] = ($currenciesSeen[$currency] ?? 0) + 1;
            } else {
                $unmatchedCount++;
            }

            $totalStudies++;
            if ($isUrgent) {
                $urgentStudies++;
            }
            if ($hasContrast) {
                $contrastStudies++;
            }
            $totalBase     = round($totalBase + $basePrice, 2);
            $totalContrast = round($totalContrast + $contrastSurcharge, 2);
            $totalUrgent   = round($totalUrgent + $urgentSurcharge, 2);
            $grandTotal    = round($grandTotal + $lineTotal, 2);

            $details[] = [
                'report_id'          => (int) $row['report_id'],
                'study_instance_uid' => (string) $row['study_instance_uid'],
                'reported_at'        => $reportedAt,
                'study_date'         => (string) ($row['study_date'] ?? ''),
                'patient_name'       => trim((string) ($row['patient_name'] ?? 'Anónimo')),
                'doctor_id'          => $doctorId,
                'doctor_name'        => $doctorName,
                'doctor_license'     => trim((string) ($row['doctor_license'] ?? '')),
                'center_id'          => $centerId,
                'center_name'        => $centerName,
                'center_ae_title'    => $centerAe,
                'modality'           => $modality,
                'procedure'          => $procedure,
                'priority'           => $priority,
                'has_contrast'       => $hasContrast,
                'base_price'         => $basePrice,
                'contrast_surcharge' => $contrastSurcharge,
                'urgent_surcharge'   => $urgentSurcharge,
                'total_amount'       => $lineTotal,
                'currency'           => $currency,
                'tariff_matched'     => $tariffMatched,
                'tariff_name'        => $tariffName,
            ];

            // Agregación por Médico
            if (! isset($byDoctor[$doctorId])) {
                $byDoctor[$doctorId] = [
                    'doctor_id'      => $doctorId,
                    'doctor_name'    => $doctorName,
                    'specialty'      => trim((string) ($row['doctor_specialty'] ?? '')),
                    'license_number' => trim((string) ($row['doctor_license'] ?? '')),
                    'studies_count'  => 0,
                    'urgent_count'   => 0,
                    'contrast_count' => 0,
                    'base_total'     => 0.0,
                    'contrast_total' => 0.0,
                    'urgent_total'   => 0.0,
                    'grand_total'    => 0.0,
                    'modalities'     => [],
                    'centers'        => [],
                ];
            }
            $byDoctor[$doctorId]['studies_count']++;
            if ($isUrgent) {
                $byDoctor[$doctorId]['urgent_count']++;
            }
            if ($hasContrast) {
                $byDoctor[$doctorId]['contrast_count']++;
            }
            $byDoctor[$doctorId]['base_total']     = round($byDoctor[$doctorId]['base_total'] + $basePrice, 2);
            $byDoctor[$doctorId]['contrast_total'] = round($byDoctor[$doctorId]['contrast_total'] + $contrastSurcharge, 2);
            $byDoctor[$doctorId]['urgent_total']   = round($byDoctor[$doctorId]['urgent_total'] + $urgentSurcharge, 2);
            $byDoctor[$doctorId]['grand_total']    = round($byDoctor[$doctorId]['grand_total'] + $lineTotal, 2);
            $byDoctor[$doctorId]['modalities'][$modality] = ($byDoctor[$doctorId]['modalities'][$modality] ?? 0) + 1;
            $byDoctor[$doctorId]['centers'][$centerName]  = true;

            // Agregación por Centro remitente
            if (! isset($byCenter[$centerId])) {
                $byCenter[$centerId] = [
                    'center_id'      => $centerId,
                    'center_name'    => $centerName,
                    'ae_title'       => $centerAe,
                    'studies_count'  => 0,
                    'urgent_count'   => 0,
                    'contrast_count' => 0,
                    'base_total'     => 0.0,
                    'contrast_total' => 0.0,
                    'urgent_total'   => 0.0,
                    'grand_total'    => 0.0,
                    'doctors'        => [],
                    'modalities'     => [],
                ];
            }
            $byCenter[$centerId]['studies_count']++;
            if ($isUrgent) {
                $byCenter[$centerId]['urgent_count']++;
            }
            if ($hasContrast) {
                $byCenter[$centerId]['contrast_count']++;
            }
            $byCenter[$centerId]['base_total']     = round($byCenter[$centerId]['base_total'] + $basePrice, 2);
            $byCenter[$centerId]['contrast_total'] = round($byCenter[$centerId]['contrast_total'] + $contrastSurcharge, 2);
            $byCenter[$centerId]['urgent_total']   = round($byCenter[$centerId]['urgent_total'] + $urgentSurcharge, 2);
            $byCenter[$centerId]['grand_total']    = round($byCenter[$centerId]['grand_total'] + $lineTotal, 2);
            $byCenter[$centerId]['doctors'][$doctorId]    = true;
            $byCenter[$centerId]['modalities'][$modality] = ($byCenter[$centerId]['modalities'][$modality] ?? 0) + 1;

            // Agregación por Modalidad + Procedimiento
            $procKey = $modality . '||' . mb_strtoupper($procedure, 'UTF-8');
            if (! isset($byModalityProcedure[$procKey])) {
                $byModalityProcedure[$procKey] = [
                    'modality'       => $modality,
                    'procedure'      => $procedure,
                    'studies_count'  => 0,
                    'urgent_count'   => 0,
                    'contrast_count' => 0,
                    'base_total'     => 0.0,
                    'contrast_total' => 0.0,
                    'urgent_total'   => 0.0,
                    'grand_total'    => 0.0,
                ];
            }
            $byModalityProcedure[$procKey]['studies_count']++;
            if ($isUrgent) {
                $byModalityProcedure[$procKey]['urgent_count']++;
            }
            if ($hasContrast) {
                $byModalityProcedure[$procKey]['contrast_count']++;
            }
            $byModalityProcedure[$procKey]['base_total']     = round($byModalityProcedure[$procKey]['base_total'] + $basePrice, 2);
            $byModalityProcedure[$procKey]['contrast_total'] = round($byModalityProcedure[$procKey]['contrast_total'] + $contrastSurcharge, 2);
            $byModalityProcedure[$procKey]['urgent_total']   = round($byModalityProcedure[$procKey]['urgent_total'] + $urgentSurcharge, 2);
            $byModalityProcedure[$procKey]['grand_total']    = round($byModalityProcedure[$procKey]['grand_total'] + $lineTotal, 2);

            // Matriz Médico × Centro × Modalidad
            $matrixKey = $doctorId . '||' . $centerId . '||' . $modality;
            if (! isset($byDoctorCenterMod[$matrixKey])) {
                $byDoctorCenterMod[$matrixKey] = [
                    'doctor_name'    => $doctorName,
                    'center_name'    => $centerName,
                    'modality'       => $modality,
                    'studies_count'  => 0,
                    'urgent_count'   => 0,
                    'contrast_count' => 0,
                    'base_total'     => 0.0,
                    'contrast_total' => 0.0,
                    'urgent_total'   => 0.0,
                    'grand_total'    => 0.0,
                ];
            }
            $byDoctorCenterMod[$matrixKey]['studies_count']++;
            if ($isUrgent) {
                $byDoctorCenterMod[$matrixKey]['urgent_count']++;
            }
            if ($hasContrast) {
                $byDoctorCenterMod[$matrixKey]['contrast_count']++;
            }
            $byDoctorCenterMod[$matrixKey]['base_total']     = round($byDoctorCenterMod[$matrixKey]['base_total'] + $basePrice, 2);
            $byDoctorCenterMod[$matrixKey]['contrast_total'] = round($byDoctorCenterMod[$matrixKey]['contrast_total'] + $contrastSurcharge, 2);
            $byDoctorCenterMod[$matrixKey]['urgent_total']   = round($byDoctorCenterMod[$matrixKey]['urgent_total'] + $urgentSurcharge, 2);
            $byDoctorCenterMod[$matrixKey]['grand_total']    = round($byDoctorCenterMod[$matrixKey]['grand_total'] + $lineTotal, 2);
        }

        // Ordenar agrupaciones por cantidad / importe descendente
        $doctorRows = array_values($byDoctor);
        usort($doctorRows, static fn (array $a, array $b): int => ($b['grand_total'] <=> $a['grand_total']) ?: ($b['studies_count'] <=> $a['studies_count']));

        $centerRows = array_values($byCenter);
        usort($centerRows, static fn (array $a, array $b): int => ($b['grand_total'] <=> $a['grand_total']) ?: ($b['studies_count'] <=> $a['studies_count']));

        $modProcRows = array_values($byModalityProcedure);
        usort($modProcRows, static fn (array $a, array $b): int => ($b['studies_count'] <=> $a['studies_count']) ?: strcmp($a['modality'], $b['modality']));

        $matrixRows = array_values($byDoctorCenterMod);
        usort($matrixRows, static fn (array $a, array $b): int => strcmp($a['doctor_name'], $b['doctor_name']) ?: strcmp($a['center_name'], $b['center_name']) ?: strcmp($a['modality'], $b['modality']));

        // Moneda predominante
        arsort($currenciesSeen);
        $mainCurrency = $currenciesSeen !== [] ? (string) array_key_first($currenciesSeen) : ($tariffs[0]['currency'] ?? 'EUR');
        $mainCurrency = strtoupper(trim((string) $mainCurrency)) ?: 'EUR';

        return [
            'filters'             => $filters,
            'scope'               => $scope,
            'kpis'                => [
                'total_studies'    => $totalStudies,
                'urgent_studies'   => $urgentStudies,
                'contrast_studies' => $contrastStudies,
                'normal_studies'   => max(0, $totalStudies - $urgentStudies),
                'base_total'       => $totalBase,
                'contrast_total'   => $totalContrast,
                'urgent_total'     => $totalUrgent,
                'grand_total'      => $grandTotal,
                'unmatched_count' => $unmatchedCount,
                'active_doctors'  => count($doctorRows),
                'active_centers'  => count($centerRows),
                'currency'        => $mainCurrency,
                'currency_symbol' => BillingTariffModel::currencySymbol($mainCurrency),
                'has_tariffs'     => $tariffs !== [],
            ],
            'byDoctor'            => $doctorRows,
            'byCenter'            => $centerRows,
            'byModalityProcedure' => $modProcRows,
            'byMatrix'            => $matrixRows,
            'details'             => $details,
        ];
    }

    /**
     * Normaliza los filtros de período, centro, médico, modalidad y prioridad.
     *
     * @param array<string, mixed> $raw
     * @param array{mode: string, center_id: ?int, doctor_id: ?int, label: string} $scope
     * @return array{month: string, date_from: string, date_to: string, center_id: ?int, doctor_id: ?int, modality: string, priority: string}
     */
    public function normalizeFilters(array $raw, array $scope): array
    {
        $month    = trim((string) ($raw['month'] ?? ''));
        if (preg_match('/^(\d{2})\/(\d{4})$/', $month, $mm)) {
            $month = $mm[2] . '-' . $mm[1];
        }
        $dateFrom = $this->parseDateParam((string) ($raw['date_from'] ?? ''));
        $dateTo   = $this->parseDateParam((string) ($raw['date_to'] ?? ''));

        if ($dateFrom === null || $dateTo === null) {
            if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
                $month = date('Y-m');
            }
            $ts       = strtotime($month . '-01');
            $dateFrom = date('Y-m-01', $ts !== false ? $ts : time());
            $dateTo   = date('Y-m-t', $ts !== false ? $ts : time());
        } else {
            if ($dateFrom > $dateTo) {
                [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
            }
            $month = substr($dateFrom, 0, 7) === substr($dateTo, 0, 7) ? substr($dateFrom, 0, 7) : '';
        }

        $scopeCenterIds = $scope['center_ids'] ?? ($scope['center_id'] !== null ? [(int) $scope['center_id']] : null);
        $centerId       = null;
        if ($scope['mode'] === 'center') {
            $centerId = $scope['center_id'];
        } elseif (isset($raw['center_id']) && $raw['center_id'] !== '') {
            $candidate = (int) $raw['center_id'];
            if ($scopeCenterIds === null || in_array($candidate, $scopeCenterIds, true)) {
                $centerId = $candidate;
            }
        }

        $doctorId = null;
        if ($scope['mode'] === 'own') {
            $doctorId = $scope['doctor_id'];
        } elseif (isset($raw['doctor_id']) && $raw['doctor_id'] !== '' && (int) $raw['doctor_id'] > 0) {
            $doctorId = (int) $raw['doctor_id'];
        }

        $modality = strtoupper(trim((string) ($raw['modality'] ?? '')));
        if ($modality === '*' || ! preg_match('/^[A-Z0-9]{1,16}$/', $modality)) {
            $modality = '';
        }

        $priority = strtolower(trim((string) ($raw['priority'] ?? '')));
        if (! in_array($priority, ['normal', 'urgent'], true)) {
            $priority = '';
        }

        return [
            'month'     => $month,
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
            'center_id' => $centerId,
            'doctor_id' => $doctorId,
            'modality'  => $modality,
            'priority'  => $priority,
        ];
    }

    private function parseDateParam(string $value): ?string
    {
        $v = trim($value);
        if ($v === '') {
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return $v;
        }
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $v, $m)) {
            return $m[3] . '-' . $m[2] . '-' . $m[1];
        }

        return null;
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\BillingService;
use App\Libraries\XlsxWriter;
use App\Models\AuditLogModel;
use App\Models\BillingTariffModel;
use App\Models\MedicalCenterModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/////////////////////////////////////////////////////////////////////////////////
// Módulo de liquidación / facturación mensual y gestión de tarifario.         //
/////////////////////////////////////////////////////////////////////////////////
class BillingController extends BaseController
{
    /////////////////////////////////////////////////////////////////////////////
    // Panel principal de liquidación mensual con filtros y vistas agrupadas.  //
    /////////////////////////////////////////////////////////////////////////////
    public function index(): string|RedirectResponse
    {
        $user    = auth()->user();
        $service = new BillingService();
        $scope   = $service->resolveScope($user);

        if ($scope === null) {
            return redirect()->to('/')->with('error', 'Sin permiso para acceder a liquidaciones.');
        }

        $report = $service->buildReport($this->request->getGet(), $scope);

        $centers        = [];
        $scopeCenterIds = $scope['center_ids'] ?? ($scope['center_id'] !== null ? [(int) $scope['center_id']] : null);
        if ($scope['mode'] !== 'center') {
            $centerModel = model(MedicalCenterModel::class)->orderBy('name', 'ASC');
            if ($scopeCenterIds !== null) {
                $centerModel->whereIn('id', $scopeCenterIds);
            }
            $centers = $centerModel->findAll();
        }

        $doctors = [];
        if ($scope['mode'] !== 'own') {
            $doctors = $this->findFilterDoctors($scopeCenterIds);
        }

        return view('billing/index', [
            'title'            => 'Liquidación Mensual | PACSLine',
            'report'           => $report,
            'centers'          => $centers,
            'doctors'          => $doctors,
            'modalities'       => BillingTariffModel::MODALITIES,
            'canManageTariffs' => $user?->can('billing.manage') ?? false,
        ]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Exporta la liquidación filtrada a Excel nativo (.xlsx multipestaña).    //
    /////////////////////////////////////////////////////////////////////////////
    public function exportExcel(): ResponseInterface|RedirectResponse
    {
        $user    = auth()->user();
        $service = new BillingService();
        $scope   = $service->resolveScope($user);

        if ($scope === null) {
            return redirect()->to('/')->with('error', 'Sin permiso para exportar liquidaciones.');
        }

        $report   = $service->buildReport($this->request->getGet(), $scope);
        $filters  = $report['filters'];
        $kpis     = $report['kpis'];
        $subtitle = 'Período: ' . format_date($filters['date_from']) . ' – ' . format_date($filters['date_to'])
            . '  ·  ' . $scope['label']
            . '  ·  Generado: ' . date('d/m/Y H:i');

        $showDoctorCol = $scope['mode'] !== 'own';
        $showCenterCol = $scope['mode'] !== 'center';

        $writer = new XlsxWriter();

        // Hoja 1: Matriz Resumen (adaptada al rol para no repetir columnas constantes)
        $matrixHeaders = [];
        $matrixTypes   = [];
        $matrixTotals  = ['TOTAL PERÍODO'];
        if ($showDoctorCol) {
            $matrixHeaders[] = 'Médico Informante';
            $matrixTypes[]   = 'string';
        }
        if ($showCenterCol) {
            $matrixHeaders[] = 'Centro Remitente';
            $matrixTypes[]   = 'string';
        }
        $matrixHeaders = [...$matrixHeaders, 'Modalidad', 'Normales', 'Urgentes', 'Total Estudios'];
        $matrixTypes   = [...$matrixTypes, 'center', 'int', 'int', 'bold_int'];
        $leadingCount  = ($showDoctorCol ? 1 : 0) + ($showCenterCol ? 1 : 0) + 1;
        while (count($matrixTotals) < $leadingCount) {
            $matrixTotals[] = '';
        }
        $matrixTotals = [
            ...$matrixTotals,
            (int) $kpis['normal_studies'],
            (int) $kpis['urgent_studies'],
            (int) $kpis['total_studies'],
        ];

        $matrixRows = [];
        foreach ($report['byMatrix'] as $row) {
            $normalCnt = max(0, (int) $row['studies_count'] - (int) $row['urgent_count']);
            $line      = [];
            if ($showDoctorCol) {
                $line[] = $row['doctor_name'];
            }
            if ($showCenterCol) {
                $line[] = $row['center_name'];
            }
            $line[]       = $row['modality'];
            $line[]       = $normalCnt;
            $line[]       = (int) $row['urgent_count'];
            $line[]       = (int) $row['studies_count'];
            $matrixRows[] = $line;
        }
        $writer->addSheet(
            'Resumen',
            $matrixHeaders,
            $matrixRows,
            $matrixTypes,
            $matrixTotals,
            'PACSLine · Liquidación Mensual — Resumen General',
            $subtitle
        );

        // Hoja 2: Agrupado por Médico (solo Superadmin y Admin de Centro)
        if ($showDoctorCol) {
            $doctorHeaders = ['Médico Informante', 'Especialidad'];
            $doctorTypes   = ['string', 'string'];
            $doctorTotals  = ['TOTAL', ''];
            if ($showCenterCol) {
                $doctorHeaders[] = 'Centros';
                $doctorTypes[]   = 'int';
                $doctorTotals[]  = (int) $kpis['active_centers'];
            }
            $doctorHeaders = [...$doctorHeaders, 'Normales', 'Urgentes', 'Total Estudios'];
            $doctorTypes   = [...$doctorTypes, 'int', 'int', 'bold_int'];
            $doctorTotals  = [
                ...$doctorTotals,
                (int) $kpis['normal_studies'],
                (int) $kpis['urgent_studies'],
                (int) $kpis['total_studies'],
            ];

            $doctorRows = [];
            foreach ($report['byDoctor'] as $row) {
                $normalCnt = max(0, (int) $row['studies_count'] - (int) $row['urgent_count']);
                $line      = [
                    $row['doctor_name'],
                    $row['specialty'] ?: '-',
                ];
                if ($showCenterCol) {
                    $line[] = count($row['centers']);
                }
                $line[]       = $normalCnt;
                $line[]       = (int) $row['urgent_count'];
                $line[]       = (int) $row['studies_count'];
                $doctorRows[] = $line;
            }
            $writer->addSheet(
                'Por Médico',
                $doctorHeaders,
                $doctorRows,
                $doctorTypes,
                $doctorTotals,
                'PACSLine · Estudios Informados por Médico',
                $subtitle
            );
        }

        // Hoja 3: Agrupado por Centro Remitente (solo Superadmin y Médico)
        if ($showCenterCol) {
            $centerHeaders = ['Centro Remitente'];
            $centerTypes   = ['string'];
            $centerTotals  = ['TOTAL'];
            if ($showDoctorCol) {
                $centerHeaders[] = 'Médicos';
                $centerTypes[]   = 'int';
                $centerTotals[]  = (int) $kpis['active_doctors'];
            }
            $centerHeaders = [...$centerHeaders, 'Normales', 'Urgentes', 'Total Estudios'];
            $centerTypes   = [...$centerTypes, 'int', 'int', 'bold_int'];
            $centerTotals  = [
                ...$centerTotals,
                (int) $kpis['normal_studies'],
                (int) $kpis['urgent_studies'],
                (int) $kpis['total_studies'],
            ];

            $centerRows = [];
            foreach ($report['byCenter'] as $row) {
                $normalCnt = max(0, (int) $row['studies_count'] - (int) $row['urgent_count']);
                $line      = [$row['center_name']];
                if ($showDoctorCol) {
                    $line[] = count($row['doctors']);
                }
                $line[]       = $normalCnt;
                $line[]       = (int) $row['urgent_count'];
                $line[]       = (int) $row['studies_count'];
                $centerRows[] = $line;
            }
            $writer->addSheet(
                'Por Centro',
                $centerHeaders,
                $centerRows,
                $centerTypes,
                $centerTotals,
                'PACSLine · Estudios Informados por Centro Remitente',
                $subtitle
            );
        }

        // Hoja 4: Agrupado por Modalidad y Procedimiento
        $modProcRows = [];
        foreach ($report['byModalityProcedure'] as $row) {
            $normalCnt     = max(0, (int) $row['studies_count'] - (int) $row['urgent_count']);
            $modProcRows[] = [
                $row['modality'],
                $row['procedure'],
                $normalCnt,
                (int) $row['urgent_count'],
                (int) $row['studies_count'],
            ];
        }
        $writer->addSheet(
            'Modalidad y Procedimiento',
            [
                'Modalidad',
                'Procedimiento / Descripción',
                'Normales',
                'Urgentes',
                'Total Estudios',
            ],
            $modProcRows,
            ['center', 'string', 'int', 'int', 'bold_int'],
            [
                'TOTAL',
                '',
                (int) $kpis['normal_studies'],
                (int) $kpis['urgent_studies'],
                (int) $kpis['total_studies'],
            ],
            'PACSLine · Estudios por Modalidad y Procedimiento',
            $subtitle
        );

        // Hoja 5: Detalle estudio por estudio (sin columnas redundantes según rol)
        $detailHeaders = ['Fecha', 'Paciente'];
        $detailTypes   = ['center', 'string'];
        if ($showCenterCol) {
            $detailHeaders[] = 'Centro';
            $detailTypes[]   = 'string';
        }
        if ($showDoctorCol) {
            $detailHeaders[] = 'Médico';
            $detailTypes[]   = 'string';
        }
        $detailHeaders = [...$detailHeaders, 'Modalidad', 'Procedimiento', 'Prioridad'];
        $detailTypes   = [...$detailTypes, 'center', 'string', 'center'];

        $detailRows = [];
        foreach ($report['details'] as $row) {
            $line = [
                format_date($row['reported_at']),
                $row['patient_name'],
            ];
            if ($showCenterCol) {
                $line[] = $row['center_name'];
            }
            if ($showDoctorCol) {
                $line[] = $row['doctor_name'];
            }
            $line[]       = $row['modality'];
            $line[]       = $row['procedure'];
            $line[]       = $row['priority'] === 'urgent' ? 'Urgente' : 'Normal';
            $detailRows[] = $line;
        }

        $detailTotals = ['TOTAL (' . (int) $kpis['total_studies'] . ' estudios)'];
        while (count($detailTotals) < count($detailHeaders) - 1) {
            $detailTotals[] = '';
        }
        $detailTotals[] = (int) $kpis['urgent_studies'] . ' urgentes';

        $writer->addSheet(
            'Detalle Estudios',
            $detailHeaders,
            $detailRows,
            $detailTypes,
            $detailTotals,
            'PACSLine · Detalle de Estudios Informados',
            $subtitle
        );

        $periodSlug = $filters['month'] !== ''
            ? $filters['month']
            : ($filters['date_from'] . '_a_' . $filters['date_to']);
        $filename = 'liquidacion_' . preg_replace('/[^0-9A-Za-z_-]/', '', $periodSlug) . '.xlsx';

        AuditLogModel::record(
            'billing.export_xlsx',
            null,
            null,
            "Exportación Excel ({$scope['mode']}) período {$filters['date_from']} a {$filters['date_to']} ({$kpis['total_studies']} estudios)",
            $this->request
        );

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate')
            ->setBody($writer->buildBinary());
    }

    /////////////////////////////////////////////////////////////////////////////
    // Gestión del tarifario (solo Superadmin con permiso billing.manage).     //
    /////////////////////////////////////////////////////////////////////////////
    public function tariffs(): string|RedirectResponse
    {
        if (! auth()->user()?->can('billing.manage')) {
            return redirect()->to('/billing')->with('error', 'Sin permiso para gestionar el tarifario.');
        }

        $tariffs = model(BillingTariffModel::class)
            ->orderBy('active', 'DESC')
            ->orderBy('modality', 'ASC')
            ->orderBy('id', 'DESC')
            ->findAll();

        $centers     = model(MedicalCenterModel::class)->orderBy('name', 'ASC')->findAll();
        $centersById = [];
        foreach ($centers as $c) {
            $centersById[(int) $c['id']] = (string) $c['name'];
        }

        $doctors     = $this->findFilterDoctors(null);
        $doctorsById = [];
        foreach ($doctors as $d) {
            $doctorsById[(int) $d['id']] = (string) $d['label'];
        }

        return view('billing/tariffs', [
            'title'       => 'Tarifario de Liquidación | PACSLine',
            'tariffs'     => $tariffs,
            'centersById' => $centersById,
            'doctorsById' => $doctorsById,
        ]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Muestra el formulario dedicado para crear una nueva tarifa.             //
    /////////////////////////////////////////////////////////////////////////////
    public function createTariff(): string|RedirectResponse
    {
        if (! auth()->user()?->can('billing.manage')) {
            return redirect()->to('/billing')->with('error', 'Sin permiso para gestionar el tarifario.');
        }

        return view('billing/tariff_create', [
            'title'      => 'Crear Tarifa | PACSLine',
            'centers'    => model(MedicalCenterModel::class)->orderBy('name', 'ASC')->findAll(),
            'doctors'    => $this->findFilterDoctors(null),
            'modalities' => BillingTariffModel::MODALITIES,
            'currencies' => BillingTariffModel::CURRENCIES,
        ]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Muestra el formulario dedicado para editar una tarifa existente.        //
    /////////////////////////////////////////////////////////////////////////////
    public function editTariff(int $id): string|RedirectResponse
    {
        if (! auth()->user()?->can('billing.manage')) {
            return redirect()->to('/billing')->with('error', 'Sin permiso para gestionar el tarifario.');
        }

        $tariff = model(BillingTariffModel::class)->find($id);
        if ($tariff === null) {
            return redirect()->to('/billing/tariffs')->with('error', 'Tarifa no encontrada.');
        }

        return view('billing/tariff_edit', [
            'title'      => 'Editar Tarifa | PACSLine',
            'tariff'     => $tariff,
            'centers'    => model(MedicalCenterModel::class)->orderBy('name', 'ASC')->findAll(),
            'doctors'    => $this->findFilterDoctors(null),
            'modalities' => BillingTariffModel::MODALITIES,
            'currencies' => BillingTariffModel::CURRENCIES,
        ]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Crea una nueva tarifa de liquidación.                                   //
    /////////////////////////////////////////////////////////////////////////////
    public function storeTariff(): RedirectResponse
    {
        if (! auth()->user()?->can('billing.manage')) {
            return redirect()->to('/billing')->with('error', 'Sin permiso.');
        }

        $payload = $this->validateTariffPayload();
        if ($payload instanceof RedirectResponse) {
            return $payload;
        }

        model(BillingTariffModel::class)->insert($payload);

        AuditLogModel::record(
            'billing.tariff_created',
            null,
            null,
            "Tarifa creada: {$payload['modality']} = {$payload['base_price']} {$payload['currency']}",
            $this->request
        );

        return redirect()->to('/billing/tariffs')->with('message', 'Tarifa guardada correctamente.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Actualiza una tarifa existente.                                         //
    /////////////////////////////////////////////////////////////////////////////
    public function updateTariff(int $id): RedirectResponse
    {
        if (! auth()->user()?->can('billing.manage')) {
            return redirect()->to('/billing')->with('error', 'Sin permiso.');
        }

        $model = model(BillingTariffModel::class);
        if ($model->find($id) === null) {
            return redirect()->to('/billing/tariffs')->with('error', 'Tarifa no encontrada.');
        }

        $payload = $this->validateTariffPayload();
        if ($payload instanceof RedirectResponse) {
            return $payload;
        }

        $model->update($id, $payload);

        AuditLogModel::record(
            'billing.tariff_updated',
            null,
            null,
            "Tarifa #{$id} actualizada: {$payload['modality']} = {$payload['base_price']} {$payload['currency']}",
            $this->request
        );

        return redirect()->to('/billing/tariffs')->with('message', 'Tarifa actualizada.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Elimina una tarifa del tarifario.                                       //
    /////////////////////////////////////////////////////////////////////////////
    public function deleteTariff(int $id): RedirectResponse
    {
        if (! auth()->user()?->can('billing.manage')) {
            return redirect()->to('/billing')->with('error', 'Sin permiso.');
        }

        $model  = model(BillingTariffModel::class);
        $tariff = $model->find($id);
        if ($tariff === null) {
            return redirect()->to('/billing/tariffs')->with('error', 'Tarifa no encontrada.');
        }

        $model->delete($id);

        AuditLogModel::record(
            'billing.tariff_deleted',
            null,
            null,
            "Tarifa #{$id} eliminada ({$tariff['modality']})",
            $this->request
        );

        return redirect()->to('/billing/tariffs')->with('message', 'Tarifa eliminada.');
    }

    /**
     * Valida y normaliza el formulario de alta/edición de tarifa.
     *
     * @return array<string, mixed>|RedirectResponse
     */
    private function validateTariffPayload(): array|RedirectResponse
    {
        $rules = [
            'name'               => 'required|max_length[120]',
            'center_id'          => 'permit_empty|integer',
            'doctor_user_id'     => 'permit_empty|integer',
            'modality'           => 'required|max_length[20]',
            'base_price'         => 'required|decimal|greater_than_equal_to[0]',
            'contrast_surcharge' => 'permit_empty|decimal|greater_than_equal_to[0]',
            'urgent_surcharge'   => 'permit_empty|decimal|greater_than_equal_to[0]',
            'currency'           => 'required|in_list[EUR,USD,MXN,COP,ARS,CLP,PEN]',
            'notes'              => 'permit_empty|max_length[255]',
        ];

        $post = $this->request->getPost();
        // Normalizar comas decimales a punto
        foreach (['base_price', 'contrast_surcharge', 'urgent_surcharge'] as $numField) {
            if (isset($post[$numField]) && is_string($post[$numField])) {
                $post[$numField] = str_replace(',', '.', trim($post[$numField]));
            }
        }
        if (($post['contrast_surcharge'] ?? '') === '') {
            $post['contrast_surcharge'] = '0';
        }
        if (($post['urgent_surcharge'] ?? '') === '') {
            $post['urgent_surcharge'] = '0';
        }

        if (! $this->validateData($post, $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data     = $this->validator->getValidated();
        $centerId = ! empty($data['center_id']) ? (int) $data['center_id'] : null;
        $doctorId = ! empty($data['doctor_user_id']) ? (int) $data['doctor_user_id'] : null;
        $modality = strtoupper(trim((string) $data['modality']));
        if ($modality === '') {
            $modality = '*';
        }

        return [
            'name'               => trim((string) $data['name']),
            'center_id'          => $centerId,
            'doctor_user_id'     => $doctorId,
            'modality'           => $modality,
            'procedure_keyword'  => null,
            'base_price'         => round((float) $data['base_price'], 2),
            'contrast_surcharge' => round((float) ($data['contrast_surcharge'] ?? 0), 2),
            'urgent_surcharge'   => round((float) ($data['urgent_surcharge'] ?? 0), 2),
            'currency'           => strtoupper((string) $data['currency']),
            'active'             => $this->request->getPost('active') ? 1 : 0,
            'notes'              => trim((string) ($data['notes'] ?? '')) ?: null,
        ];
    }

    /**
     * Lista médicos disponibles para filtros y tarifario.
     *
     * @return list<array{id: int, label: string}>
     */
    private function findFilterDoctors(?array $centerIds): array
    {
        $db      = db_connect();
        $builder = $db->table('users u')
            ->select('u.id, u.full_name, u.username')
            ->join('auth_groups_users g', 'g.user_id = u.id', 'inner')
            ->where('g.group', 'medico')
            ->orderBy('u.full_name', 'ASC')
            ->orderBy('u.username', 'ASC');

        if ($centerIds !== null && $centerIds !== []) {
            // Incluir médicos asignados al/los centro(s) (users.center_id o user_centers) O que hayan firmado estudios de esos centros
            $builder->groupStart()
                ->whereIn('u.center_id', $centerIds)
                ->orWhereIn(
                    'u.id',
                    static function ($sub) use ($centerIds) {
                        return $sub->select('uc.user_id')
                            ->from('user_centers uc')
                            ->whereIn('uc.center_id', $centerIds);
                    }
                )
                ->orWhereIn(
                    'u.id',
                    static function ($sub) use ($centerIds) {
                        return $sub->select('mr.doctor_user_id')
                            ->from('medical_reports mr')
                            ->join('studies s', 's.study_instance_uid = mr.study_instance_uid', 'inner')
                            ->whereIn('s.center_id', $centerIds)
                            ->where('mr.doctor_user_id IS NOT NULL', null, false);
                    }
                )
                ->groupEnd();
        }

        $rows   = $builder->distinct()->get()->getResultArray();
        $result = [];
        foreach ($rows as $row) {
            $label    = trim((string) ($row['full_name'] ?: $row['username']));
            $result[] = [
                'id'    => (int) $row['id'],
                'label' => $label,
            ];
        }

        return $result;
    }
}

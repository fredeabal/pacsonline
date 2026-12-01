<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\AiAssistantService;
use App\Libraries\NotificationService;
use App\Libraries\OrthancClient;
use App\Libraries\ReportPdfService;
use App\Models\AuditLogModel;
use App\Models\MedicalReportModel;
use App\Models\ReportKeyImageModel;
use App\Models\ReportTemplateModel;
use App\Models\StudyAttachmentModel;
use App\Models\StudyModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/////////////////////////////////////////////////////////////////////////////////
// Worklist médico, emisión/edición de informes clínicos y exportación a PDF. //
/////////////////////////////////////////////////////////////////////////////////
class ReportController extends BaseController
{
    /////////////////////////////////////////////////////////////////////////////
    // Muestra el worklist médico con filtros por estado, modalidad y fecha.   //
    /////////////////////////////////////////////////////////////////////////////
    public function index(): string|RedirectResponse
    {
        if (! auth()->user()?->can('reports.review')) {
            return redirect()->to('/')->with('error', 'Sin permiso para acceder a informes.');
        }

        $orthanc     = new OrthancClient();
        $reportModel = model(MedicalReportModel::class);
        $studyModel  = model(StudyModel::class);
        $attModel    = model(StudyAttachmentModel::class);

        $userId          = (int) auth()->id();
        $isSupervisor    = auth()->user()?->can('users.manage') ?? false;
        $scopedCenterIds = user_center_ids();

        $filter = (string) ($this->request->getGet('status') ?? 'all');
        if (! in_array($filter, ['all', 'pending', 'in_review', 'reported'], true)) {
            $filter = 'all';
        }
        $defaultScope = (! $isSupervisor && $filter !== 'in_review') ? 'mine' : 'all';
        $scope        = (string) ($this->request->getGet('scope') ?? $defaultScope);
        if (! in_array($scope, ['all', 'mine'], true)) {
            $scope = $defaultScope;
        }
        $modalityFilter = strtoupper(trim((string) ($this->request->getGet('modality') ?? 'ALL')));
        if ($modalityFilter === '') {
            $modalityFilter = 'ALL';
        }

        // Filtro por centro (visible para médicos/supervisores globales o asignados a varios centros)
        $filterCenters = [];
        if ($scopedCenterIds === null) {
            $filterCenters = model(\App\Models\MedicalCenterModel::class)->orderBy('name', 'ASC')->findAll();
        } elseif (count($scopedCenterIds) > 1) {
            $filterCenters = model(\App\Models\MedicalCenterModel::class)->whereIn('id', $scopedCenterIds)->orderBy('name', 'ASC')->findAll();
        }
        $rawCenter    = $this->request->getGet('center_id');
        $centerFilter = null;
        if ($rawCenter !== null && $rawCenter !== '') {
            $candidate = (int) $rawCenter;
            if ($scopedCenterIds === null && $candidate >= 0) {
                $centerFilter = $candidate;
            } elseif ($scopedCenterIds !== null && in_array($candidate, $scopedCenterIds, true)) {
                $centerFilter = $candidate;
            }
        }
        $effectiveCenterIds = ($centerFilter !== null && $centerFilter > 0) ? [$centerFilter] : $scopedCenterIds;
        $onlyWithoutCenter  = ($centerFilter === 0 && $scopedCenterIds === null);
        $search     = trim((string) ($this->request->getGet('q') ?? ''));
        $dateFilter = resolve_date_filter(
            $this->request->getGet('date_preset'),
            $this->request->getGet('date_from'),
            $this->request->getGet('date_to')
        );
        $datePreset     = $dateFilter['preset'];
        $dateFrom       = $dateFilter['dateFrom'];
        $dateTo         = $dateFilter['dateTo'];
        $page           = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage        = 25;
        $offset         = ($page - 1) * $perPage;

        if (in_array($filter, ['in_review', 'reported'], true)) {
            [$studies, $hasNext, $totalCount] = $this->paginateWorklistFromReports(
                $orthanc,
                $filter,
                $scope,
                $modalityFilter,
                $search,
                $dateFrom,
                $dateTo,
                $userId,
                $isSupervisor,
                $effectiveCenterIds,
                $perPage,
                $offset,
                $onlyWithoutCenter
            );
        } elseif ($effectiveCenterIds !== null || $onlyWithoutCenter || $scope === 'mine') {
            [$studies, $hasNext, $totalCount] = $this->paginateWorklistFromStudies(
                $orthanc,
                $filter,
                $scope,
                $modalityFilter,
                $search,
                $dateFrom,
                $dateTo,
                $userId,
                $effectiveCenterIds,
                $perPage,
                $offset,
                $onlyWithoutCenter
            );
        } else {
            [$studies, $hasNext, $totalCount] = $this->paginateWorklistFromOrthanc(
                $orthanc,
                $reportModel,
                $filter,
                $modalityFilter,
                $search,
                $dateFrom,
                $dateTo,
                $perPage,
                $offset
            );
        }

        $uids = [];
        foreach ($studies as $study) {
            $uid = $study['MainDicomTags']['StudyInstanceUID'] ?? '';
            if ($uid !== '') {
                $uids[] = $uid;
            }
        }

        $recordsByUid     = $studyModel->mapByStudyUids($uids);
        $studies          = $studyModel->resolveAndPersistModalities($orthanc, $studies, $recordsByUid);
        $reportsByUid     = $reportModel->mapByStudyUids($uids);
        $attachmentCounts = $attModel->countByStudyUids($uids);

        $availableModalities = ['MR' => true, 'CT' => true, 'CR' => true, 'DX' => true, 'US' => true, 'SC' => true];
        $rows                = [];
        foreach ($studies as $study) {
            $uid = $study['MainDicomTags']['StudyInstanceUID'] ?? '';
            if ($uid === '') {
                continue;
            }

            $modality = extract_study_modality($study);
            $availableModalities[$modality] = true;

            $record = $recordsByUid[$uid] ?? null;
            $study  = merge_local_study_metadata($study, $record);
            if ($scope === 'mine' && (int) ($record['assigned_doctor_id'] ?? 0) !== $userId) {
                continue;
            }

            $report = $reportsByUid[$uid] ?? null;
            $status = $report['status'] ?? 'pending';
            if ($status === 'draft') {
                $status = 'in_review';
            }

            if ($filter !== 'all' && $status !== $filter) {
                continue;
            }

            if ($modalityFilter !== 'ALL' && $modality !== $modalityFilter) {
                continue;
            }

            $rows[] = [
                'study'             => $study,
                'uid'               => $uid,
                'modality'          => $modality,
                'attachments_count' => $attachmentCounts[$uid] ?? 0,
                'record'            => $record,
                'report'            => $report,
                'status'            => $status,
                'priority'          => $record['priority'] ?? 'normal',
            ];
        }

        // Ordenar poniendo casos urgentes primero
        usort($rows, static function (array $a, array $b): int {
            $pa = ($a['priority'] === 'urgent') ? 0 : 1;
            $pb = ($b['priority'] === 'urgent') ? 0 : 1;

            return $pa <=> $pb;
        });

        $modalities = array_keys($availableModalities);
        sort($modalities);

        $isDraftsView = ($filter === 'in_review');

        return view('reports/index', [
            'title'               => $isDraftsView ? 'Borradores | PACSLine' : 'Informar Estudios | PACSLine',
            'isDraftsView'        => $isDraftsView,
            'rows'                => $rows,
            'filter'              => $filter,
            'scope'               => $scope,
            'modalityFilter'      => $modalityFilter,
            'availableModalities' => $modalities,
            'filterCenters'       => $filterCenters,
            'centerFilter'        => $centerFilter,
            'canFilterNoCenter'   => $scopedCenterIds === null,
            'page'                => $page,
            'perPage'             => $perPage,
            'hasNext'             => $hasNext,
            'totalStudies'        => $totalCount,
            'search'              => $search,
            'datePreset'          => $datePreset,
            'dateFrom'            => $dateFrom,
            'dateTo'              => $dateTo,
        ]);
    }

    /**
     * Pagina en SQL los estados con registro obligatorio en `medical_reports` (`in_review`, `reported`)
     * haciendo JOIN con `studies` y consultando Orthanc en paralelo solo para la página actual.
     *
     * @return array{0: list<array<string, mixed>>, 1: bool, 2: int}
     */
    private function paginateWorklistFromReports(
        OrthancClient $orthanc,
        string $filter,
        string $scope,
        string $modalityFilter,
        string $search,
        string $dateFrom,
        string $dateTo,
        int $userId,
        bool $isSupervisor,
        ?array $scopedCenterIds,
        int $perPage,
        int $offset,
        bool $onlyWithoutCenter = false
    ): array {
        $db         = \Config\Database::connect();
        $buildQuery = static function () use ($db, $filter, $scope, $modalityFilter, $search, $dateFrom, $dateTo, $userId, $isSupervisor, $scopedCenterIds, $onlyWithoutCenter) {
            $builder = $db->table('medical_reports mr')
                ->join('studies s', 's.study_instance_uid = mr.study_instance_uid', 'left');

            if ($filter === 'in_review') {
                $builder->whereIn('mr.status', ['in_review', 'draft']);
                if (! $isSupervisor) {
                    $builder->groupStart()
                        ->where('mr.doctor_user_id', $userId)
                        ->orWhere('mr.created_by_user_id', $userId)
                        ->orWhere('mr.updated_by_user_id', $userId)
                        ->orWhere('s.assigned_doctor_id', $userId)
                        ->groupEnd();
                }
            } else {
                $builder->where('mr.status', 'reported');
            }

            if ($scope === 'mine') {
                $builder->where('s.assigned_doctor_id', $userId);
            }
            if ($onlyWithoutCenter) {
                $builder->where('s.center_id IS NULL', null, false);
            } elseif ($scopedCenterIds !== null) {
                $builder->whereIn('s.center_id', $scopedCenterIds);
            }
            if ($modalityFilter !== 'ALL') {
                $builder->where('s.modality', $modalityFilter);
            }
            if ($dateFrom !== '') {
                $dateFromDicom = str_replace('-', '', $dateFrom);
                $builder->groupStart()
                    ->where('s.study_date >=', $dateFromDicom)
                    ->orWhere('s.study_date', null)
                    ->orWhere('s.study_date', '')
                    ->groupEnd();
            }
            if ($dateTo !== '') {
                $dateToDicom = str_replace('-', '', $dateTo);
                $builder->groupStart()
                    ->where('s.study_date <=', $dateToDicom)
                    ->orWhere('s.study_date', null)
                    ->orWhere('s.study_date', '')
                    ->groupEnd();
            }
            if ($search !== '') {
                $builder->groupStart()
                    ->like('s.patient_name', $search, 'both', null, true)
                    ->orLike('s.study_description', $search, 'both', null, true)
                    ->orLike('mr.study_instance_uid', $search, 'both', null, true)
                    ->groupEnd();
            }

            return $builder;
        };

        $totalCount = (int) $buildQuery()->countAllResults();
        $pageRows   = $buildQuery()
            ->select('mr.study_instance_uid, s.orthanc_id')
            ->orderBy("CASE WHEN s.priority = 'urgent' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('mr.updated_at', 'DESC')
            ->orderBy('mr.id', 'DESC')
            ->limit($perPage + 1, $offset)
            ->get()
            ->getResultArray();

        $hasNext = count($pageRows) > $perPage;
        if ($hasNext) {
            $pageRows = array_slice($pageRows, 0, $perPage);
        }

        $items = array_map(static fn (array $r): array => [
            'uid'        => trim((string) ($r['study_instance_uid'] ?? '')),
            'orthanc_id' => trim((string) ($r['orthanc_id'] ?? '')),
        ], $pageRows);

        return [$orthanc->getStudiesBatch($items), $hasNext, $totalCount];
    }

    /**
     * Pagina en SQL el worklist cuando existe alcance local garantizado en `studies`
     * (centro asignado o `scope=mine`), filtrando también `pending` y `modality` en SQL.
     *
     * @return array{0: list<array<string, mixed>>, 1: bool, 2: int}
     */
    private function paginateWorklistFromStudies(
        OrthancClient $orthanc,
        string $filter,
        string $scope,
        string $modalityFilter,
        string $search,
        string $dateFrom,
        string $dateTo,
        int $userId,
        ?array $scopedCenterIds,
        int $perPage,
        int $offset,
        bool $onlyWithoutCenter = false
    ): array {
        $db         = \Config\Database::connect();
        $buildQuery = static function () use ($db, $filter, $scope, $modalityFilter, $search, $dateFrom, $dateTo, $userId, $scopedCenterIds, $onlyWithoutCenter) {
            $builder = $db->table('studies s');

            if ($onlyWithoutCenter) {
                $builder->where('s.center_id IS NULL', null, false);
            } elseif ($scopedCenterIds !== null) {
                $builder->whereIn('s.center_id', $scopedCenterIds);
            }
            if ($scope === 'mine') {
                $builder->where('s.assigned_doctor_id', $userId);
            }
            if ($filter === 'pending') {
                $builder->join('medical_reports mr', 'mr.study_instance_uid = s.study_instance_uid', 'left')
                    ->groupStart()
                    ->where('mr.id', null)
                    ->orWhere('mr.status', 'pending')
                    ->groupEnd();
            }
            if ($modalityFilter !== 'ALL') {
                $builder->where('s.modality', $modalityFilter);
            }
            if ($dateFrom !== '') {
                $builder->where('s.study_date >=', str_replace('-', '', $dateFrom));
            }
            if ($dateTo !== '') {
                $builder->where('s.study_date <=', str_replace('-', '', $dateTo));
            }
            if ($search !== '') {
                $builder->groupStart()
                    ->like('s.patient_name', $search, 'both', null, true)
                    ->orLike('s.study_description', $search, 'both', null, true)
                    ->orLike('s.study_instance_uid', $search, 'both', null, true)
                    ->groupEnd();
            }

            return $builder;
        };

        $totalCount = (int) $buildQuery()->countAllResults();
        $pageRows   = $buildQuery()
            ->select('s.study_instance_uid, s.orthanc_id')
            ->orderBy("CASE WHEN s.priority = 'urgent' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('s.study_date', 'DESC')
            ->orderBy('s.id', 'DESC')
            ->limit($perPage + 1, $offset)
            ->get()
            ->getResultArray();

        $hasNext = count($pageRows) > $perPage;
        if ($hasNext) {
            $pageRows = array_slice($pageRows, 0, $perPage);
        }

        $items = array_map(static fn (array $r): array => [
            'uid'        => trim((string) ($r['study_instance_uid'] ?? '')),
            'orthanc_id' => trim((string) ($r['orthanc_id'] ?? '')),
        ], $pageRows);

        return [$orthanc->getStudiesBatch($items), $hasNext, $totalCount];
    }

    /**
     * Pagina el worklist global desde Orthanc (`all` o `pending`).
     * Para `pending`, escanea por lotes y descarta los estudios ya en borrador o informados
     * hasta completar la página solicitada, evitando páginas parcialmente vacías.
     *
     * @return array{0: list<array<string, mixed>>, 1: bool, 2: ?int}
     */
    private function paginateWorklistFromOrthanc(
        OrthancClient $orthanc,
        MedicalReportModel $reportModel,
        string $filter,
        string $modalityFilter,
        string $search,
        string $dateFrom,
        string $dateTo,
        int $perPage,
        int $offset
    ): array {
        $baseQuery = [];
        if ($modalityFilter !== 'ALL') {
            $baseQuery['ModalitiesInStudy'] = $modalityFilter;
        }
        $dateRange = build_dicom_date_range($dateFrom, $dateTo);
        if ($dateRange !== null) {
            $baseQuery['StudyDate'] = $dateRange;
        }

        if ($filter !== 'pending') {
            $fetched    = $orthanc->searchStudiesPage($offset, $perPage + 1, $search, $baseQuery);
            $hasNext    = count($fetched) > $perPage;
            $studies    = $hasNext ? array_slice($fetched, 0, $perPage) : $fetched;
            $totalCount = ($search === '' && $baseQuery === []) ? $orthanc->countStudies() : null;

            return [$studies, $hasNext, $totalCount];
        }

        $needed     = $offset + $perPage + 1;
        $batchSize  = max(50, $perPage * 2);
        $maxBatches = 10;
        $cursor     = 0;
        $collected  = [];

        for ($batchNum = 0; $batchNum < $maxBatches && count($collected) < $needed; $batchNum++) {
            $batch = $orthanc->searchStudiesPage($cursor, $batchSize, $search, $baseQuery);
            if ($batch === []) {
                break;
            }

            $batchUids = [];
            foreach ($batch as $study) {
                $uid = trim((string) ($study['MainDicomTags']['StudyInstanceUID'] ?? ''));
                if ($uid !== '') {
                    $batchUids[] = $uid;
                }
            }

            $batchReports = $reportModel->mapByStudyUids($batchUids);
            foreach ($batch as $study) {
                $uid = trim((string) ($study['MainDicomTags']['StudyInstanceUID'] ?? ''));
                if ($uid === '') {
                    continue;
                }
                $status = (string) ($batchReports[$uid]['status'] ?? 'pending');
                if ($status === 'pending') {
                    $collected[] = $study;
                    if (count($collected) >= $needed) {
                        break;
                    }
                }
            }

            if (count($batch) < $batchSize) {
                break;
            }
            $cursor += count($batch);
        }

        $slice   = array_slice($collected, $offset, $perPage + 1);
        $hasNext = count($slice) > $perPage;
        $studies = $hasNext ? array_slice($slice, 0, $perPage) : $slice;

        return [$studies, $hasNext, null];
    }

    /////////////////////////////////////////////////////////////////////////////
    // Muestra la pantalla de redacción/edición de informe para un estudio.    //
    /////////////////////////////////////////////////////////////////////////////
    public function edit(string $studyUid): string|RedirectResponse
    {
        $user = auth()->user();
        if (! $user?->can('reports.review')) {
            return redirect()->to('/')->with('error', 'Sin permiso para informar.');
        }

        $study           = model(StudyModel::class)->findByStudyUid($studyUid);
        $scopedCenterIds = user_center_ids($user);
        if ($scopedCenterIds !== null && ! user_can_access_study($user, $study)) {
            return redirect()->to('/reports')->with('error', 'Sin permiso para informar estudios de otro centro.');
        }

        $report = model(MedicalReportModel::class)->findByStudyUid($studyUid);
        if (! user_can_modify_report($user, $report, $study)) {
            return redirect()->to('/studies/case/' . urlencode($studyUid))
                ->with('error', 'Este informe ya fue firmado y publicado; solo el médico firmante puede modificarlo.');
        }
        $orthanc          = new OrthancClient();
        $orthancStudyInfo = null;

        if ($study === null) {
            $item = $orthanc->findStudyByUid($studyUid);
            if ($item !== null) {
                $orthancStudyInfo = $item;
                $study = [
                    'orthanc_id'         => $item['ID'] ?? '',
                    'study_instance_uid' => $studyUid,
                    'patient_id'         => $item['PatientMainDicomTags']['PatientID'] ?? '-',
                    'patient_name'       => $item['PatientMainDicomTags']['PatientName'] ?? 'Anónimo',
                    'study_description'  => $item['MainDicomTags']['StudyDescription'] ?? 'Sin descripción',
                    'study_date'         => $item['MainDicomTags']['StudyDate'] ?? '-',
                    'patient_age'        => extract_patient_age($item, $item['MainDicomTags']['StudyDate'] ?? null),
                    'modality'           => extract_study_modality($item),
                    'priority'           => 'normal',
                ];
            }
        } else {
            $info = ! empty($study['orthanc_id']) ? $orthanc->getStudy((string) $study['orthanc_id']) : null;
            if ($info === null) {
                $info = $orthanc->findStudyByUid($studyUid);
            }
            $orthancStudyInfo    = $info;
            $study['patient_id']  = $info['PatientMainDicomTags']['PatientID'] ?? '-';
            $study['modality']    = $info !== null ? extract_study_modality($info) : extract_study_modality($study);
            if (empty($study['study_date']) && ! empty($info['MainDicomTags']['StudyDate'])) {
                $study['study_date'] = $info['MainDicomTags']['StudyDate'];
            }
            $study['patient_age'] = $info !== null ? extract_patient_age($info, (string) ($study['study_date'] ?? '')) : '-';
        }

        if ($study !== null) {
            $accession             = trim((string) ($orthancStudyInfo['MainDicomTags']['AccessionNumber'] ?? ''));
            $dicomStudyId          = trim((string) ($orthancStudyInfo['MainDicomTags']['StudyID'] ?? ''));
            $study['study_number'] = $accession !== '' ? $accession : ($dicomStudyId !== '' ? $dicomStudyId : '-');

            $centerName = '';
            if (! empty($study['center_id'])) {
                $center     = model(\App\Models\MedicalCenterModel::class)->find((int) $study['center_id']);
                $centerName = trim((string) ($center['name'] ?? ''));
            }
            if ($centerName === '') {
                $centerName = trim((string) ($orthancStudyInfo['MainDicomTags']['InstitutionName'] ?? ''));
            }
            $study['center_name'] = $centerName !== '' ? $centerName : '-';
        }

        $tplModel = model(ReportTemplateModel::class);
        $tplModel->seedDefaultsForUser((int) auth()->id());
        $templates    = $tplModel->forUser((int) auth()->id());
        $attachments  = model(StudyAttachmentModel::class)->forStudy($studyUid);
        $keyImages    = model(ReportKeyImageModel::class)->forStudy($studyUid);
        $priorStudies = (new \App\Libraries\PriorStudiesService())->findForStudy(
            $orthanc,
            (string) ($study['patient_id'] ?? ''),
            $studyUid,
            $scopedCenterIds === null,
            true,
            (int) auth()->id(),
            15,
            $scopedCenterIds
        );

        $assignedDoctor = ! empty($study['assigned_doctor_id'])
            ? auth()->getProvider()->findById((int) $study['assigned_doctor_id'])
            : null;

        return view('reports/edit', [
            'title'          => 'Redactar Informe Médico | PACSLine',
            'studyUid'       => $studyUid,
            'study'          => $study,
            'report'         => $report,
            'templates'      => $templates,
            'attachments'    => $attachments,
            'keyImages'      => $keyImages,
            'priorStudies'   => $priorStudies,
            'canSignReport'  => user_can_sign_report($user, $study),
            'assignedDoctor' => $assignedDoctor,
            'aiEnabled'      => (new AiAssistantService())->isAvailable(),
        ]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Guarda o finaliza el informe médico y notifica al paciente si procede.  //
    /////////////////////////////////////////////////////////////////////////////
    public function save(string $studyUid): RedirectResponse
    {
        $user = auth()->user();
        if (! $user?->can('reports.review')) {
            return redirect()->to('/')->with('error', 'Sin permiso para guardar informes.');
        }

        $localStudy = model(StudyModel::class)->findByStudyUid($studyUid);
        if (user_center_id($user) !== null && ! user_can_access_study($user, $localStudy)) {
            return redirect()->to('/reports')->with('error', 'Sin permiso para guardar informes de otro centro.');
        }

        $rules = [
            'clinical_history' => [
                'label' => 'Antecedentes clínicos',
                'rules' => 'permit_empty|max_length[5000]',
            ],
            'findings' => [
                'label' => 'Hallazgos',
                'rules' => 'required|min_length[5]|max_length[20000]',
            ],
            'impression' => [
                'label' => 'Conclusión',
                'rules' => 'permit_empty|max_length[10000]',
            ],
            'action_type' => [
                'label' => 'Acción',
                'rules' => 'required|in_list[draft,publish]',
            ],
        ];

        if (! $this->validateData($this->request->getPost(), $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data            = $this->validator->getValidated();
        $clinicalHistory = sanitize_report_html($data['clinical_history'] ?? '');
        $findings        = sanitize_report_html($data['findings']);
        $impression      = sanitize_report_html($data['impression']);

        if (mb_strlen(report_plain_text($findings)) < 5) {
            return redirect()->back()->withInput()->with('errors', ['findings' => 'El campo Hallazgos debe tener al menos 5 caracteres.']);
        }
        $impressionPlain = report_plain_text($impression);
        if ($impressionPlain !== '' && mb_strlen($impressionPlain) < 3) {
            return redirect()->back()->withInput()->with('errors', ['impression' => 'La Conclusión debe tener al menos 3 caracteres.']);
        }

        $isPublish   = $data['action_type'] === 'publish';
        $status      = $isPublish ? 'reported' : 'in_review';
        $reportModel = model(MedicalReportModel::class);
        $existing    = $reportModel->findByStudyUid($studyUid);

        if (! user_can_modify_report($user, $existing, $localStudy)) {
            return redirect()->to('/studies/case/' . urlencode($studyUid))
                ->with('error', 'Este informe ya fue firmado y publicado; solo el médico firmante puede modificarlo.');
        }

        if ($isPublish && ! user_can_sign_report($user, $localStudy)) {
            return redirect()->back()->withInput()
                ->with('error', 'Solo el médico asignado (con rol Médico) puede firmar y publicar el informe. Puedes guardarlo como borrador.');
        }

        $payload = [
            'study_instance_uid' => $studyUid,
            'doctor_user_id'     => $isPublish ? (int) auth()->id() : null,
            'created_by_user_id' => $existing['created_by_user_id'] ?? (int) auth()->id(),
            'updated_by_user_id' => (int) auth()->id(),
            'status'             => $status,
            'clinical_history'   => report_plain_text($clinicalHistory) !== '' ? $clinicalHistory : '',
            'findings'           => $findings,
            'impression'         => $impression,
            'reported_at'        => $isPublish ? date('Y-m-d H:i:s') : ($existing['reported_at'] ?? null),
        ];

        if ($existing !== null) {
            $reportModel->update((int) $existing['id'], $payload);
        } else {
            $reportModel->insert($payload);
        }

        AuditLogModel::record(
            $isPublish ? 'report.published' : 'report.saved',
            $studyUid,
            null,
            $isPublish ? 'Informe médico firmado y publicado' : 'Borrador guardado (pendiente de firma médica)',
            $this->request
        );

        if ($isPublish) {
            $study = model(StudyModel::class)->findByStudyUid($studyUid);
            (new NotificationService())->sendReportPublishedEmail($studyUid, $study, $payload);

            if ((bool) service('settings')->get('Pacs.attachReportPdf')) {
                try {
                    $orthanc        = new OrthancClient();
                    $orthancStudyId = trim((string) ($study['orthanc_id'] ?? ''));
                    if ($orthancStudyId === '') {
                        $found          = $orthanc->findStudyByUid($studyUid);
                        $orthancStudyId = trim((string) ($found['ID'] ?? ''));
                    }

                    if ($orthancStudyId !== '') {
                        $pdfBytes = (new ReportPdfService())->renderBytes($studyUid, $study, $payload);
                        $attach   = $orthanc->attachEncapsulatedPdf($orthancStudyId, $pdfBytes, 'Informe_Medico_DICOM');
                        if ($attach['ok']) {
                            AuditLogModel::record(
                                'report.dicom_pdf_attached',
                                $studyUid,
                                null,
                                'Informe PDF encapsulado en DICOM adjuntado al estudio',
                                $this->request
                            );
                        } else {
                            log_message('error', 'No se pudo encapsular el informe PDF en DICOM para ' . $studyUid . ': ' . ($attach['error'] ?? 'error desconocido'));
                        }
                    }
                } catch (\Throwable $e) {
                    log_message('error', 'Excepción al encapsular el informe PDF en DICOM para ' . $studyUid . ': ' . $e->getMessage());
                }
            }
        }

        $msg    = $isPublish ? 'Informe publicado.' : 'Borrador guardado.';
        $target = $isPublish ? '/reports' : '/reports/edit/' . urlencode($studyUid);

        return redirect()->to($target)->with('message', $msg);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Genera y descarga el informe médico en formato PDF con membrete.        //
    /////////////////////////////////////////////////////////////////////////////
    public function pdf(string $studyUid): ResponseInterface|RedirectResponse
    {
        $user = auth()->user();
        if ($user === null) {
            return redirect()->to('/login');
        }

        $study  = model(StudyModel::class)->findByStudyUid($studyUid);
        $report = model(MedicalReportModel::class)->findByStudyUid($studyUid);

        $canReview = $user->can('reports.review');
        if (! user_can_access_study($user, $study)) {
            return redirect()->to('/studies')->with('error', 'Sin permiso para descargar.');
        }

        if ($report === null || (! $canReview && $report['status'] !== 'reported')) {
            return redirect()->to('/studies')->with('error', 'Informe aún no publicado.');
        }

        $pdfBytes = (new ReportPdfService())->renderBytes($studyUid, $study, $report);

        AuditLogModel::record('report.pdf_downloaded', $studyUid, null, 'Descarga de informe PDF', $this->request);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="informe-' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $studyUid) . '.pdf"')
            ->setBody($pdfBytes);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Genera una vista previa PDF con el contenido actual del editor sin      //
    // guardar cambios en base de datos.                                       //
    /////////////////////////////////////////////////////////////////////////////
    public function preview(string $studyUid): ResponseInterface
    {
        $user = auth()->user();
        if ($user === null || ! $user->can('reports.review')) {
            return $this->response
                ->setStatusCode(403)
                ->setHeader('X-CSRF-Hash', csrf_hash())
                ->setJSON(['error' => 'Sin permiso para previsualizar informes.', 'csrf_hash' => csrf_hash()]);
        }

        $study  = model(StudyModel::class)->findByStudyUid($studyUid);
        $report = model(MedicalReportModel::class)->findByStudyUid($studyUid);

        if (user_center_id($user) !== null && ! user_can_access_study($user, $study)) {
            return $this->response
                ->setStatusCode(403)
                ->setHeader('X-CSRF-Hash', csrf_hash())
                ->setJSON(['error' => 'Sin permiso para previsualizar informes de otro centro.', 'csrf_hash' => csrf_hash()]);
        }

        $clinicalHistory = sanitize_report_html((string) ($this->request->getPost('clinical_history') ?? ''));
        $findings        = sanitize_report_html((string) ($this->request->getPost('findings') ?? ''));
        $impression      = sanitize_report_html((string) ($this->request->getPost('impression') ?? ''));
        $clinicalPlain   = report_plain_text($clinicalHistory);

        if (mb_strlen(report_plain_text($findings)) < 5 && mb_strlen(report_plain_text($impression)) < 3 && $clinicalPlain === '') {
            return $this->response
                ->setStatusCode(422)
                ->setHeader('X-CSRF-Hash', csrf_hash())
                ->setJSON(['error' => 'Escribe algo de contenido en el informe para generar la vista previa.', 'csrf_hash' => csrf_hash()]);
        }

        $previewReport = [
            'study_instance_uid' => $studyUid,
            'doctor_user_id'     => $report['doctor_user_id'] ?? null,
            'created_by_user_id' => $report['created_by_user_id'] ?? (int) $user->id,
            'updated_by_user_id' => (int) $user->id,
            'status'             => ($report['status'] ?? '') === 'reported' ? 'reported' : 'in_review',
            'clinical_history'   => $clinicalPlain !== '' ? $clinicalHistory : '',
            'findings'           => $findings,
            'impression'         => $impression,
            'reported_at'        => $report['reported_at'] ?? null,
            'updated_at'         => date('Y-m-d H:i:s'),
        ];

        $pdfBytes = (new ReportPdfService())->renderBytes($studyUid, $study, $previewReport);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="vista-previa-' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $studyUid) . '.pdf"')
            ->setHeader('X-CSRF-Hash', csrf_hash())
            ->setBody($pdfBytes);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Elimina un informe médico (administrador o autor/médico autorizado).    //
    /////////////////////////////////////////////////////////////////////////////
    public function delete(string $studyUid): RedirectResponse
    {
        $user = auth()->user();
        if ($user === null) {
            return redirect()->to('/login');
        }

        $reportModel = model(MedicalReportModel::class);
        $report      = $reportModel->findByStudyUid($studyUid);
        if ($report === null) {
            return redirect()->to('/reports')->with('error', 'Informe no encontrado.');
        }

        $study = model(StudyModel::class)->findByStudyUid($studyUid);
        if (! user_can_delete_report($user, $report, $study)) {
            return redirect()->to('/reports')->with('error', 'Sin permiso para eliminar este informe.');
        }

        $reportModel->delete((int) $report['id']);
        model(ReportKeyImageModel::class)->deleteAllForStudy($studyUid);

        // Eliminar también la copia PDF encapsulada por PACSLine en Orthanc para no dejar duplicados huérfanos
        try {
            $orthanc        = new OrthancClient();
            $orthancStudyId = trim((string) ($study['orthanc_id'] ?? ''));
            if ($orthancStudyId === '') {
                $found          = $orthanc->findStudyByUid($studyUid);
                $orthancStudyId = trim((string) ($found['ID'] ?? ''));
            }
            if ($orthancStudyId !== '') {
                $orthanc->deletePacsLineEncapsulatedPdfs($orthancStudyId);
            }
        } catch (\Throwable $e) {
            log_message('error', 'No se pudo eliminar el informe PDF encapsulado en DICOM para ' . $studyUid . ': ' . $e->getMessage());
        }

        AuditLogModel::record(
            'report.deleted',
            $studyUid,
            null,
            'Informe médico eliminado',
            $this->request
        );

        $target = $this->request->getPost('return_to') === 'case'
            ? '/studies/case/' . urlencode($studyUid)
            : '/reports';

        return redirect()->to($target)->with('message', 'Informe eliminado.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Transcribe audio de dictado médico usando el servicio Whisper local.    //
    /////////////////////////////////////////////////////////////////////////////
    public function transcribe(): ResponseInterface
    {
        if (! auth()->user()?->can('reports.review')) {
            return $this->response->setStatusCode(403)->setJSON([
                'error'     => 'Sin permiso para transcribir informes.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $file = $this->request->getFile('audio');
        if ($file === null || ! $file->isValid() || $file->getSize() <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'error'     => 'No se recibió un archivo de audio válido.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($file->getSize() > 15 * 1024 * 1024) {
            return $this->response->setStatusCode(413)->setJSON([
                'error'     => 'El audio supera el límite de 15 MB.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $whisperBase = rtrim((string) (env('WHISPER_URL') ?: 'http://whisper:8000'), '/');
        $mimeType    = $file->getMimeType() ?: 'audio/webm';
        $origName    = $file->getClientName() ?: 'dictado.webm';

        $ch = curl_init($whisperBase . '/transcribe');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_POSTFIELDS     => [
                'file'     => new \CURLFile($file->getTempName(), $mimeType, $origName),
                'language' => 'es',
            ],
        ]);

        $raw      = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $httpCode < 200 || $httpCode >= 300) {
            $detail = $curlErr !== '' ? $curlErr : ('HTTP ' . $httpCode);
            return $this->response->setStatusCode(502)->setJSON([
                'error'     => 'No se pudo transcribir con Whisper local (' . $detail . ').',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $decoded = json_decode($raw, true);
        $text    = is_array($decoded) ? trim((string) ($decoded['text'] ?? '')) : '';

        return $this->response->setJSON([
            'text'      => $text,
            'csrf_hash' => csrf_hash(),
        ]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Asistente IA: genera conclusión, ordena el informe o resume al paciente.//
    /////////////////////////////////////////////////////////////////////////////
    public function aiAssist(): ResponseInterface
    {
        if (! auth()->user()?->can('reports.review')) {
            return $this->response->setStatusCode(403)->setJSON([
                'error'     => 'Sin permiso para usar el asistente de IA.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        @set_time_limit(130);

        $action = trim((string) $this->request->getPost('action'));
        $res    = (new AiAssistantService())->assist($action, [
            'modality'          => (string) $this->request->getPost('modality'),
            'study_description' => (string) $this->request->getPost('study_description'),
            'clinical_history'  => (string) $this->request->getPost('clinical_history'),
            'findings'          => (string) $this->request->getPost('findings'),
        ]);

        if (! $res['ok']) {
            return $this->response->setStatusCode(422)->setJSON([
                'error'     => $res['error'] ?? 'No se pudo procesar la solicitud de IA.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        return $this->response->setJSON([
            'text'      => $res['text'] ?? '',
            'csrf_hash' => csrf_hash(),
        ]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Importa texto de un PDF (DICOM encapsulado o adjunto) al borrador.      //
    /////////////////////////////////////////////////////////////////////////////
    public function importPdf(string $studyUid): RedirectResponse
    {
        $user = auth()->user();
        if (! $user?->can('reports.review')) {
            return redirect()->to('/studies/case/' . urlencode($studyUid))
                ->with('error', 'Sin permiso para importar informes.');
        }

        $study          = model(StudyModel::class)->findByStudyUid($studyUid);
        $scopedCenterId = user_center_id($user);
        if ($scopedCenterId !== null && ! user_can_access_study($user, $study)) {
            return redirect()->to('/studies')->with('error', 'Sin permiso para acceder a este estudio.');
        }

        $reportModel = model(MedicalReportModel::class);
        $existing    = $reportModel->findByStudyUid($studyUid);
        if (! user_can_modify_report($user, $existing, $study)) {
            return redirect()->to('/studies/case/' . urlencode($studyUid))
                ->with('error', 'Este informe ya fue firmado y publicado; solo el médico firmante puede modificarlo.');
        }

        $source   = trim((string) ($this->request->getPost('source') ?? ''));
        $pdfBytes = null;
        $docLabel = 'PDF';

        if ($source === 'dicom') {
            $instanceId = trim((string) ($this->request->getPost('instance_id') ?? ''));
            if ($instanceId === '') {
                return redirect()->to('/studies/case/' . urlencode($studyUid))
                    ->with('error', 'Documento DICOM no especificado.');
            }

            $orthanc   = new OrthancClient();
            $studyInfo = ! empty($study['orthanc_id']) ? $orthanc->getStudy((string) $study['orthanc_id']) : null;
            if ($studyInfo === null) {
                $studyInfo = $orthanc->findStudyByUid($studyUid);
            }
            if ($studyInfo === null) {
                return redirect()->to('/studies/case/' . urlencode($studyUid))
                    ->with('error', 'Estudio no encontrado en Orthanc.');
            }

            $validDoc = null;
            foreach ($orthanc->findStudyDicomDocuments($studyInfo) as $doc) {
                if ((string) ($doc['instance_id'] ?? '') === $instanceId) {
                    $validDoc = $doc;
                    break;
                }
            }
            if ($validDoc === null) {
                return redirect()->to('/studies/case/' . urlencode($studyUid))
                    ->with('error', 'El PDF indicado no pertenece a este estudio.');
            }

            $pdfBytes = $orthanc->getInstancePdf($instanceId);
            $docLabel = (string) ($validDoc['title'] ?? 'Informe_DICOM.pdf');
        } elseif ($source === 'attachment') {
            $attId = (int) ($this->request->getPost('attachment_id') ?? 0);
            $att   = $attId > 0 ? model(StudyAttachmentModel::class)->find($attId) : null;
            if ($att === null || (string) ($att['study_instance_uid'] ?? '') !== $studyUid) {
                return redirect()->to('/studies/case/' . urlencode($studyUid))
                    ->with('error', 'Adjunto PDF no encontrado en este estudio.');
            }

            $ext  = strtolower((string) pathinfo((string) ($att['original_name'] ?? ''), PATHINFO_EXTENSION));
            $mime = strtolower((string) ($att['mime_type'] ?? ''));
            if ($ext !== 'pdf' && $mime !== 'application/pdf') {
                return redirect()->to('/studies/case/' . urlencode($studyUid))
                    ->with('error', 'Solo se pueden importar archivos PDF.');
            }

            $path = WRITEPATH . 'uploads/attachments/' . basename((string) $att['stored_name']);
            if (! is_file($path)) {
                return redirect()->to('/studies/case/' . urlencode($studyUid))
                    ->with('error', 'El archivo PDF no está disponible en disco.');
            }

            $pdfBytes = @file_get_contents($path) ?: null;
            $docLabel = (string) ($att['original_name'] ?? 'Adjunto.pdf');
        } else {
            return redirect()->to('/studies/case/' . urlencode($studyUid))
                ->with('error', 'Origen de importación no válido.');
        }

        if ($pdfBytes === null || $pdfBytes === '') {
            return redirect()->to('/studies/case/' . urlencode($studyUid))
                ->with('error', 'No se pudo leer el contenido del archivo PDF.');
        }

        try {
            $parser  = new \Smalot\PdfParser\Parser();
            $pdf     = $parser->parseContent($pdfBytes);
            $rawText = trim((string) $pdf->getText());
        } catch (\Throwable $e) {
            return redirect()->to('/studies/case/' . urlencode($studyUid))
                ->with('error', 'No se pudo extraer texto del PDF (' . $e->getMessage() . ').');
        }

        $rawText = str_replace(["\r\n", "\r"], "\n", $rawText);
        $rawText = (string) preg_replace("/\n{3,}/", "\n\n", $rawText);
        $lines   = array_values(array_filter(array_map('trim', explode("\n", $rawText)), static fn (string $l): bool => $l !== ''));

        if ($lines === []) {
            return redirect()->to('/studies/case/' . urlencode($studyUid))
                ->with('error', 'El PDF no contiene texto seleccionable (puede ser un documento escaneado como imagen).');
        }

        $parsed           = $this->parseImportedPdfSections($lines);
        $clinicalFallback = $existing['clinical_history'] ?? ($study['clinical_notes'] ?? '');
        $clinicalHtml     = $parsed['clinical_history'] !== ''
            ? sanitize_report_html($parsed['clinical_history'])
            : (string) $clinicalFallback;
        $findingsHtml     = sanitize_report_html($parsed['findings']);
        $impressionHtml   = sanitize_report_html($parsed['impression']);

        $payload = [
            'study_instance_uid' => $studyUid,
            'doctor_user_id'     => $existing['doctor_user_id'] ?? null,
            'created_by_user_id' => $existing['created_by_user_id'] ?? (int) auth()->id(),
            'updated_by_user_id' => (int) auth()->id(),
            'status'             => ($existing !== null && ($existing['status'] ?? '') === 'reported') ? 'reported' : 'in_review',
            'clinical_history'   => $clinicalHtml,
            'findings'           => $findingsHtml,
            'impression'         => $impressionHtml,
            'reported_at'        => $existing['reported_at'] ?? null,
        ];

        if ($existing !== null) {
            $reportModel->update((int) $existing['id'], $payload);
        } else {
            $reportModel->insert($payload);
        }

        AuditLogModel::record(
            'report.imported_pdf',
            $studyUid,
            null,
            'Texto importado al informe desde PDF: ' . $docLabel,
            $this->request
        );

        return redirect()->to('/reports/edit/' . urlencode($studyUid))
            ->with('message', 'Texto importado desde "' . $docLabel . '". Revísalo antes de guardar o publicar.');
    }

    /**
     * Detecta encabezados clínicos habituales en texto extraído de un PDF
     * (Antecedentes/Motivo, Hallazgos/Descripción, Conclusión/Impresión) y lo reparte en secciones HTML.
     *
     * @param list<string> $lines
     * @return array{clinical_history: string, findings: string, impression: string}
     */
    private function parseImportedPdfSections(array $lines): array
    {
        $sections = [
            'clinical_history' => [],
            'findings'         => [],
            'impression'       => [],
        ];
        $patterns = [
            'clinical_history' => '/^(antecedentes(\s+cl[ií]nicos)?|motivo(\s+de\s+consulta|\s+cl[ií]nico)?|historia\s+cl[ií]nica|indicaci[oó]n(\s+cl[ií]nica)?|datos\s+cl[ií]nicos)\s*[:\-]?\s*(.*)$/iu',
            'findings'         => '/^(hallazgos(\s+radiol[oó]gicos)?|descripci[oó]n(\s+del\s+estudio)?|t[eé]cnica\s+y\s+hallazgos|resultado(s)?)\s*[:\-]?\s*(.*)$/iu',
            'impression'       => '/^(conclusi[oó]n(es)?|impresi[oó]n(\s+diagn[oó]stica)?|juicio\s+(cl[ií]nico|diagn[oó]stico)|diagn[oó]stico(\s+final)?|opini[oó]n|resumen\s+diagn[oó]stico)\s*[:\-]?\s*(.*)$/iu',
        ];

        $current        = 'findings';
        $detectedHeader = false;

        foreach ($lines as $line) {
            $matchedSection = null;
            $remainder      = '';

            foreach ($patterns as $key => $regex) {
                if (preg_match($regex, $line, $m) === 1) {
                    // Evitar falsos positivos en frases largas que solo empiezan por la palabra sin ":"
                    $hasColon  = str_contains($line, ':') || str_contains($line, '-');
                    $restText  = trim((string) end($m));
                    if ($restText === '' || $hasColon) {
                        $matchedSection = $key;
                        $remainder      = $restText;
                        break;
                    }
                }
            }

            if ($matchedSection !== null) {
                $current        = $matchedSection;
                $detectedHeader = true;
                if ($remainder !== '') {
                    $sections[$current][] = $remainder;
                }
                continue;
            }

            $sections[$current][] = $line;
        }

        $toParagraphs = static fn (array $items): string => implode('', array_map(
            static fn (string $l): string => '<p>' . esc($l) . '</p>',
            $items
        ));

        $clinicalHtml   = $toParagraphs($sections['clinical_history']);
        $findingsBody   = $toParagraphs($sections['findings']);
        $impressionBody = $toParagraphs($sections['impression']);

        // Si no hubo texto en Hallazgos (p. ej. PDF solo con Conclusión), volcar todo en Hallazgos para no bloquear el guardado
        if ($findingsBody === '') {
            return [
                'clinical_history' => '',
                'findings'         => $toParagraphs($lines),
                'impression'       => '',
            ];
        }

        $findingsHtml = ($detectedHeader && $impressionBody !== '')
            ? '<h3>Hallazgos</h3>' . $findingsBody
            : $findingsBody;
        $impressionHtml = $impressionBody !== ''
            ? '<h3>Conclusión / Impresión Diagnóstica</h3>' . $impressionBody
            : '';

        return [
            'clinical_history' => $clinicalHtml,
            'findings'         => $findingsHtml,
            'impression'       => $impressionHtml,
        ];
    }

    /////////////////////////////////////////////////////////////////////////////
    // Sube o pega una imagen clave (máx. 4 por estudio) y la optimiza con GD. //
    /////////////////////////////////////////////////////////////////////////////
    public function uploadKeyImage(string $studyUid): ResponseInterface
    {
        $user = auth()->user();
        if ($user === null || ! $user->can('reports.review')) {
            return $this->jsonWithCsrf(['error' => 'Sin permiso para añadir imágenes clave.'], 403);
        }

        $study  = model(StudyModel::class)->findByStudyUid($studyUid);
        $report = model(MedicalReportModel::class)->findByStudyUid($studyUid);
        if (user_center_id($user) !== null && ! user_can_access_study($user, $study)) {
            return $this->jsonWithCsrf(['error' => 'Sin permiso para estudios de otro centro.'], 403);
        }
        if (! user_can_modify_report($user, $report, $study)) {
            return $this->jsonWithCsrf(['error' => 'Este informe ya fue firmado; solo el médico firmante puede modificarlo.'], 403);
        }

        $keyImgModel = model(ReportKeyImageModel::class);
        if ($keyImgModel->countForStudy($studyUid) >= ReportKeyImageModel::MAX_PER_STUDY) {
            return $this->jsonWithCsrf([
                'error' => 'Máximo ' . ReportKeyImageModel::MAX_PER_STUDY . ' imágenes clave por informe.',
            ], 422);
        }

        $file = $this->request->getFile('image');
        if ($file === null || ! $file->isValid()) {
            return $this->jsonWithCsrf(['error' => 'No se recibió una imagen válida.'], 422);
        }
        if ($file->getSize() > 10 * 1024 * 1024) {
            return $this->jsonWithCsrf(['error' => 'La imagen supera el tamaño máximo permitido (10 MB).'], 422);
        }

        $rawBytes = @file_get_contents($file->getTempName());
        if ($rawBytes === false || $rawBytes === '') {
            return $this->jsonWithCsrf(['error' => 'No se pudo leer la imagen subida.'], 422);
        }

        $finfo    = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = (string) $finfo->buffer($rawBytes);
        $allowed  = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (! in_array($realMime, $allowed, true)) {
            return $this->jsonWithCsrf(['error' => 'Formato no permitido. Usa PNG, JPG o WEBP.'], 422);
        }

        $yearMonth   = date('Y') . '/' . date('m');
        $studyFolder = substr(hash('sha256', $studyUid), 0, 12);
        $relDir      = $yearMonth . '/' . $studyFolder;
        $absDir      = ReportKeyImageModel::baseDir() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDir);

        if (! is_dir($absDir) && ! @mkdir($absDir, 0775, true) && ! is_dir($absDir)) {
            return $this->jsonWithCsrf(['error' => 'No se pudo crear la carpeta de imágenes clave.'], 500);
        }

        $filename    = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.jpg';
        $absPath     = $absDir . DIRECTORY_SEPARATOR . $filename;
        $storedPath  = $relDir . '/' . $filename;
        $finalMime   = 'image/jpeg';
        $savedSize   = $this->optimizeKeyImage($rawBytes, $absPath);

        if ($savedSize === null) {
            return $this->jsonWithCsrf(['error' => 'La imagen no es válida o está dañada (no se pudo procesar).'], 422);
        }

        $caption   = mb_substr(trim((string) ($this->request->getPost('caption') ?? '')), 0, 255);
        $sortOrder = $keyImgModel->nextSortOrder($studyUid);

        $insertId = $keyImgModel->insert([
            'study_instance_uid'  => $studyUid,
            'uploaded_by_user_id' => (int) $user->id,
            'stored_path'         => $storedPath,
            'caption'             => $caption !== '' ? $caption : null,
            'sort_order'          => $sortOrder,
            'mime_type'           => $finalMime,
            'file_size'           => $savedSize,
            'created_at'          => date('Y-m-d H:i:s'),
        ], true);

        return $this->jsonWithCsrf([
            'image' => [
                'id'         => (int) $insertId,
                'url'        => base_url('reports/key-images/' . (int) $insertId),
                'caption'    => $caption,
                'sort_order' => $sortOrder,
                'file_size'  => $savedSize,
            ],
        ]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Actualiza el pie de figura de una imagen clave.                         //
    /////////////////////////////////////////////////////////////////////////////
    public function updateKeyImageCaption(int $imageId): ResponseInterface
    {
        $user = auth()->user();
        if ($user === null || ! $user->can('reports.review')) {
            return $this->jsonWithCsrf(['error' => 'Sin permiso.'], 403);
        }

        $keyImgModel = model(ReportKeyImageModel::class);
        $row         = $keyImgModel->find($imageId);
        if ($row === null) {
            return $this->jsonWithCsrf(['error' => 'Imagen no encontrada.'], 404);
        }

        $studyUid = (string) $row['study_instance_uid'];
        $study    = model(StudyModel::class)->findByStudyUid($studyUid);
        $report   = model(MedicalReportModel::class)->findByStudyUid($studyUid);
        if (user_center_id($user) !== null && ! user_can_access_study($user, $study)) {
            return $this->jsonWithCsrf(['error' => 'Sin permiso.'], 403);
        }
        if (! user_can_modify_report($user, $report, $study)) {
            return $this->jsonWithCsrf(['error' => 'No puedes modificar un informe firmado por otro médico.'], 403);
        }

        $caption = mb_substr(trim((string) ($this->request->getPost('caption') ?? '')), 0, 255);
        $keyImgModel->update($imageId, [
            'caption' => $caption !== '' ? $caption : null,
        ]);

        return $this->jsonWithCsrf(['ok' => true, 'caption' => $caption]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Reordena las imágenes clave de un estudio según lista de IDs.           //
    /////////////////////////////////////////////////////////////////////////////
    public function reorderKeyImages(string $studyUid): ResponseInterface
    {
        $user = auth()->user();
        if ($user === null || ! $user->can('reports.review')) {
            return $this->jsonWithCsrf(['error' => 'Sin permiso.'], 403);
        }

        $study  = model(StudyModel::class)->findByStudyUid($studyUid);
        $report = model(MedicalReportModel::class)->findByStudyUid($studyUid);
        if (user_center_id($user) !== null && ! user_can_access_study($user, $study)) {
            return $this->jsonWithCsrf(['error' => 'Sin permiso.'], 403);
        }
        if (! user_can_modify_report($user, $report, $study)) {
            return $this->jsonWithCsrf(['error' => 'No puedes modificar un informe firmado por otro médico.'], 403);
        }

        $orderRaw = (string) ($this->request->getPost('order') ?? '');
        $ids      = array_values(array_filter(array_map('intval', explode(',', $orderRaw)), static fn (int $v): bool => $v > 0));
        if ($ids === []) {
            return $this->jsonWithCsrf(['error' => 'Orden inválido.'], 422);
        }

        $keyImgModel = model(ReportKeyImageModel::class);
        $existing    = $keyImgModel->forStudy($studyUid);
        $validIds    = array_map(static fn (array $r): int => (int) $r['id'], $existing);

        $pos = 1;
        foreach ($ids as $id) {
            if (in_array($id, $validIds, true)) {
                $keyImgModel->update($id, ['sort_order' => $pos]);
                $pos++;
            }
        }

        return $this->jsonWithCsrf(['ok' => true]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Elimina una imagen clave (BD + archivo en disco + carpeta si vacía).    //
    /////////////////////////////////////////////////////////////////////////////
    public function deleteKeyImage(int $imageId): ResponseInterface
    {
        $user = auth()->user();
        if ($user === null || ! $user->can('reports.review')) {
            return $this->jsonWithCsrf(['error' => 'Sin permiso.'], 403);
        }

        $keyImgModel = model(ReportKeyImageModel::class);
        $row         = $keyImgModel->find($imageId);
        if ($row === null) {
            return $this->jsonWithCsrf(['error' => 'Imagen no encontrada.'], 404);
        }

        $studyUid = (string) $row['study_instance_uid'];
        $study    = model(StudyModel::class)->findByStudyUid($studyUid);
        $report   = model(MedicalReportModel::class)->findByStudyUid($studyUid);
        if (user_center_id($user) !== null && ! user_can_access_study($user, $study)) {
            return $this->jsonWithCsrf(['error' => 'Sin permiso.'], 403);
        }
        if (! user_can_modify_report($user, $report, $study)) {
            return $this->jsonWithCsrf(['error' => 'No puedes modificar un informe firmado por otro médico.'], 403);
        }

        $keyImgModel->deleteImageAndFile($row);

        return $this->jsonWithCsrf(['ok' => true]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Sirve una imagen clave de forma autenticada para las miniaturas del UI. //
    /////////////////////////////////////////////////////////////////////////////
    public function serveKeyImage(int $imageId): ResponseInterface
    {
        $user = auth()->user();
        if ($user === null) {
            return $this->response->setStatusCode(403);
        }

        $row = model(ReportKeyImageModel::class)->find($imageId);
        if ($row === null) {
            return $this->response->setStatusCode(404);
        }

        $study = model(StudyModel::class)->findByStudyUid((string) $row['study_instance_uid']);
        if (! user_can_access_study($user, $study)) {
            return $this->response->setStatusCode(403);
        }

        if (! $user->can('reports.review')) {
            $report = model(MedicalReportModel::class)->findByStudyUid((string) $row['study_instance_uid']);
            if ($report === null || ($report['status'] ?? '') !== 'reported') {
                return $this->response->setStatusCode(403);
            }
        }

        $absPath = ReportKeyImageModel::resolveAbsolutePath((string) ($row['stored_path'] ?? ''));
        if ($absPath === null) {
            return $this->response->setStatusCode(404);
        }

        $bytes = @file_get_contents($absPath);
        if ($bytes === false) {
            return $this->response->setStatusCode(404);
        }

        return $this->response
            ->setHeader('Content-Type', (string) ($row['mime_type'] ?: 'image/jpeg'))
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, max-age=3600')
            ->setBody($bytes);
    }

    /**
     * Redimensiona y comprime una imagen clave a JPEG compacto (máx. 720×540 px) con PHP GD.
     */
    private function optimizeKeyImage(string $rawBytes, string $targetPath): ?int
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $src = @imagecreatefromstring($rawBytes);
        if ($src === false) {
            return null;
        }

        $origW = imagesx($src);
        $origH = imagesy($src);
        if ($origW <= 0 || $origH <= 0) {
            imagedestroy($src);
            return null;
        }

        $maxW  = 720;
        $maxH  = 540;
        $ratio = min(1.0, $maxW / $origW, $maxH / $origH);
        $newW  = max(1, (int) round($origW * $ratio));
        $newH  = max(1, (int) round($origH * $ratio));

        $dst = imagecreatetruecolor($newW, $newH);
        if ($dst === false) {
            imagedestroy($src);
            return null;
        }

        // Fondo oscuro neutro por si la captura PNG tiene transparencia
        $bg = imagecolorallocate($dst, 15, 23, 42);
        imagefill($dst, 0, 0, $bg);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

        $ok = @imagejpeg($dst, $targetPath, 84);
        imagedestroy($dst);
        imagedestroy($src);

        if (! $ok || ! is_file($targetPath)) {
            return null;
        }

        return (int) filesize($targetPath);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function jsonWithCsrf(array $payload, int $status = 200): ResponseInterface
    {
        $hash                 = csrf_hash();
        $payload['csrf_hash'] = $hash;

        return $this->response
            ->setStatusCode($status)
            ->setHeader('X-CSRF-Hash', $hash)
            ->setJSON($payload);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\NotificationService;
use App\Libraries\StripeService;
use App\Models\AuditLogModel;
use App\Models\MedicalReportModel;
use App\Models\PacsUserModel;
use App\Models\PatientAccessLinkModel;
use App\Models\SecondOpinionRequestModel;
use App\Models\SecondOpinionTariffModel;
use App\Models\StudyModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Bandeja interna y gestión de tarifas del Portal de Solicitudes Online de Informes.
 */
class SecondOpinionController extends BaseController
{
    /////////////////////////////////////////////////////////////////////////////
    // Bandeja de solicitudes online con filtros y métricas rápidas.           //
    /////////////////////////////////////////////////////////////////////////////
    public function index(): string|RedirectResponse
    {
        if (! auth()->user()?->can('second_opinion.view') && ! auth()->user()?->can('second_opinion.manage')) {
            return redirect()->to('/')->with('error', 'Sin permiso para consultar solicitudes online.');
        }

        $status = trim((string) ($this->request->getGet('status') ?? 'all'));
        $q      = trim((string) ($this->request->getGet('q') ?? ''));

        $model   = model(SecondOpinionRequestModel::class);
        $builder = $model->orderBy('created_at', 'DESC');

        if ($status !== '' && $status !== 'all') {
            $builder->where('status', $status);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('tracking_code', $q)
                ->orLike('patient_name', $q)
                ->orLike('requester_name', $q)
                ->orLike('requester_email', $q)
                ->orLike('patient_document', $q)
                ->groupEnd();
        }

        $requests = $builder->paginate(25);
        $pager    = $model->pager;

        // Contadores rápidos por estado
        $db         = db_connect();
        $countRows  = $db->table('second_opinion_requests')
            ->select('status, COUNT(*) as total')
            ->groupBy('status')
            ->get()
            ->getResultArray();

        $counts = [
            'pending_review'       => 0,
            'paid_awaiting_upload' => 0,
            'assigned'             => 0,
            'completed'            => 0,
        ];
        foreach ($countRows as $row) {
            $st = (string) $row['status'];
            if (array_key_exists($st, $counts)) {
                $counts[$st] = (int) $row['total'];
            }
        }

        // Mapa de médicos asignados
        $doctorIds = array_values(array_unique(array_filter(array_map(
            static fn (array $r): int => (int) ($r['assigned_doctor_id'] ?? 0),
            $requests
        ))));
        $doctorsMap = [];
        if ($doctorIds !== []) {
            $users = model(PacsUserModel::class)->whereIn('id', $doctorIds)->findAll();
            foreach ($users as $u) {
                $doctorsMap[(int) $u->id] = $u->full_name ?: $u->username;
            }
        }

        return view('second_opinion/index', [
            'title'      => 'Solicitudes Online | PACSLine',
            'requests'   => $requests,
            'pager'      => $pager,
            'counts'     => $counts,
            'doctorsMap' => $doctorsMap,
            'filters'    => ['status' => $status, 'q' => $q],
            'canManage'  => (bool) auth()->user()?->can('second_opinion.manage'),
        ]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Detalle de una solicitud online con acciones operativas y Stripe.       //
    /////////////////////////////////////////////////////////////////////////////
    public function show(int $id): string|RedirectResponse
    {
        if (! auth()->user()?->can('second_opinion.view') && ! auth()->user()?->can('second_opinion.manage')) {
            return redirect()->to('/')->with('error', 'Sin permiso.');
        }

        $soRequest = model(SecondOpinionRequestModel::class)->find($id);
        if ($soRequest === null) {
            return redirect()->to('/second-opinion')->with('error', 'Solicitud no encontrada.');
        }

        $tariff = ! empty($soRequest['tariff_id'])
            ? model(SecondOpinionTariffModel::class)->find((int) $soRequest['tariff_id'])
            : null;

        $report = ! empty($soRequest['study_instance_uid'])
            ? model(MedicalReportModel::class)->where('study_instance_uid', $soRequest['study_instance_uid'])->first()
            : null;

        $magicLink = ! empty($soRequest['patient_access_link_id'])
            ? model(PatientAccessLinkModel::class)->find((int) $soRequest['patient_access_link_id'])
            : null;

        // Lista de médicos disponibles para asignación
        $doctorRows = db_connect()->table('auth_groups_users')
            ->select('user_id')
            ->where('group', 'medico')
            ->get()
            ->getResultArray();
        $doctorIds = array_map(static fn (array $r): int => (int) $r['user_id'], $doctorRows);
        $doctors   = $doctorIds !== []
            ? model(PacsUserModel::class)->whereIn('id', $doctorIds)->orderBy('full_name', 'ASC')->findAll()
            : [];

        return view('second_opinion/show', [
            'title'     => 'Solicitud ' . $soRequest['tracking_code'] . ' | PACSLine',
            'soRequest' => $soRequest,
            'tariff'    => $tariff,
            'report'    => $report,
            'magicLink' => $magicLink,
            'doctors'   => $doctors,
            'canManage' => (bool) auth()->user()?->can('second_opinion.manage'),
        ]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Asigna un radiólogo al estudio y notifica por correo.                   //
    /////////////////////////////////////////////////////////////////////////////
    public function assign(int $id): RedirectResponse
    {
        if (! auth()->user()?->can('second_opinion.manage')) {
            return redirect()->back()->with('error', 'Sin permiso.');
        }

        $reqModel  = model(SecondOpinionRequestModel::class);
        $soRequest = $reqModel->find($id);
        if ($soRequest === null || empty($soRequest['study_instance_uid'])) {
            return redirect()->back()->with('error', 'La solicitud aún no tiene un estudio DICOM vinculado.');
        }

        $doctorId = (int) ($this->request->getPost('assigned_doctor_id') ?? 0);
        if ($doctorId <= 0) {
            return redirect()->back()->with('error', 'Selecciona un médico radiólogo.');
        }

        $doctor = auth()->getProvider()->findById($doctorId);
        if ($doctor === null || ! $doctor->active || ! $doctor->inGroup('medico')) {
            return redirect()->back()->with('error', 'El usuario seleccionado no es un médico radiólogo activo.');
        }

        $studyUid   = (string) $soRequest['study_instance_uid'];
        $studyModel = model(StudyModel::class);
        $study      = $studyModel->findByStudyUid($studyUid);
        if ($study === null) {
            return redirect()->back()->with('error', 'El estudio DICOM vinculado ya no existe en el PACS (fue eliminado). Reabre el enlace de subida si el solicitante debe enviarlo de nuevo.');
        }

        $studyModel->update((int) $study['id'], ['assigned_doctor_id' => $doctorId]);
        $study = $studyModel->find((int) $study['id']);

        $reqModel->update($id, [
            'assigned_doctor_id' => $doctorId,
            'status'             => SecondOpinionRequestModel::STATUS_ASSIGNED,
        ]);

        (new NotificationService())->sendStudyAssignedEmail($studyUid, $study, $doctorId);

        AuditLogModel::record(
            'second_opinion.assigned',
            $studyUid,
            $id,
            "Solicitud {$soRequest['tracking_code']} asignada al médico #{$doctorId}",
            $this->request
        );

        return redirect()->to('/second-opinion/' . $id)->with('message', 'Médico radiólogo asignado y notificado.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Reabre el enlace de subida por si el CD/ZIP previo vino incompleto.     //
    /////////////////////////////////////////////////////////////////////////////
    public function reopenUpload(int $id): RedirectResponse
    {
        if (! auth()->user()?->can('second_opinion.manage')) {
            return redirect()->back()->with('error', 'Sin permiso.');
        }

        $reqModel  = model(SecondOpinionRequestModel::class);
        $soRequest = $reqModel->find($id);
        if ($soRequest === null) {
            return redirect()->to('/second-opinion')->with('error', 'Solicitud no encontrada.');
        }

        $reopenableStatuses = [
            SecondOpinionRequestModel::STATUS_PENDING_REVIEW,
            SecondOpinionRequestModel::STATUS_ASSIGNED,
            SecondOpinionRequestModel::STATUS_PROCESSING_UPLOAD,
        ];
        if (empty($soRequest['paid_at']) || ! in_array((string) $soRequest['status'], $reopenableStatuses, true)) {
            return redirect()->to('/second-opinion/' . $id)->with('error', 'Solo se puede reabrir la subida en solicitudes ya pagadas y en revisión.');
        }

        $reqModel->update($id, [
            'status' => SecondOpinionRequestModel::STATUS_PAID_AWAITING_UPLOAD,
        ]);

        AuditLogModel::record(
            'second_opinion.reopened',
            $soRequest['study_instance_uid'] ?: null,
            $id,
            "Subida reabierta para solicitud {$soRequest['tracking_code']}",
            $this->request
        );

        return redirect()->to('/second-opinion/' . $id)->with('message', 'Enlace de subida reabierto para el solicitante.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Reenvía por correo el enlace público de subida al solicitante.          //
    /////////////////////////////////////////////////////////////////////////////
    public function resendUploadLink(int $id): RedirectResponse
    {
        if (! auth()->user()?->can('second_opinion.manage')) {
            return redirect()->back()->with('error', 'Sin permiso.');
        }

        $soRequest = model(SecondOpinionRequestModel::class)->find($id);
        if ($soRequest === null) {
            return redirect()->to('/second-opinion')->with('error', 'Solicitud no encontrada.');
        }

        $sent = (new NotificationService())->sendSecondOpinionPaidEmail($soRequest);
        if (! $sent) {
            return redirect()->to('/second-opinion/' . $id)->with('error', 'No se pudo enviar el correo. Verifica la configuración SMTP y el email del solicitante.');
        }

        AuditLogModel::record(
            'second_opinion.upload_link_resent',
            $soRequest['study_instance_uid'] ?: null,
            $id,
            "Enlace de subida reenviado por correo a {$soRequest['requester_email']} ({$soRequest['tracking_code']})",
            $this->request
        );

        return redirect()->to('/second-opinion/' . $id)->with('message', 'Enlace de subida reenviado por correo a ' . $soRequest['requester_email'] . '.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Genera Magic Link de paciente (30 días) y envía informe al solicitante. //
    /////////////////////////////////////////////////////////////////////////////
    public function deliver(int $id): RedirectResponse
    {
        if (! auth()->user()?->can('second_opinion.manage')) {
            return redirect()->back()->with('error', 'Sin permiso.');
        }

        $reqModel  = model(SecondOpinionRequestModel::class);
        $soRequest = $reqModel->find($id);
        if ($soRequest === null || empty($soRequest['study_instance_uid'])) {
            return redirect()->back()->with('error', 'No existe estudio DICOM asociado.');
        }

        $studyUid = (string) $soRequest['study_instance_uid'];
        $report   = model(MedicalReportModel::class)->where('study_instance_uid', $studyUid)->first();
        if ($report === null || ($report['status'] ?? '') !== 'final') {
            return redirect()->back()->with('error', 'El informe médico debe estar firmado/publicado antes de entregarlo.');
        }

        $linkModel = model(PatientAccessLinkModel::class);
        $linkId    = (int) ($soRequest['patient_access_link_id'] ?? 0);
        $link      = $linkId > 0 ? $linkModel->find($linkId) : null;

        if ($link === null || ! empty($link['revoked_at'])) {
            $normId    = PatientAccessLinkModel::normalizePatientId((string) $soRequest['patient_document']);
            $normBirth = PatientAccessLinkModel::normalizeBirthDate((string) $soRequest['patient_birth_date']);
            if ($normId === '' || $normBirth === null) {
                return redirect()->back()->with('error', 'Los datos de documento o fecha de nacimiento del paciente no son válidos para crear el Magic Link.');
            }

            $token     = bin2hex(random_bytes(24));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
            $linkId    = (int) $linkModel->insert([
                'study_instance_uid'      => $studyUid,
                'created_by_user_id'      => auth()->id(),
                'token'                   => $token,
                'patient_id_hash'         => password_hash($normId, PASSWORD_DEFAULT),
                'patient_birth_date_hash' => password_hash($normBirth, PASSWORD_DEFAULT),
                'patient_email'           => $soRequest['requester_email'],
                'allow_download'          => 1,
                'expires_at'              => $expiresAt,
            ], true);
            $link = $linkModel->find($linkId);
        }

        $reqModel->update($id, [
            'patient_access_link_id' => $linkId,
            'status'                 => SecondOpinionRequestModel::STATUS_COMPLETED,
        ]);

        $updated      = $reqModel->find($id) ?? $soRequest;
        $magicLinkUrl = base_url('paciente/' . (string) ($link['token'] ?? ''));
        (new NotificationService())->sendSecondOpinionCompletedEmail($updated, $magicLinkUrl);

        AuditLogModel::record(
            'second_opinion.delivered',
            $studyUid,
            $id,
            "Informe entregado vía Magic Link para solicitud {$soRequest['tracking_code']} a {$soRequest['requester_email']}",
            $this->request
        );

        return redirect()->to('/second-opinion/' . $id)->with('message', 'Informe entregado al solicitante mediante enlace seguro.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Reembolsa el pago en Stripe y marca la solicitud como reembolsada.      //
    /////////////////////////////////////////////////////////////////////////////
    public function refund(int $id): RedirectResponse
    {
        if (! auth()->user()?->can('second_opinion.manage')) {
            return redirect()->back()->with('error', 'Sin permiso.');
        }

        $reqModel  = model(SecondOpinionRequestModel::class);
        $soRequest = $reqModel->find($id);
        if ($soRequest === null || empty($soRequest['stripe_payment_intent_id'])) {
            return redirect()->back()->with('error', 'Esta solicitud no tiene un PaymentIntent de Stripe reembolsable.');
        }

        if (
            ($soRequest['status'] ?? '') === SecondOpinionRequestModel::STATUS_REFUNDED
            || strtolower((string) ($soRequest['stripe_payment_status'] ?? '')) === 'refunded'
        ) {
            return redirect()->to('/second-opinion/' . $id)->with('error', 'Esta solicitud ya fue reembolsada en Stripe.');
        }

        $res = (new StripeService())->createRefund((string) $soRequest['stripe_payment_intent_id']);
        if (! $res['ok']) {
            return redirect()->back()->with('error', 'Error en Stripe al reembolsar: ' . ($res['error'] ?? 'desconocido'));
        }

        $reqModel->update($id, [
            'status'                => SecondOpinionRequestModel::STATUS_REFUNDED,
            'stripe_payment_status' => 'refunded',
        ]);

        // Si ya se había emitido un Magic Link de entrega, revocarlo al reembolsar
        if (! empty($soRequest['patient_access_link_id'])) {
            $linkModel = model(PatientAccessLinkModel::class);
            $link      = $linkModel->find((int) $soRequest['patient_access_link_id']);
            if ($link !== null && empty($link['revoked_at'])) {
                $linkModel->update((int) $link['id'], ['revoked_at' => date('Y-m-d H:i:s')]);
            }
        }

        AuditLogModel::record(
            'second_opinion.refunded',
            $soRequest['study_instance_uid'] ?: null,
            $id,
            "Reembolso Stripe ejecutado para solicitud {$soRequest['tracking_code']}",
            $this->request
        );

        return redirect()->to('/second-opinion/' . $id)->with('message', 'Reembolso procesado correctamente en Stripe.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Elimina una solicitud online que todavía no ha sido pagada.             //
    /////////////////////////////////////////////////////////////////////////////
    public function delete(int $id): RedirectResponse
    {
        if (! auth()->user()?->can('second_opinion.manage')) {
            return redirect()->back()->with('error', 'Sin permiso para eliminar solicitudes.');
        }

        $model     = model(SecondOpinionRequestModel::class);
        $soRequest = $model->find($id);
        if ($soRequest === null) {
            return redirect()->to('/second-opinion')->with('error', 'Solicitud no encontrada.');
        }

        if (! SecondOpinionRequestModel::canBeDeleted($soRequest)) {
            return redirect()->back()->with('error', 'Solo se pueden eliminar solicitudes que todavía no han sido pagadas.');
        }

        // Eliminar informe previo adjunto en disco de forma confinada a WRITEPATH/uploads/attachments
        $priorPath = trim((string) ($soRequest['prior_report_path'] ?? ''));
        if ($priorPath !== '') {
            $baseDir  = realpath(WRITEPATH . 'uploads/attachments');
            $safeName = basename($priorPath);
            if ($baseDir !== false && $safeName !== '' && $safeName !== '.' && $safeName !== '..') {
                $candidate = realpath($baseDir . DIRECTORY_SEPARATOR . $safeName);
                if ($candidate !== false && str_starts_with($candidate, $baseDir . DIRECTORY_SEPARATOR) && is_file($candidate)) {
                    @unlink($candidate);
                }
            }
        }

        $trackingCode = (string) ($soRequest['tracking_code'] ?? ('#' . $id));
        $model->delete($id);

        AuditLogModel::record(
            'second_opinion.deleted',
            null,
            $id,
            "Solicitud online no pagada {$trackingCode} eliminada",
            $this->request
        );

        return redirect()->to('/second-opinion')->with('message', "Solicitud {$trackingCode} eliminada correctamente.");
    }

    /////////////////////////////////////////////////////////////////////////////
    // Guarda notas internas administrativas en la solicitud.                  //
    /////////////////////////////////////////////////////////////////////////////
    public function updateNotes(int $id): RedirectResponse
    {
        if (! auth()->user()?->can('second_opinion.manage')) {
            return redirect()->back()->with('error', 'Sin permiso.');
        }

        $notes = trim((string) ($this->request->getPost('admin_notes') ?? ''));
        model(SecondOpinionRequestModel::class)->update($id, ['admin_notes' => $notes !== '' ? $notes : null]);

        return redirect()->to('/second-opinion/' . $id)->with('message', 'Notas internas guardadas.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Gestión del tarifario público (RX, TC, RM con/sin contraste en EUR).    //
    /////////////////////////////////////////////////////////////////////////////
    public function tariffs(): string|RedirectResponse
    {
        if (! auth()->user()?->can('second_opinion.manage')) {
            return redirect()->to('/second-opinion')->with('error', 'Sin permiso para gestionar tarifas.');
        }

        return view('second_opinion/tariffs', [
            'title'   => 'Tarifario Portal Solicitudes | PACSLine',
            'tariffs' => model(SecondOpinionTariffModel::class)->findAllOrdered(),
        ]);
    }

    public function updateTariff(int $id): RedirectResponse
    {
        if (! auth()->user()?->can('second_opinion.manage')) {
            return redirect()->back()->with('error', 'Sin permiso.');
        }

        $model  = model(SecondOpinionTariffModel::class);
        $tariff = $model->find($id);
        if ($tariff === null) {
            return redirect()->to('/second-opinion/tariffs')->with('error', 'Tarifa no encontrada.');
        }

        $rules = [
            'label'           => 'required|max_length[150]',
            'description'     => 'permit_empty|max_length[1000]',
            'price_eur'       => 'required|numeric|greater_than_equal_to[1]',
            'estimated_hours' => 'required|integer|greater_than_equal_to[1]|less_than_equal_to[720]',
        ];

        if (! $this->validateData($this->request->getPost(), $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data       = $this->validator->getValidated();
        $priceCents = (int) round(((float) $data['price_eur']) * 100);
        $active     = $this->request->getPost('active') ? 1 : 0;

        $model->update($id, [
            'label'           => trim((string) $data['label']),
            'description'     => trim((string) ($data['description'] ?? '')) ?: null,
            'price_cents'     => $priceCents,
            'currency'        => 'EUR',
            'estimated_hours' => (int) $data['estimated_hours'],
            'active'          => $active,
        ]);

        AuditLogModel::record(
            'second_opinion.tariff_updated',
            null,
            $id,
            "Tarifa {$tariff['modality']} (" . (! empty($tariff['with_contrast']) ? 'con contraste' : 'sin contraste') . ') actualizada a ' . SecondOpinionTariffModel::formatPrice($priceCents, 'EUR'),
            $this->request
        );

        return redirect()->to('/second-opinion/tariffs')->with('message', 'Tarifa actualizada.');
    }
}

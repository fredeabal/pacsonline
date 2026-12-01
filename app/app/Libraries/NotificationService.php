<?php

declare(strict_types=1);

namespace App\Libraries;

use App\Models\AuditLogModel;
use CodeIgniter\Shield\Entities\User;
use Config\Services;

class NotificationService
{
    public function sendReportPublishedEmail(string $studyUid, ?array $study, array $report): bool
    {
        $settings = service('settings');
        if (! (bool) $settings->get('Smtp.enabled')) {
            return false;
        }

        if ($study === null || empty($study['owner_user_id'])) {
            return false;
        }

        $patient = auth()->getProvider()->findById((int) $study['owner_user_id']);
        if ($patient === null || empty($patient->email)) {
            return false;
        }

        $email = $this->configuredEmail(true);
        $email->setTo($patient->email);
        $email->setSubject('Tu informe médico está disponible — PACSLine');

        $logoCid   = $this->attachInlineLogo($email);
        $portalUrl = base_url('studies');
        $body      = view('emails/report_published', [
            'logoCid'          => $logoCid,
            'patientName'      => $patient->full_name ?: $patient->username,
            'studyDescription' => $study['study_description'] ?? 'Estudio DICOM',
            'reportedAt'       => format_date($report['reported_at'] ?? date('Y-m-d')),
            'portalUrl'        => $portalUrl,
        ]);

        $email->setMessage($body);

        try {
            $pdfBytes = (new ReportPdfService())->renderBytes($studyUid, $study, $report);
            $email->attach($pdfBytes, 'attachment', 'informe-medico.pdf', 'application/pdf');
        } catch (\Throwable) {
            // Si falla el adjunto, se envía igualmente el aviso con enlace al portal
        }

        if ($email->send()) {
            AuditLogModel::record('notification.email_sent', $studyUid, null, 'Aviso enviado a ' . $patient->email);
            return true;
        }

        AuditLogModel::record('notification.email_failed', $studyUid, null, 'Fallo al enviar a ' . $patient->email);
        return false;
    }

    public function sendPatientWelcomeEmail(User $patient, string $tempPassword): bool
    {
        $settings = service('settings');
        if (! (bool) $settings->get('Smtp.enabled') || empty($patient->email)) {
            return false;
        }

        $email = $this->configuredEmail();
        $email->setTo($patient->email);
        $email->setSubject('Tus credenciales de acceso — PACSLine');
        $email->setMessage(view('emails/patient_welcome', [
            'logoCid'      => $this->attachInlineLogo($email),
            'patientName'  => $patient->full_name ?: $patient->username,
            'email'        => $patient->email,
            'tempPassword' => $tempPassword,
            'loginUrl'     => base_url('login'),
        ]));

        if ($email->send()) {
            AuditLogModel::record('notification.welcome_sent', null, null, 'Credenciales enviadas a ' . $patient->email);
            return true;
        }

        AuditLogModel::record('notification.welcome_failed', null, null, 'Fallo al enviar bienvenida a ' . $patient->email);
        return false;
    }

    public function sendStudyAssignedEmail(string $studyUid, array $study, int $doctorId): bool
    {
        $settings = service('settings');
        $host     = trim((string) ($settings->get('Smtp.host') ?? ''));
        if ($host === '') {
            return false;
        }

        $doctor = auth()->getProvider()->findById($doctorId);
        if ($doctor === null || empty($doctor->email)) {
            return false;
        }

        $isUrgent = ($study['priority'] ?? 'normal') === 'urgent';
        $subject  = ($isUrgent ? '[URGENTE] ' : '') . 'Nuevo estudio asignado — PACSLine';

        $email = $this->configuredEmail();
        $email->setTo($doctor->email);
        $email->setSubject($subject);

        $logoCid = $this->attachInlineLogo($email);

        $email->setMessage(view('emails/study_assigned', [
            'logoCid'          => $logoCid,
            'doctorName'       => $doctor->full_name ?: $doctor->username,
            'patientName'      => format_patient_name($study['patient_name'] ?? null, 'Paciente'),
            'studyDescription' => format_study_description($study['study_description'] ?? null, 'Estudio DICOM'),
            'isUrgent'         => $isUrgent,
            'clinicalNotes'    => $study['clinical_notes'] ?? '',
            'reportUrl'        => base_url('reports/edit/' . urlencode($studyUid)),
        ]));

        if ($email->send()) {
            AuditLogModel::record('notification.doctor_assigned_sent', $studyUid, null, 'Aviso enviado a ' . $doctor->email);
            return true;
        }

        AuditLogModel::record('notification.doctor_assigned_failed', $studyUid, null, 'Fallo al enviar aviso a ' . $doctor->email);
        return false;
    }

    public function sendPatientMagicLinkEmail(
        string $toEmail,
        string $patientName,
        string $studyDescription,
        string $magicUrl,
        string $expiresAt,
        string $studyUid
    ): bool {
        $settings = service('settings');
        $host     = trim((string) ($settings->get('Smtp.host') ?? ''));
        if ($host === '' || trim($toEmail) === '') {
            return false;
        }

        $email = $this->configuredEmail();
        $email->setTo($toEmail);
        $email->setSubject('Acceso seguro a tu estudio médico — PACSLine');
        $email->setMessage(view('emails/patient_magic_link', [
            'logoCid'          => $this->attachInlineLogo($email),
            'patientName'      => $patientName,
            'studyDescription' => $studyDescription,
            'magicUrl'         => $magicUrl,
            'expiresAt'        => format_date($expiresAt),
        ]));

        if ($email->send()) {
            AuditLogModel::record('patient_access.email_sent', $studyUid, null, 'Magic Link enviado a ' . $toEmail);
            return true;
        }

        AuditLogModel::record('patient_access.email_failed', $studyUid, null, 'Fallo al enviar Magic Link a ' . $toEmail);
        return false;
    }

    public function sendTestEmail(string $toEmail): array
    {
        $email = $this->configuredEmail();
        $email->setTo($toEmail);
        $email->setSubject('Prueba SMTP — PACSLine');
        $email->setMessage('<p>La configuración SMTP de <strong>PACSLine</strong> funciona correctamente.</p>');

        if ($email->send()) {
            return ['ok' => true];
        }

        return ['ok' => false, 'error' => $email->printDebugger(['headers'])];
    }

    /**
     * Envía confirmación de pago Stripe y enlace seguro de subida de CD/ZIP al solicitante.
     *
     * @param array<string, mixed> $soRequest
     */
    public function sendSecondOpinionPaidEmail(array $soRequest): bool
    {
        $settings = service('settings');
        $host     = trim((string) ($settings->get('Smtp.host') ?? ''));
        $toEmail  = trim((string) ($soRequest['requester_email'] ?? ''));
        if ($host === '' || $toEmail === '') {
            return false;
        }

        $uploadUrl = base_url('request-report/s/' . (string) $soRequest['public_token']);
        $price     = \App\Models\SecondOpinionTariffModel::formatPrice(
            (int) ($soRequest['amount_cents'] ?? 0),
            (string) ($soRequest['currency'] ?? 'EUR')
        );

        $email = $this->configuredEmail();
        $email->setTo($toEmail);
        $email->setSubject('Pago confirmado · Sube tu estudio ' . $soRequest['tracking_code'] . ' — PACSLine');
        $email->setMessage(view('emails/second_opinion_paid', [
            'logoCid'        => $this->attachInlineLogo($email),
            'soRequest'      => $soRequest,
            'uploadUrl'      => $uploadUrl,
            'priceFormatted' => $price,
        ]));

        return $email->send();
    }

    /**
     * Avisa al correo interno configurado cuando un solicitante termina de subir su CD/ZIP.
     *
     * @param array<string, mixed> $soRequest
     */
    public function sendSecondOpinionUploadedAdminEmail(array $soRequest): bool
    {
        $settings = service('settings');
        $host     = trim((string) ($settings->get('Smtp.host') ?? ''));
        $toEmail  = trim((string) ($settings->get('SecondOpinion.notifyEmail') ?? ''));
        if ($host === '' || $toEmail === '') {
            return false;
        }

        $price = \App\Models\SecondOpinionTariffModel::formatPrice(
            (int) ($soRequest['amount_cents'] ?? 0),
            (string) ($soRequest['currency'] ?? 'EUR')
        );

        $email = $this->configuredEmail();
        $email->setTo($toEmail);
        $email->setSubject('Nuevo estudio online recibido (' . $soRequest['tracking_code'] . ') — PACSLine');
        $email->setMessage(view('emails/second_opinion_uploaded_admin', [
            'logoCid'        => $this->attachInlineLogo($email),
            'soRequest'      => $soRequest,
            'adminUrl'       => base_url('second-opinion/' . (int) $soRequest['id']),
            'priceFormatted' => $price,
        ]));

        return $email->send();
    }

    /**
     * Avisa al solicitante cuando su informe médico está firmado y listo vía Magic Link.
     *
     * @param array<string, mixed> $soRequest
     */
    public function sendSecondOpinionCompletedEmail(array $soRequest, string $magicLinkUrl): bool
    {
        $settings = service('settings');
        $host     = trim((string) ($settings->get('Smtp.host') ?? ''));
        $toEmail  = trim((string) ($soRequest['requester_email'] ?? ''));
        if ($host === '' || $toEmail === '') {
            return false;
        }

        $email = $this->configuredEmail();
        $email->setTo($toEmail);
        $email->setSubject('Tu informe radiológico está disponible (' . $soRequest['tracking_code'] . ') — PACSLine');
        $email->setMessage(view('emails/second_opinion_completed', [
            'logoCid'      => $this->attachInlineLogo($email),
            'soRequest'    => $soRequest,
            'magicLinkUrl' => $magicLinkUrl,
        ]));

        return $email->send();
    }

    private function attachInlineLogo(\CodeIgniter\Email\Email $email): string
    {
        // Si la app tiene URL pública accesible, cargar el logo por HTTPS evita adjuntos CID
        // que clientes como Apple Mail muestran duplicados al final del correo.
        if ($this->hasPublicBaseUrl()) {
            return '';
        }

        $logoPath = FCPATH . 'assets/images/logos/pacs_line_logo_pdf.png';
        if (! is_file($logoPath)) {
            return '';
        }

        $email->attach($logoPath, 'inline');
        $cid = $email->setAttachmentCID($logoPath);

        return is_string($cid) ? $cid : '';
    }

    private function hasPublicBaseUrl(): bool
    {
        $host = strtolower((string) parse_url(base_url(), PHP_URL_HOST));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return true;
    }

    private function configuredEmail(bool $hasAttachments = false): \CodeIgniter\Email\Email
    {
        $settings = service('settings');
        $config   = [
            'protocol'   => 'smtp',
            'SMTPHost'   => (string) ($settings->get('Smtp.host') ?? ''),
            'SMTPPort'   => (int) ($settings->get('Smtp.port') ?? 587),
            'SMTPUser'   => (string) ($settings->get('Smtp.user') ?? ''),
            'SMTPPass'   => (string) ($settings->get('Smtp.pass') ?? ''),
            'SMTPCrypto' => (string) ($settings->get('Smtp.crypto') ?? 'tls'),
            'mailType'   => 'html',
            'multipart'  => $hasAttachments ? 'mixed' : 'related',
            'charset'    => 'UTF-8',
            'newline'    => "\r\n",
        ];

        $email = Services::email(false);
        $email->initialize($config);

        $fromEmail = (string) ($settings->get('Smtp.fromEmail') ?? 'no-reply@pacs.local');
        $fromName  = (string) ($settings->get('Smtp.fromName') ?? 'PACSLine');
        $email->setFrom($fromEmail, $fromName);

        return $email;
    }
}

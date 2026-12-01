<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\NotificationService;
use App\Libraries\OrthancClient;
use App\Libraries\StripeService;
use App\Models\AuditLogModel;
use App\Models\PatientAccessLinkModel;
use App\Models\SecondOpinionRequestModel;
use App\Models\SecondOpinionTariffModel;
use App\Models\StudyAttachmentModel;
use App\Models\StudyModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use ZipArchive;

/**
 * Portal público de auto-solicitud de Segunda Opinión (pago Stripe + subida CD/ZIP por chunks).
 */
class SecondOpinionPublicController extends BaseController
{
    private const MAX_ZIP_BYTES       = 2147483648; // 2 GB
    private const MAX_ZIP_ENTRIES     = 15000;
    private const MAX_SINGLE_DICOM_MB = 128;

    /////////////////////////////////////////////////////////////////////////////
    // Paso 1: Formulario público guiado (modalidad + contraste + motivo).     //
    /////////////////////////////////////////////////////////////////////////////
    public function index(): string
    {
        $settings = service('settings');
        $stripe   = new StripeService();
        $enabled  = (bool) $settings->get('SecondOpinion.enabled');

        if (! $enabled || ! $stripe->isConfigured()) {
            return view('second_opinion_public/unavailable', [
                'title' => 'Solicitud de Informe | PACSLine',
            ]);
        }

        $tariffs = model(SecondOpinionTariffModel::class)->findActiveOrdered();
        if ($tariffs === []) {
            return view('second_opinion_public/unavailable', [
                'title' => 'Solicitud de Informe | PACSLine',
            ]);
        }

        $consentVersion = (string) ($settings->get('SecondOpinion.consentVersion') ?? 'v1.0');
        $consentText    = (string) ($settings->get('SecondOpinion.consentText') ?? 'Autorizo el tratamiento confidencial de mis datos clínicos e imágenes médicas DICOM con el único fin de emitir un informe radiológico por un médico especialista. Comprendo que este servicio complementa y no sustituye la atención médica presencial de urgencia.');

        return view('second_opinion_public/index', [
            'title'          => 'Solicitud de Informe Radiológico | PACSLine',
            'tariffs'        => $tariffs,
            'consentVersion' => $consentVersion,
            'consentText'    => $consentText,
            'stripeMode'     => $stripe->getMode(),
        ]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Paso 2: Valida solicitud, guarda en BD y redirige a Stripe Checkout.    //
    /////////////////////////////////////////////////////////////////////////////
    public function checkout(): RedirectResponse
    {
        $throttler = \Config\Services::throttler();
        $ipKey     = 'so_checkout_' . md5((string) $this->request->getIPAddress());
        if ($throttler->check($ipKey, 10, MINUTE) === false) {
            return redirect()->back()->withInput()->with('error', 'Demasiadas solicitudes seguidas. Inténtalo de nuevo en un minuto.');
        }

        $settings = service('settings');
        $stripe   = new StripeService();
        if (! (bool) $settings->get('SecondOpinion.enabled') || ! $stripe->isConfigured()) {
            return redirect()->to('/request-report')->with('error', 'El servicio de solicitud de informes no está disponible en este momento.');
        }

        $rules = [
            'modality'           => ['label' => 'Modalidad', 'rules' => 'required|max_length[16]'],
            'with_contrast'      => ['label' => 'Contraste', 'rules' => 'permit_empty|in_list[0,1]'],
            'requester_type'     => ['label' => 'Tipo de solicitante', 'rules' => 'required|in_list[patient,doctor]'],
            'requester_name'     => ['label' => 'Nombre del solicitante', 'rules' => 'required|min_length[2]|max_length[150]'],
            'requester_email'    => ['label' => 'Correo electrónico', 'rules' => 'required|valid_email|max_length[180]'],
            'requester_phone'    => ['label' => 'Teléfono', 'rules' => 'permit_empty|max_length[40]'],
            'patient_name'       => ['label' => 'Nombre del paciente', 'rules' => 'required|min_length[2]|max_length[150]'],
            'patient_document'   => ['label' => 'Documento del paciente', 'rules' => 'required|min_length[4]|max_length[64]'],
            'patient_birth_date' => ['label' => 'Fecha de nacimiento', 'rules' => 'required|max_length[16]'],
            'clinical_reason'    => ['label' => 'Motivo de consulta', 'rules' => 'required|min_length[10]|max_length[5000]'],
            'consent_accepted'   => ['label' => 'Consentimiento informado', 'rules' => 'required|in_list[1]'],
        ];

        if (! $this->validateData($this->request->getPost(), $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data         = $this->validator->getValidated();
        $modality     = strtoupper(trim((string) $data['modality']));
        $withContrast = ! empty($data['with_contrast']);

        $tariff = model(SecondOpinionTariffModel::class)->findByModalityAndContrast($modality, $withContrast);
        if ($tariff !== null) {
            $withContrast = ! empty($tariff['with_contrast']);
        }
        if ($tariff === null || (int) $tariff['price_cents'] <= 0) {
            return redirect()->back()->withInput()->with('error', 'La combinación de modalidad y contraste seleccionada no está disponible.');
        }

        $birthNormalized = PatientAccessLinkModel::normalizeBirthDate((string) $data['patient_birth_date']);
        if ($birthNormalized === null) {
            return redirect()->back()->withInput()->with('error', 'Introduce una fecha de nacimiento válida (AAAA-MM-DD o DD/MM/AAAA).');
        }

        $reqModel     = model(SecondOpinionRequestModel::class);
        $trackingCode = $reqModel->generateTrackingCode();
        $publicToken  = bin2hex(random_bytes(32));
        $now          = date('Y-m-d H:i:s');

        $insertId = $reqModel->insert([
            'tracking_code'         => $trackingCode,
            'public_token'          => $publicToken,
            'requester_type'        => $data['requester_type'],
            'requester_name'        => trim((string) $data['requester_name']),
            'requester_email'       => strtolower(trim((string) $data['requester_email'])),
            'requester_phone'       => trim((string) ($data['requester_phone'] ?? '')) ?: null,
            'patient_name'          => trim((string) $data['patient_name']),
            'patient_document'      => PatientAccessLinkModel::normalizePatientId((string) $data['patient_document']),
            'patient_birth_date'    => $birthNormalized,
            'clinical_reason'       => trim((string) $data['clinical_reason']),
            'tariff_id'             => (int) $tariff['id'],
            'declared_modality'     => $modality,
            'declared_contrast'     => $withContrast ? 1 : 0,
            'amount_cents'          => (int) $tariff['price_cents'],
            'currency'              => strtoupper((string) ($tariff['currency'] ?: 'EUR')),
            'stripe_payment_status' => 'unpaid',
            'status'                => SecondOpinionRequestModel::STATUS_AWAITING_PAYMENT,
            'consent_accepted_at'   => $now,
            'consent_ip'            => $this->request->getIPAddress(),
            'consent_version'       => (string) ($settings->get('SecondOpinion.consentVersion') ?? 'v1.0'),
        ], true);

        $soRequest = $reqModel->find((int) $insertId);
        if ($soRequest === null) {
            return redirect()->back()->withInput()->with('error', 'No se pudo registrar la solicitud.');
        }

        $successUrl = base_url('request-report/s/' . $publicToken) . '?session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl  = base_url('request-report/s/' . $publicToken) . '?cancelled=1';

        $session = $stripe->createCheckoutSession($soRequest, $tariff, $successUrl, $cancelUrl);
        if (! $session['ok'] || empty($session['url']) || empty($session['session_id'])) {
            return redirect()->back()->withInput()->with('error', $session['error'] ?? 'No se pudo iniciar el pago en Stripe.');
        }

        $reqModel->update((int) $soRequest['id'], [
            'stripe_session_id' => $session['session_id'],
        ]);

        AuditLogModel::record(
            'second_opinion.created',
            null,
            null,
            "Solicitud {$trackingCode} ({$modality}" . ($withContrast ? ' +contraste' : '') . ') enviada a Stripe Checkout',
            $this->request
        );

        return redirect()->to($session['url']);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Paso 3: Página personal de estado y subida del CD/ZIP tras el pago.     //
    /////////////////////////////////////////////////////////////////////////////
    public function status(string $token): string|ResponseInterface
    {
        $reqModel  = model(SecondOpinionRequestModel::class);
        $soRequest = $reqModel->findByPublicToken($token);

        if ($soRequest === null) {
            return $this->response->setStatusCode(404)->setBody(view('second_opinion_public/unavailable', [
                'title'   => 'Solicitud no encontrada | PACSLine',
                'message' => 'El enlace de solicitud no existe o no es válido.',
            ]));
        }

        // Si vuelve de Stripe y el webhook aún no ha llegado, verificamos en tiempo real
        $sessionId = trim((string) ($this->request->getGet('session_id') ?? ''));
        if (
            $soRequest['status'] === SecondOpinionRequestModel::STATUS_AWAITING_PAYMENT
            && $sessionId !== ''
            && $sessionId === (string) ($soRequest['stripe_session_id'] ?? '')
        ) {
            $stripe = new StripeService();
            $check  = $stripe->retrieveCheckoutSession($sessionId);
            if ($check['ok'] && ! empty($check['data'])) {
                $details = StripeService::extractPaymentDetails($check['data']);
                if ($details['payment_status'] === 'paid') {
                    $this->markRequestAsPaid($soRequest, $details);
                    $soRequest = $reqModel->find((int) $soRequest['id']) ?? $soRequest;
                }
            }
        }

        $tariff = ! empty($soRequest['tariff_id'])
            ? model(SecondOpinionTariffModel::class)->find((int) $soRequest['tariff_id'])
            : null;

        $magicLinkUrl = null;
        if (! empty($soRequest['patient_access_link_id'])) {
            $link = model(PatientAccessLinkModel::class)->find((int) $soRequest['patient_access_link_id']);
            if ($link !== null && empty($link['revoked_at']) && ! empty($link['token'])) {
                $magicLinkUrl = base_url('paciente/' . $link['token']);
            }
        }

        $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->setHeader('Pragma', 'no-cache');

        return view('second_opinion_public/status', [
            'title'        => 'Seguimiento ' . $soRequest['tracking_code'] . ' | PACSLine',
            'soRequest'    => $soRequest,
            'tariff'       => $tariff,
            'magicLinkUrl' => $magicLinkUrl,
            'cancelled'    => (bool) $this->request->getGet('cancelled'),
        ]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Reintentar pago en Stripe si el usuario canceló la sesión anterior.     //
    /////////////////////////////////////////////////////////////////////////////
    public function retryPayment(string $token): RedirectResponse
    {
        $throttler = \Config\Services::throttler();
        $ipKey     = 'so_retry_' . md5((string) $this->request->getIPAddress());
        if ($throttler->check($ipKey, 10, MINUTE) === false) {
            return redirect()->to('/request-report/s/' . $token)->with('error', 'Demasiados intentos seguidos. Espera un momento.');
        }

        $settings = service('settings');
        $stripe   = new StripeService();
        if (! (bool) $settings->get('SecondOpinion.enabled') || ! $stripe->isConfigured()) {
            return redirect()->to('/request-report/s/' . $token)->with('error', 'La pasarela de pago no está disponible en este momento.');
        }

        $reqModel  = model(SecondOpinionRequestModel::class);
        $soRequest = $reqModel->findByPublicToken($token);

        if ($soRequest === null || $soRequest['status'] !== SecondOpinionRequestModel::STATUS_AWAITING_PAYMENT) {
            return redirect()->to('/request-report/s/' . $token)->with('error', 'Esta solicitud no requiere pago pendiente.');
        }

        // Evitar doble cobro si la sesión anterior ya fue pagada pero aún no llegó el webhook
        $existingSessionId = trim((string) ($soRequest['stripe_session_id'] ?? ''));
        if ($existingSessionId !== '') {
            $check = $stripe->retrieveCheckoutSession($existingSessionId);
            if ($check['ok'] && ! empty($check['data'])) {
                $details = StripeService::extractPaymentDetails($check['data']);
                if ($details['payment_status'] === 'paid') {
                    $this->markRequestAsPaid($soRequest, $details);
                    return redirect()->to('/request-report/s/' . $token);
                }
            }
        }

        $tariff = ! empty($soRequest['tariff_id'])
            ? model(SecondOpinionTariffModel::class)->find((int) $soRequest['tariff_id'])
            : null;

        $successUrl = base_url('request-report/s/' . $token) . '?session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl  = base_url('request-report/s/' . $token) . '?cancelled=1';

        $session = $stripe->createCheckoutSession($soRequest, $tariff ?? [], $successUrl, $cancelUrl);
        if (! $session['ok'] || empty($session['url']) || empty($session['session_id'])) {
            return redirect()->to('/request-report/s/' . $token)->with('error', $session['error'] ?? 'No se pudo iniciar Stripe Checkout.');
        }

        $reqModel->update((int) $soRequest['id'], ['stripe_session_id' => $session['session_id']]);

        return redirect()->to($session['url']);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Endpoint JSON: recibe chunks de un ZIP o lotes de archivos DICOM de CD. //
    /////////////////////////////////////////////////////////////////////////////
    public function uploadChunk(string $token): ResponseInterface
    {
        $reqModel  = model(SecondOpinionRequestModel::class);
        $soRequest = $reqModel->findByPublicToken($token);

        if ($soRequest === null) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'error' => 'Solicitud no encontrada.']);
        }

        $allowedStatuses = [
            SecondOpinionRequestModel::STATUS_PAID_AWAITING_UPLOAD,
            SecondOpinionRequestModel::STATUS_PROCESSING_UPLOAD,
        ];
        if (! in_array($soRequest['status'], $allowedStatuses, true)) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'La subida no está habilitada para el estado actual de esta solicitud.']);
        }

        $mode = (string) ($this->request->getPost('mode') ?? 'zip_chunk');

        if ($mode === 'dicom_batch') {
            return $this->handleDicomBatch($soRequest);
        }

        return $this->handleZipChunk($soRequest);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Endpoint JSON: finaliza la subida, ingesta en Orthanc y valida tags.    //
    /////////////////////////////////////////////////////////////////////////////
    public function finalizeUpload(string $token): ResponseInterface
    {
        $reqModel  = model(SecondOpinionRequestModel::class);
        $soRequest = $reqModel->findByPublicToken($token);

        if ($soRequest === null) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'error' => 'Solicitud no encontrada.']);
        }

        if ($soRequest['status'] !== SecondOpinionRequestModel::STATUS_PAID_AWAITING_UPLOAD) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'error' => 'Esta solicitud ya fue procesada o no está pagada.']);
        }

        // Bloqueo atómico anti-TOCTOU: solo una petición puede pasar a processing_upload
        $db = \Config\Database::connect();
        $db->table('second_opinion_requests')
            ->where('id', (int) $soRequest['id'])
            ->where('status', SecondOpinionRequestModel::STATUS_PAID_AWAITING_UPLOAD)
            ->update([
                'status'     => SecondOpinionRequestModel::STATUS_PROCESSING_UPLOAD,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        if ($db->affectedRows() !== 1) {
            return $this->response->setStatusCode(409)->setJSON(['ok' => false, 'error' => 'La solicitud ya se está procesando.']);
        }

        $revertToAwaitingUpload = static function () use ($db, $soRequest): void {
            $db->table('second_opinion_requests')
                ->where('id', (int) $soRequest['id'])
                ->where('status', SecondOpinionRequestModel::STATUS_PROCESSING_UPLOAD)
                ->update([
                    'status'     => SecondOpinionRequestModel::STATUS_PAID_AWAITING_UPLOAD,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
        };

        $mode     = (string) ($this->request->getPost('mode') ?? 'zip_chunk');
        $orthanc  = new OrthancClient();
        $studyIds = [];
        $uploaded = 0;
        $skipped  = 0;

        if ($mode === 'zip_chunk') {
            $uploadId    = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($this->request->getPost('upload_id') ?? ''));
            $totalChunks = (int) ($this->request->getPost('total_chunks') ?? 0);

            if ($uploadId === '' || $totalChunks <= 0 || $totalChunks > 1000) {
                $revertToAwaitingUpload();
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'Parámetros de subida inválidos.']);
            }

            $chunkDir = $this->stagingDir($token) . DIRECTORY_SEPARATOR . 'zip_' . $uploadId;
            if (! is_dir($chunkDir)) {
                $revertToAwaitingUpload();
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'No se encontraron fragmentos para ensamblar.']);
            }

            $assembledZip = $chunkDir . DIRECTORY_SEPARATOR . 'assembled.zip';
            $outFp        = fopen($assembledZip, 'wb');
            if ($outFp === false) {
                return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'error' => 'Error interno al ensamblar el archivo ZIP.']);
            }

            $totalBytes = 0;
            for ($i = 0; $i < $totalChunks; $i++) {
                $partFile = $chunkDir . DIRECTORY_SEPARATOR . sprintf('chunk_%05d.part', $i);
                if (! is_file($partFile)) {
                    fclose($outFp);
                    return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => "Falta el fragmento #{$i}. Reintenta la subida."]);
                }

                $partSize = (int) filesize($partFile);
                $totalBytes += $partSize;
                if ($totalBytes > self::MAX_ZIP_BYTES) {
                    fclose($outFp);
                    $this->removeDirectory($chunkDir);
                    return $this->response->setStatusCode(413)->setJSON(['ok' => false, 'error' => 'El archivo ZIP supera el límite máximo permitido (2 GB).']);
                }

                $inFp = fopen($partFile, 'rb');
                if ($inFp !== false) {
                    stream_copy_to_stream($inFp, $outFp);
                    fclose($inFp);
                }
                @unlink($partFile);
            }
            fclose($outFp);

            $ingest   = $this->ingestZipSafe($orthanc, $assembledZip);
            $uploaded = $ingest['uploaded'];
            $skipped  = $ingest['skipped'];
            $studyIds = $ingest['study_ids'];

            $this->removeDirectory($chunkDir);

            if ($uploaded === 0) {
                return $this->response->setStatusCode(422)->setJSON([
                    'ok'    => false,
                    'error' => $ingest['error'] ?? 'No se encontraron imágenes DICOM válidas dentro del archivo ZIP.',
                ]);
            }
        } else {
            // Modo dicom_batch: leemos los study_ids acumulados en el manifest temporal
            $manifestFile = $this->stagingDir($token) . DIRECTORY_SEPARATOR . 'batch_manifest.json';
            if (! is_file($manifestFile)) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'No se han recibido archivos DICOM válidos todavía.']);
            }

            $manifest = json_decode((string) file_get_contents($manifestFile), true);
            $uploaded = (int) ($manifest['uploaded'] ?? 0);
            $studyIds = array_values(array_unique(array_filter((array) ($manifest['study_ids'] ?? []), 'is_string')));
            $this->removeDirectory($this->stagingDir($token));

            if ($uploaded === 0 || $studyIds === []) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => 'No se detectaron imágenes DICOM válidas en la carpeta seleccionada.']);
            }
        }

        // Registrar estudios en PACSLine (StudyModel) y adjuntar informe previo opcional
        $settings        = service('settings');
        $defaultCenterId = (int) ($settings->get('SecondOpinion.defaultCenterId') ?? 0);
        $centerId        = $defaultCenterId > 0 ? $defaultCenterId : null;

        $primaryStudyUid   = null;
        $primaryOrthancId  = null;
        $detectedModality  = null;
        $registeredCount   = 0;
        $conflictCount     = 0;

        foreach ($studyIds as $orthancId) {
            $reg = $this->registerStudyFromSecondOpinion($orthanc, $orthancId, $soRequest, $centerId);
            if ($reg === null) {
                continue;
            }
            if (! empty($reg['conflict'])) {
                $conflictCount++;
                continue;
            }
            $registeredCount++;
            if ($primaryStudyUid === null) {
                $primaryStudyUid  = $reg['study_uid'];
                $primaryOrthancId = $orthancId;
                $detectedModality = $reg['modality'];
            }
        }

        if ($primaryStudyUid === null) {
            $revertToAwaitingUpload();
            $this->removeDirectory($this->stagingDir($token));

            if ($conflictCount > 0) {
                return $this->response->setStatusCode(409)->setJSON([
                    'ok'        => false,
                    'error'     => 'Este estudio DICOM ya existe en el PACS (por ejemplo, de una solicitud anterior). Sube un estudio diferente o contacta con soporte.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }

            return $this->response->setStatusCode(500)->setJSON([
                'ok'        => false,
                'error'     => 'Las imágenes llegaron al PACS pero no se pudo registrar el estudio.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        // Guardar informe previo opcional si fue adjuntado en el paso final (validando MIME real con finfo)
        $priorFile = $this->request->getFile('prior_report');
        $priorName = null;
        $priorPath = null;
        if ($priorFile !== null && $priorFile->isValid() && ! $priorFile->hasMoved()) {
            $ext          = strtolower($priorFile->getClientExtension());
            $detectedMime = strtolower((string) $priorFile->getMimeType());
            $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
            if (
                in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)
                && in_array($detectedMime, $allowedMimes, true)
                && $priorFile->getSize() <= 15 * 1024 * 1024
            ) {
                $attachDir = WRITEPATH . 'uploads/attachments';
                if (! is_dir($attachDir)) {
                    mkdir($attachDir, 0775, true);
                }
                $storedName = $priorFile->getRandomName();
                $priorFile->move($attachDir, $storedName);
                $priorName = $priorFile->getClientName();
                $priorPath = $storedName;

                model(StudyAttachmentModel::class)->insert([
                    'study_instance_uid'  => $primaryStudyUid,
                    'uploaded_by_user_id' => 0,
                    'original_name'       => '[Informe previo] ' . $priorName,
                    'stored_name'         => $storedName,
                    'mime_type'           => $detectedMime,
                    'file_size'           => (int) $priorFile->getSize(),
                    'created_at'          => date('Y-m-d H:i:s'),
                ]);
            }
        }

        // Limpiar todo el directorio temporal de staging de este token
        $this->removeDirectory($this->stagingDir($token));

        $mismatch = SecondOpinionRequestModel::isModalityMismatch((string) $soRequest['declared_modality'], $detectedModality)
            || $registeredCount > 1;

        $reqModel->update((int) $soRequest['id'], [
            'study_instance_uid'     => $primaryStudyUid,
            'orthanc_id'             => $primaryOrthancId,
            'uploaded_files_count'   => $uploaded,
            'detected_studies_count' => $registeredCount,
            'detected_modality'      => $detectedModality,
            'modality_mismatch'      => $mismatch ? 1 : 0,
            'prior_report_filename'  => $priorName ?? $soRequest['prior_report_filename'],
            'prior_report_path'      => $priorPath ?? $soRequest['prior_report_path'],
            'uploaded_at'            => date('Y-m-d H:i:s'),
            'status'                 => SecondOpinionRequestModel::STATUS_PENDING_REVIEW,
        ]);

        $updatedRequest = $reqModel->find((int) $soRequest['id']) ?? $soRequest;

        AuditLogModel::record(
            'second_opinion.uploaded',
            $primaryStudyUid,
            null,
            "Solicitud {$soRequest['tracking_code']}: {$uploaded} instancias DICOM subidas ({$registeredCount} estudio(s), modalidad: " . ($detectedModality ?: 'N/D') . ')',
            $this->request
        );

        (new NotificationService())->sendSecondOpinionUploadedAdminEmail($updatedRequest);

        return $this->response->setJSON([
            'ok'               => true,
            'uploaded'         => $uploaded,
            'skipped'          => $skipped,
            'studies_count'    => $registeredCount,
            'detected_modality'=> $detectedModality,
            'redirect_url'     => base_url('request-report/s/' . $token),
            'csrf_hash'        => csrf_hash(),
        ]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Webhook oficial de Stripe (sin CSRF, validado por Stripe-Signature).    //
    /////////////////////////////////////////////////////////////////////////////
    public function webhook(): ResponseInterface
    {
        $rawPayload = (string) $this->request->getBody();
        $sigHeader  = (string) $this->request->getHeaderLine('Stripe-Signature');

        $stripe = new StripeService();
        if (! $stripe->verifyWebhookSignature($rawPayload, $sigHeader)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Invalid Stripe signature']);
        }

        $event = json_decode($rawPayload, true);
        if (! is_array($event) || empty($event['type'])) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Invalid payload']);
        }

        $type     = (string) $event['type'];
        $object   = is_array($event['data']['object'] ?? null) ? $event['data']['object'] : [];
        $reqModel = model(SecondOpinionRequestModel::class);

        if ($type === 'checkout.session.completed' || $type === 'checkout.session.async_payment_succeeded') {
            $sessionId = (string) ($object['id'] ?? '');
            $soRequest = $sessionId !== '' ? $reqModel->findByStripeSessionId($sessionId) : null;

            // Fallback por metadata.request_id por si el usuario pagó una sesión previa tras generar un reintento
            if ($soRequest === null && is_array($object['metadata'] ?? null)) {
                $metaReqId = (int) ($object['metadata']['request_id'] ?? 0);
                if ($metaReqId > 0) {
                    $candidate = $reqModel->find($metaReqId);
                    $metaCode  = (string) ($object['metadata']['tracking_code'] ?? '');
                    if ($candidate !== null && ($metaCode === '' || $metaCode === (string) ($candidate['tracking_code'] ?? ''))) {
                        $soRequest = $candidate;
                    }
                }
            }

            if ($soRequest !== null && (string) ($object['payment_status'] ?? '') === 'paid') {
                // Consultamos la sesión expandida para capturar también receipt_url
                $expanded = $sessionId !== '' ? $stripe->retrieveCheckoutSession($sessionId) : ['ok' => false];
                $details  = ($expanded['ok'] && ! empty($expanded['data']))
                    ? StripeService::extractPaymentDetails($expanded['data'])
                    : StripeService::extractPaymentDetails($object);

                $this->markRequestAsPaid($soRequest, $details);
            }
        } elseif ($type === 'checkout.session.expired') {
            $sessionId = (string) ($object['id'] ?? '');
            $soRequest = $sessionId !== '' ? $reqModel->findByStripeSessionId($sessionId) : null;
            if (
                $soRequest !== null
                && $soRequest['status'] === SecondOpinionRequestModel::STATUS_AWAITING_PAYMENT
                && $sessionId === (string) ($soRequest['stripe_session_id'] ?? '')
            ) {
                $reqModel->update((int) $soRequest['id'], [
                    'status'                => SecondOpinionRequestModel::STATUS_CANCELLED,
                    'stripe_payment_status' => 'expired',
                ]);
            }
        } elseif ($type === 'charge.refunded') {
            $piId = (string) ($object['payment_intent'] ?? '');
            if ($piId !== '') {
                $soRequest = $reqModel->where('stripe_payment_intent_id', $piId)->first();
                if ($soRequest !== null) {
                    if (! empty($object['refunded'])) {
                        $reqModel->update((int) $soRequest['id'], [
                            'status'                => SecondOpinionRequestModel::STATUS_REFUNDED,
                            'stripe_payment_status' => 'refunded',
                        ]);
                    } elseif ((int) ($object['amount_refunded'] ?? 0) > 0) {
                        $reqModel->update((int) $soRequest['id'], [
                            'stripe_payment_status' => 'partially_refunded',
                        ]);
                    }
                }
            }
        }

        return $this->response->setStatusCode(200)->setJSON(['received' => true]);
    }

    /**
     * Marca una solicitud como pagada (idempotente) y envía el correo con el enlace de subida.
     *
     * @param array<string, mixed> $soRequest
     * @param array{payment_intent_id: ?string, receipt_url: ?string, payment_status: string} $details
     */
    private function markRequestAsPaid(array $soRequest, array $details): void
    {
        if ($soRequest['status'] !== SecondOpinionRequestModel::STATUS_AWAITING_PAYMENT) {
            return;
        }

        // Transición atómica anti-TOCTOU entre retorno de Checkout y webhook Stripe
        $db = \Config\Database::connect();
        $db->table('second_opinion_requests')
            ->where('id', (int) $soRequest['id'])
            ->where('status', SecondOpinionRequestModel::STATUS_AWAITING_PAYMENT)
            ->update([
                'stripe_payment_intent_id' => $details['payment_intent_id'] ?? $soRequest['stripe_payment_intent_id'],
                'stripe_payment_status'    => 'paid',
                'stripe_receipt_url'       => $details['receipt_url'] ?? $soRequest['stripe_receipt_url'],
                'paid_at'                  => date('Y-m-d H:i:s'),
                'status'                   => SecondOpinionRequestModel::STATUS_PAID_AWAITING_UPLOAD,
                'updated_at'               => date('Y-m-d H:i:s'),
            ]);

        if ($db->affectedRows() !== 1) {
            return;
        }

        $reqModel = model(SecondOpinionRequestModel::class);
        $updated  = $reqModel->find((int) $soRequest['id']) ?? $soRequest;

        AuditLogModel::record(
            'second_opinion.paid',
            null,
            null,
            "Pago Stripe confirmado para {$soRequest['tracking_code']} (" . SecondOpinionTariffModel::formatPrice((int) $soRequest['amount_cents'], (string) $soRequest['currency']) . ')',
            $this->request
        );

        (new NotificationService())->sendSecondOpinionPaidEmail($updated);
    }

    /**
     * Recibe un fragmento de archivo ZIP y lo guarda en disco temporal.
     *
     * @param array<string, mixed> $soRequest
     */
    private function handleZipChunk(array $soRequest): ResponseInterface
    {
        $uploadId    = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($this->request->getPost('upload_id') ?? ''));
        $chunkIndex  = (int) ($this->request->getPost('chunk_index') ?? -1);
        $totalChunks = (int) ($this->request->getPost('total_chunks') ?? 0);
        $file        = $this->request->getFile('chunk');

        if ($uploadId === '' || $chunkIndex < 0 || $totalChunks <= 0 || $totalChunks > 1000 || $chunkIndex >= $totalChunks || $file === null || ! $file->isValid()) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'        => false,
                'error'     => 'Fragmento inválido.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        if ($file->getSize() > 10 * 1024 * 1024) {
            return $this->response->setStatusCode(413)->setJSON([
                'ok'        => false,
                'error'     => 'El fragmento supera el tamaño máximo permitido (10 MB).',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $stageRoot = $this->stagingDir((string) $soRequest['public_token']);
        if (! is_dir($stageRoot)) {
            mkdir($stageRoot, 0775, true);
        }
        $chunkDir = $stageRoot . DIRECTORY_SEPARATOR . 'zip_' . $uploadId;
        if (! is_dir($chunkDir)) {
            // Limitar a un único upload_id activo por token para evitar acumulación de directorios huérfanos
            foreach (glob($stageRoot . DIRECTORY_SEPARATOR . 'zip_*') ?: [] as $oldDir) {
                if (is_dir($oldDir) && $oldDir !== $chunkDir) {
                    $this->removeDirectory($oldDir);
                }
            }
            mkdir($chunkDir, 0775, true);
        }

        $targetName = sprintf('chunk_%05d.part', $chunkIndex);
        $file->move($chunkDir, $targetName, true);

        return $this->response->setJSON([
            'ok'          => true,
            'chunk_index' => $chunkIndex,
            'csrf_hash'   => csrf_hash(),
        ]);
    }

    /**
     * Recibe un lote pequeño de archivos DICOM desde una carpeta de CD y los sube directo a Orthanc.
     *
     * @param array<string, mixed> $soRequest
     */
    private function handleDicomBatch(array $soRequest): ResponseInterface
    {
        $files = $this->request->getFileMultiple('files');
        if ($files === null || $files === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'        => false,
                'error'     => 'No se recibieron archivos en este lote.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $stageDir = $this->stagingDir((string) $soRequest['public_token']);
        if (! is_dir($stageDir)) {
            mkdir($stageDir, 0775, true);
        }
        $manifestFile = $stageDir . DIRECTORY_SEPARATOR . 'batch_manifest.json';
        $manifest     = is_file($manifestFile) ? (json_decode((string) file_get_contents($manifestFile), true) ?: []) : [];
        $cumFiles     = (int) ($manifest['uploaded'] ?? 0);
        $cumBytes     = (int) ($manifest['bytes'] ?? 0);

        if ($cumFiles >= self::MAX_ZIP_ENTRIES || $cumBytes >= self::MAX_ZIP_BYTES) {
            return $this->response->setStatusCode(413)->setJSON([
                'ok'        => false,
                'error'     => 'Se ha alcanzado el límite máximo de archivos o tamaño por solicitud.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $orthanc    = new OrthancClient();
        $uploaded   = 0;
        $skipped    = 0;
        $batchBytes = 0;
        $studyIds   = [];

        foreach ($files as $file) {
            $fSize = (int) $file->getSize();
            if (
                ! $file->isValid()
                || $fSize > self::MAX_SINGLE_DICOM_MB * 1024 * 1024
                || ($cumFiles + $uploaded) >= self::MAX_ZIP_ENTRIES
                || ($cumBytes + $batchBytes + $fSize) > self::MAX_ZIP_BYTES
            ) {
                $skipped++;
                continue;
            }

            $payload = @file_get_contents($file->getTempName());
            if ($payload === false || ! $this->looksLikeDicom($payload)) {
                $skipped++;
                continue;
            }

            $res = $orthanc->uploadDicom($payload);
            if ($res['ok']) {
                $uploaded++;
                $batchBytes += strlen($payload);
                if (! empty($res['data']['ParentStudy'])) {
                    $studyIds[(string) $res['data']['ParentStudy']] = true;
                }
            } else {
                $skipped++;
            }
        }

        $manifest['uploaded']  = $cumFiles + $uploaded;
        $manifest['bytes']     = $cumBytes + $batchBytes;
        $manifest['study_ids'] = array_values(array_unique(array_merge(
            (array) ($manifest['study_ids'] ?? []),
            array_keys($studyIds)
        )));

        file_put_contents($manifestFile, json_encode($manifest), LOCK_EX);

        return $this->response->setJSON([
            'ok'        => true,
            'uploaded'  => $uploaded,
            'skipped'   => $skipped,
            'total'     => $manifest['uploaded'],
            'csrf_hash' => csrf_hash(),
        ]);
    }

    /**
     * Descomprime un ZIP de forma segura (anti zip-bomb + filtro magic bytes DICM) y sube a Orthanc.
     *
     * @return array{uploaded: int, skipped: int, study_ids: list<string>, error?: string}
     */
    private function ingestZipSafe(OrthancClient $orthanc, string $zipPath): array
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return ['uploaded' => 0, 'skipped' => 0, 'study_ids' => [], 'error' => 'El archivo ZIP está dañado o no es válido.'];
        }

        $numFiles        = min($zip->numFiles, self::MAX_ZIP_ENTRIES);
        $uploaded        = 0;
        $skipped         = 0;
        $totalDecomp     = 0;
        $maxSingleBytes  = self::MAX_SINGLE_DICOM_MB * 1024 * 1024;
        $studyIds        = [];
        $ignoreExt       = ['exe', 'dll', 'bat', 'cmd', 'msi', 'sh', 'js', 'html', 'htm', 'css', 'txt', 'xml', 'json', 'ini', 'inf', 'ico', 'pdf', 'jpg', 'jpeg', 'png', 'bmp', 'gif', 'doc', 'docx'];

        for ($i = 0; $i < $numFiles; $i++) {
            if ($totalDecomp >= self::MAX_ZIP_BYTES) {
                break;
            }

            $stat = $zip->statIndex($i);
            if ($stat === false) {
                continue;
            }
            $name = (string) ($stat['name'] ?? '');
            if ($name === '' || str_ends_with($name, '/') || str_contains($name, '__MACOSX') || str_contains($name, '..')) {
                continue;
            }

            // Ignorar archivos demasiado pequeños (<132 bytes) o excesivamente grandes (>128 MB por instancia)
            $size = (int) ($stat['size'] ?? 0);
            if ($size < 132 || $size > $maxSingleBytes) {
                $skipped++;
                continue;
            }

            $base = strtoupper(basename($name));
            if ($base === 'DICOMDIR' || $base === 'AUTORUN.INF') {
                $skipped++;
                continue;
            }

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if ($ext !== '' && in_array($ext, $ignoreExt, true)) {
                $skipped++;
                continue;
            }

            // Verificar firma DICM en los primeros 132 bytes antes de descomprimir todo en memoria (anti zip-bomb)
            $stream = $zip->getStreamIndex($i);
            if ($stream === false) {
                $skipped++;
                continue;
            }

            $header = '';
            while (strlen($header) < 132 && ! feof($stream)) {
                $chunk = fread($stream, 132 - strlen($header));
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $header .= $chunk;
            }

            if (! $this->looksLikeDicom($header)) {
                fclose($stream);
                $skipped++;
                continue;
            }

            $content   = $header;
            $entryRead = strlen($header);
            $exceeded  = false;
            while (! feof($stream)) {
                $chunk = fread($stream, 65536);
                if ($chunk === false || $chunk === '') {
                    break;
                }
                $entryRead += strlen($chunk);
                if ($entryRead > $maxSingleBytes || ($totalDecomp + $entryRead) > self::MAX_ZIP_BYTES) {
                    $exceeded = true;
                    break;
                }
                $content .= $chunk;
            }
            fclose($stream);

            if ($exceeded) {
                $skipped++;
                continue;
            }

            $totalDecomp += $entryRead;
            $res = $orthanc->uploadDicom($content);
            if ($res['ok']) {
                $uploaded++;
                if (! empty($res['data']['ParentStudy'])) {
                    $studyIds[(string) $res['data']['ParentStudy']] = true;
                }
            } else {
                $skipped++;
            }
        }

        $zip->close();

        return [
            'uploaded'  => $uploaded,
            'skipped'   => $skipped,
            'study_ids' => array_keys($studyIds),
        ];
    }

    /**
     * Detecta si un buffer binario es un archivo DICOM (firma "DICM" en byte 128).
     */
    private function looksLikeDicom(string $bytes): bool
    {
        if (strlen($bytes) < 132) {
            return false;
        }

        return substr($bytes, 128, 4) === 'DICM';
    }

    /**
     * Registra el estudio subido en StudyModel con el motivo de consulta de la Segunda Opinión.
     *
     * @param array<string, mixed> $soRequest
     * @return array{study_uid: string, modality: string}|null
     */
    private function registerStudyFromSecondOpinion(OrthancClient $orthanc, string $orthancId, array $soRequest, ?int $centerId): ?array
    {
        $info = $orthanc->getStudy($orthancId);
        if ($info === null) {
            return null;
        }

        $tags     = $info['MainDicomTags'] ?? [];
        $patTags  = $info['PatientMainDicomTags'] ?? [];
        $studyUid = trim((string) ($tags['StudyInstanceUID'] ?? ''));
        if ($studyUid === '') {
            return null;
        }

        $enriched = $orthanc->enrichStudiesModalities([$info]);
        $modality = extract_study_modality($enriched[0] ?? $info);

        $notesHeader = sprintf(
            "[SOLICITUD ONLINE %s]\nSolicitante (%s): %s (%s)\nContratado: %s%s\n\nMotivo de consulta:\n%s",
            (string) $soRequest['tracking_code'],
            $soRequest['requester_type'] === 'doctor' ? 'Médico' : 'Paciente',
            (string) $soRequest['requester_name'],
            (string) $soRequest['requester_email'],
            (string) $soRequest['declared_modality'],
            ! empty($soRequest['declared_contrast']) ? ' con contraste' : ' sin contraste',
            (string) $soRequest['clinical_reason']
        );

        $studyModel = model(StudyModel::class);
        $existing   = $studyModel->findByStudyUid($studyUid);

        $payload = [
            'orthanc_id'        => $orthancId,
            'center_id'         => $centerId,
            'priority'          => 'normal',
            'modality'          => $modality !== 'DICOM' ? $modality : null,
            'patient_name'      => (string) ($patTags['PatientName'] ?? $soRequest['patient_name']),
            'study_description' => (string) ($tags['StudyDescription'] ?? ('Informe Online ' . $soRequest['declared_modality'])),
            'study_date'        => (string) ($tags['StudyDate'] ?? ''),
            'clinical_notes'    => $notesHeader,
        ];

        if ($existing === null) {
            $payload['study_instance_uid'] = $studyUid;
            $studyModel->insert($payload);
        } elseif ((string) ($soRequest['study_instance_uid'] ?? '') === $studyUid) {
            // Solo actualizar si el estudio ya estaba vinculado a esta misma solicitud online (reapertura)
            $studyModel->update((int) $existing['id'], $payload);
        } else {
            // Nunca sobrescribir metadatos ni centro de un estudio existente ajeno a esta solicitud
            return [
                'study_uid' => $studyUid,
                'modality'  => $modality,
                'conflict'  => true,
            ];
        }

        return [
            'study_uid' => $studyUid,
            'modality'  => $modality,
        ];
    }

    private function stagingDir(string $token): string
    {
        return WRITEPATH . 'uploads/second_opinion/' . preg_replace('/[^a-zA-Z0-9]/', '', $token);
    }

    private function removeDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        if ($items !== false) {
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $path = $dir . DIRECTORY_SEPARATOR . $item;
                if (is_dir($path)) {
                    $this->removeDirectory($path);
                } else {
                    @unlink($path);
                }
            }
        }

        @rmdir($dir);
    }
}

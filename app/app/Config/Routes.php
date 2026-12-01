<?php

use App\Controllers\Api\IngestController;
use App\Controllers\AuditController;
use App\Controllers\BillingController;
use App\Controllers\CenterController;
use App\Controllers\DashboardController;
use App\Controllers\DicomAuthController;
use App\Controllers\HealthController;
use App\Controllers\PatientAccessController;
use App\Controllers\ProfileController;
use App\Controllers\ReportController;
use App\Controllers\SecondOpinionController;
use App\Controllers\SecondOpinionPublicController;
use App\Controllers\SettingController;
use App\Controllers\StudyController;
use App\Controllers\TemplateController;
use App\Controllers\UserController;
use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->setAutoRoute(false);

service('auth')->routes($routes);

// Healthcheck para monitoreo / reverse proxy
$routes->get('health', [HealthController::class, 'index']);

// Endpoint de ingesta DICOM por HTTPS para gateways de centros médicos (Bearer Token)
$routes->post('api/ingest/dicom', [IngestController::class, 'dicom']);

// Endpoint interno para Nginx auth_request (/dicom-web/)
$routes->get('_dicom_auth', [DicomAuthController::class, 'check']);

// Acceso público para pacientes mediante Magic Link + Documento + Fecha de nacimiento
$routes->get('paciente/(:segment)', [PatientAccessController::class, 'publicView']);
$routes->post('paciente/(:segment)/verify', [PatientAccessController::class, 'verify']);
$routes->get('paciente/(:segment)/report', [PatientAccessController::class, 'reportPdf']);
$routes->get('paciente/(:segment)/download', [PatientAccessController::class, 'downloadZip']);
$routes->post('paciente/(:segment)/logout', [PatientAccessController::class, 'logout']);

// Portal público de solicitud de informe radiológico (pago Stripe + subida CD/ZIP)
$routes->get('request-report', [SecondOpinionPublicController::class, 'index']);
$routes->post('request-report/checkout', [SecondOpinionPublicController::class, 'checkout']);
$routes->get('request-report/s/(:segment)', [SecondOpinionPublicController::class, 'status']);
$routes->post('request-report/s/(:segment)/pay', [SecondOpinionPublicController::class, 'retryPayment']);
$routes->post('request-report/s/(:segment)/chunk', [SecondOpinionPublicController::class, 'uploadChunk']);
$routes->post('request-report/s/(:segment)/finalize', [SecondOpinionPublicController::class, 'finalizeUpload']);
$routes->post('api/webhooks/stripe', [SecondOpinionPublicController::class, 'webhook']);

$routes->group('', ['filter' => 'session'], static function ($routes) {
    $routes->get('/', [DashboardController::class, 'index']);
    $routes->get('dashboard/metrics', [DashboardController::class, 'metrics']);

    // Estudios
    $routes->get('studies', [StudyController::class, 'index']);
    $routes->get('studies/upload', [StudyController::class, 'uploadForm']);
    $routes->post('studies/upload', [StudyController::class, 'upload']);
    $routes->post('studies/assign', [StudyController::class, 'assignPatient']);
    $routes->get('studies/case/(:segment)', [StudyController::class, 'caseView']);
    $routes->post('studies/case/(:segment)', [StudyController::class, 'updateCase']);
    $routes->post('studies/case/(:segment)/notify-doctor', [StudyController::class, 'notifyAssignedDoctor']);
    $routes->get('studies/case/(:segment)/dicom', [StudyController::class, 'editDicom']);
    $routes->post('studies/case/(:segment)/patient-dicom', [StudyController::class, 'updateDicomPatient']);
    $routes->post('studies/case/(:segment)/notes', [StudyController::class, 'updateNotes']);
    $routes->post('studies/attachment/(:segment)', [StudyController::class, 'uploadAttachment']);
    $routes->post('studies/attachment/(:num)/delete', [StudyController::class, 'deleteAttachment']);
    $routes->get('studies/attachment/(:num)', [StudyController::class, 'downloadAttachment']);
    $routes->get('studies/dicom-doc/(:segment)/(:segment)', [StudyController::class, 'downloadDicomDocument']);
    $routes->post('studies/dicom-doc/(:segment)/(:segment)/delete', [StudyController::class, 'deleteDicomDocument']);
    $routes->get('studies/download/(:segment)', [StudyController::class, 'downloadZip']);
    $routes->post('studies/send/(:segment)', [StudyController::class, 'sendToNode']);
    $routes->post('studies/delete/(:segment)', [StudyController::class, 'delete']);

    // Acceso para pacientes (Magic Link + Documento + Fecha de nacimiento)
    $routes->get('studies/patient-access/(:segment)/create', [PatientAccessController::class, 'createForm']);
    $routes->get('studies/patient-access/(:num)/edit', [PatientAccessController::class, 'editForm']);
    $routes->post('studies/patient-access/(:num)/update', [PatientAccessController::class, 'update']);
    $routes->get('studies/patient-access/(:segment)', [PatientAccessController::class, 'manage']);
    $routes->post('studies/patient-access', [PatientAccessController::class, 'create']);
    $routes->post('studies/patient-access/(:num)/resend-email', [PatientAccessController::class, 'resendEmail']);
    $routes->post('studies/patient-access/(:num)/revoke', [PatientAccessController::class, 'revoke']);
    $routes->post('studies/patient-access/(:num)/delete', [PatientAccessController::class, 'delete']);

    // Informes médicos (Worklist + Editor + PDF)
    $routes->get('reports', [ReportController::class, 'index']);
    $routes->get('reports/edit/(:segment)', [ReportController::class, 'edit']);
    $routes->post('reports/save/(:segment)', [ReportController::class, 'save']);
    $routes->post('reports/delete/(:segment)', [ReportController::class, 'delete']);
    $routes->post('reports/transcribe', [ReportController::class, 'transcribe']);
    $routes->post('reports/ai-assist', [ReportController::class, 'aiAssist']);
    $routes->post('reports/import-pdf/(:segment)', [ReportController::class, 'importPdf']);
    $routes->post('reports/preview/(:segment)', [ReportController::class, 'preview']);
    $routes->get('reports/pdf/(:segment)', [ReportController::class, 'pdf']);
    $routes->post('reports/key-images/(:segment)/upload', [ReportController::class, 'uploadKeyImage']);
    $routes->post('reports/key-images/(:num)/caption', [ReportController::class, 'updateKeyImageCaption']);
    $routes->post('reports/key-images/(:segment)/reorder', [ReportController::class, 'reorderKeyImages']);
    $routes->post('reports/key-images/(:num)/delete', [ReportController::class, 'deleteKeyImage']);
    $routes->get('reports/key-images/(:num)', [ReportController::class, 'serveKeyImage']);

    // Plantillas personales por médico
    $routes->get('templates', [TemplateController::class, 'index']);
    $routes->get('templates/create', [TemplateController::class, 'create']);
    $routes->post('templates', [TemplateController::class, 'store']);
    $routes->get('templates/edit/(:num)', [TemplateController::class, 'edit']);
    $routes->post('templates/update/(:num)', [TemplateController::class, 'update']);
    $routes->post('templates/delete/(:num)', [TemplateController::class, 'delete']);

    // Liquidación / Facturación mensual y Tarifario
    $routes->get('billing', [BillingController::class, 'index']);
    $routes->get('billing/export/excel', [BillingController::class, 'exportExcel']);
    $routes->get('billing/tariffs', [BillingController::class, 'tariffs']);
    $routes->get('billing/tariffs/create', [BillingController::class, 'createTariff']);
    $routes->post('billing/tariffs', [BillingController::class, 'storeTariff']);
    $routes->get('billing/tariffs/edit/(:num)', [BillingController::class, 'editTariff']);
    $routes->post('billing/tariffs/update/(:num)', [BillingController::class, 'updateTariff']);
    $routes->post('billing/tariffs/delete/(:num)', [BillingController::class, 'deleteTariff']);

    // Bandeja interna y tarifas del portal de Solicitudes Online
    $routes->get('second-opinion', [SecondOpinionController::class, 'index']);
    $routes->get('second-opinion/tariffs', [SecondOpinionController::class, 'tariffs']);
    $routes->post('second-opinion/tariffs/(:num)', [SecondOpinionController::class, 'updateTariff']);
    $routes->get('second-opinion/(:num)', [SecondOpinionController::class, 'show']);
    $routes->post('second-opinion/(:num)/assign', [SecondOpinionController::class, 'assign']);
    $routes->post('second-opinion/(:num)/reopen-upload', [SecondOpinionController::class, 'reopenUpload']);
    $routes->post('second-opinion/(:num)/resend-upload-link', [SecondOpinionController::class, 'resendUploadLink']);
    $routes->post('second-opinion/(:num)/deliver', [SecondOpinionController::class, 'deliver']);
    $routes->post('second-opinion/(:num)/refund', [SecondOpinionController::class, 'refund']);
    $routes->post('second-opinion/(:num)/notes', [SecondOpinionController::class, 'updateNotes']);
    $routes->post('second-opinion/(:num)/delete', [SecondOpinionController::class, 'delete']);

    // Perfil de usuario y firma médica
    $routes->get('profile', [ProfileController::class, 'index']);
    $routes->post('profile', [ProfileController::class, 'update']);
    $routes->post('profile/password', [ProfileController::class, 'updatePassword']);
    $routes->get('profile/signature', [ProfileController::class, 'signature']);

    // Administración
    $routes->get('users', [UserController::class, 'index']);
    $routes->get('users/create', [UserController::class, 'create']);
    $routes->post('users', [UserController::class, 'store']);
    $routes->get('users/edit/(:num)', [UserController::class, 'edit']);
    $routes->post('users/update/(:num)', [UserController::class, 'update']);
    $routes->post('users/delete/(:num)', [UserController::class, 'delete']);
    $routes->get('centers', [CenterController::class, 'index']);
    $routes->get('centers/create', [CenterController::class, 'create']);
    $routes->post('centers', [CenterController::class, 'store']);
    $routes->get('centers/edit/(:num)', [CenterController::class, 'edit']);
    $routes->post('centers/update/(:num)', [CenterController::class, 'update']);
    $routes->post('centers/test-connection/(:num)', [CenterController::class, 'testConnection']);
    $routes->post('centers/rotate-token/(:num)', [CenterController::class, 'rotateToken']);
    $routes->post('centers/delete/(:num)', [CenterController::class, 'delete']);
    $routes->get('audit', [AuditController::class, 'index']);
    $routes->get('settings', [SettingController::class, 'index']);
    $routes->post('settings/pacs', [SettingController::class, 'savePacs']);
    $routes->post('settings/smtp', [SettingController::class, 'saveSmtp']);
    $routes->post('settings/smtp-options', [SettingController::class, 'saveSmtpOptions']);
    $routes->post('settings/test-email', [SettingController::class, 'testEmail']);
    $routes->post('settings/ai', [SettingController::class, 'saveAi']);
    $routes->post('settings/test-ai', [SettingController::class, 'testAi']);
    $routes->get('settings/ollama-models', [SettingController::class, 'ollamaModels']);
    $routes->get('settings/lmstudio-models', [SettingController::class, 'lmstudioModels']);
    $routes->post('settings/cloud-models', [SettingController::class, 'cloudModels']);
    $routes->post('settings/second-opinion', [SettingController::class, 'saveSecondOpinion']);
    $routes->post('settings/test-stripe', [SettingController::class, 'testStripe']);
    $routes->post('settings/clear-temp', [SettingController::class, 'clearTemp']);
});

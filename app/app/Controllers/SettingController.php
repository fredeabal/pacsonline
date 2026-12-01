<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\AiAssistantService;
use App\Libraries\NotificationService;
use App\Libraries\OrthancClient;
use App\Libraries\StripeService;
use App\Models\AuditLogModel;
use App\Models\MedicalCenterModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/////////////////////////////////////////////////////////////////////////////////
// Configuración general de la plataforma, correo/SMTP y estado de Orthanc.    //
/////////////////////////////////////////////////////////////////////////////////
class SettingController extends BaseController
{
    /////////////////////////////////////////////////////////////////////////////
    // Muestra la pantalla de ajustes (SMTP, estado PACS y respaldos).         //
    /////////////////////////////////////////////////////////////////////////////
    public function index(): string|RedirectResponse
    {
        if (! auth()->user()?->can('settings.manage')) {
            return redirect()->to('/')->with('error', 'Sin permiso.');
        }

        $settings   = service('settings');
        $orthanc    = new OrthancClient();
        $currentTab = (string) ($this->request->getGet('tab') ?? 'pacs');
        if (! in_array($currentTab, ['pacs', 'smtp', 'ai', 'second_opinion', 'audit', 'maintenance'], true)) {
            $currentTab = 'pacs';
        }

        $tempBytes = 0;
        foreach (['cache', 'logs', 'session', 'debugbar'] as $dir) {
            $tempBytes += $this->writableDirSize(WRITEPATH . $dir);
        }
        $tempSizeFormatted = $this->formatBytes($tempBytes);

        $pacsAet  = (string) (getenv('ORTHANC_AET') ?: 'PACSONLINE');
        $pacsPort = (int) (getenv('ORTHANC_DICOM_PORT') ?: getenv('DICOM_PORT') ?: 4242);

        $auditFilters = [
            'category' => (string) ($this->request->getGet('category') ?? 'all'),
            'date'     => (string) ($this->request->getGet('date') ?? 'all'),
            'q'        => (string) ($this->request->getGet('q') ?? ''),
        ];
        $auditPage = max(1, (int) ($this->request->getGet('page') ?? 1));
        $auditData = model(AuditLogModel::class)->paginatedWithUsers($auditFilters, 50, $auditPage);

        return view('settings/index', [
            'title'             => 'Configuración | PACSLine',
            'currentTab'        => $currentTab,
            'orthancAlive'      => $orthanc->isAlive(),
            'pacsAet'           => $pacsAet,
            'pacsPort'          => $pacsPort,
            'tempSizeFormatted' => $tempSizeFormatted,
            'logs'              => $auditData['logs'],
            'auditData'         => $auditData,
            'auditFilters'      => $auditFilters,
            'ai'                => (new AiAssistantService())->getConfig(),
            'aiPresets'         => AiAssistantService::cloudPresets(),
            'pacs'              => [
                'attachReportPdf' => (bool) $settings->get('Pacs.attachReportPdf'),
            ],
            'smtp'         => [
                'enabled'   => (bool) $settings->get('Smtp.enabled'),
                'host'      => (string) ($settings->get('Smtp.host') ?? ''),
                'port'      => (int) ($settings->get('Smtp.port') ?? 587),
                'user'      => (string) ($settings->get('Smtp.user') ?? ''),
                'hasPass'   => ! empty($settings->get('Smtp.pass')),
                'crypto'    => (string) ($settings->get('Smtp.crypto') ?? 'tls'),
                'fromEmail' => (string) ($settings->get('Smtp.fromEmail') ?? ''),
                'fromName'  => (string) ($settings->get('Smtp.fromName') ?? 'PACSLine'),
            ],
            'centers'       => model(MedicalCenterModel::class)->where('active', 1)->orderBy('name', 'ASC')->findAll(),
            'secondOpinion' => [
                'enabled'              => (bool) $settings->get('SecondOpinion.enabled'),
                'stripeMode'           => (string) ($settings->get('SecondOpinion.stripeMode') ?? 'test'),
                'stripePublishableKey' => (string) ($settings->get('SecondOpinion.stripePublishableKey') ?? ''),
                'hasSecretKey'         => ! empty($settings->get('SecondOpinion.stripeSecretKey')),
                'hasWebhookSecret'     => ! empty($settings->get('SecondOpinion.stripeWebhookSecret')),
                'defaultCenterId'      => (int) ($settings->get('SecondOpinion.defaultCenterId') ?? 0),
                'notifyEmail'          => (string) ($settings->get('SecondOpinion.notifyEmail') ?? ''),
                'consentVersion'       => (string) ($settings->get('SecondOpinion.consentVersion') ?? 'v1.0'),
                'consentText'          => (string) ($settings->get('SecondOpinion.consentText') ?? 'Autorizo el tratamiento confidencial de mis datos clínicos e imágenes médicas DICOM con el único fin de emitir un informe radiológico por un médico especialista. Comprendo que este servicio complementa y no sustituye la atención médica presencial de urgencia.'),
            ],
        ]);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Guarda las opciones y automatizaciones del servidor PACS.               //
    /////////////////////////////////////////////////////////////////////////////
    public function savePacs(): RedirectResponse
    {
        if (! auth()->user()?->can('settings.manage')) {
            return redirect()->to('/')->with('error', 'Sin permiso.');
        }

        $settings        = service('settings');
        $attachReportPdf = (bool) $this->request->getPost('attach_report_pdf');

        $settings->set('Pacs.attachReportPdf', $attachReportPdf);

        AuditLogModel::record(
            'settings.pacs_updated',
            null,
            null,
            'Opciones PACS actualizadas (adjuntar informe PDF DICOM: ' . ($attachReportPdf ? 'activado' : 'desactivado') . ')',
            $this->request
        );

        return redirect()->to('/settings?tab=pacs')->with('message', 'Opciones del PACS guardadas.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Guarda la configuración del servidor SMTP para notificaciones.          //
    /////////////////////////////////////////////////////////////////////////////
    public function saveSmtp(): RedirectResponse
    {
        if (! auth()->user()?->can('settings.manage')) {
            return redirect()->to('/')->with('error', 'Sin permiso.');
        }

        $rules = [
            'host' => [
                'label' => 'Servidor SMTP',
                'rules' => 'required|max_length[255]',
            ],
            'port' => [
                'label' => 'Puerto',
                'rules' => 'required|integer|greater_than[0]|less_than_equal_to[65535]',
            ],
            'user' => [
                'label' => 'Usuario',
                'rules' => 'permit_empty|max_length[255]',
            ],
            'pass' => [
                'label' => 'Contraseña',
                'rules' => 'permit_empty|max_length[255]',
            ],
            'crypto' => [
                'label' => 'Cifrado',
                'rules' => 'required|in_list[tls,ssl,none]',
            ],
            'from_email' => [
                'label' => 'Correo remitente',
                'rules' => 'required|valid_email',
            ],
            'from_name' => [
                'label' => 'Nombre remitente',
                'rules' => 'required|max_length[100]',
            ],
        ];

        if (! $this->validateData($this->request->getPost(), $rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data     = $this->validator->getValidated();
        $settings = service('settings');

        $settings->set('Smtp.host', $data['host']);
        $settings->set('Smtp.port', (int) $data['port']);
        $settings->set('Smtp.user', $data['user']);
        if (! empty($data['pass'])) {
            $settings->set('Smtp.pass', $data['pass']);
        }
        $settings->set('Smtp.crypto', $data['crypto'] === 'none' ? '' : $data['crypto']);
        $settings->set('Smtp.fromEmail', $data['from_email']);
        $settings->set('Smtp.fromName', $data['from_name']);

        AuditLogModel::record('settings.smtp_updated', null, null, 'Configuración SMTP actualizada', $this->request);

        return redirect()->to('/settings?tab=smtp')->with('message', 'Configuración SMTP guardada.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Guarda las opciones de notificaciones por correo.                       //
    /////////////////////////////////////////////////////////////////////////////
    public function saveSmtpOptions(): RedirectResponse
    {
        if (! auth()->user()?->can('settings.manage')) {
            return redirect()->to('/')->with('error', 'Sin permiso.');
        }

        $settings = service('settings');
        $enabled  = (bool) $this->request->getPost('enabled');

        $settings->set('Smtp.enabled', $enabled);

        AuditLogModel::record(
            'settings.smtp_options_updated',
            null,
            null,
            'Opciones de correo actualizadas (notificación automática al paciente: ' . ($enabled ? 'activada' : 'desactivada') . ')',
            $this->request
        );

        return redirect()->to('/settings?tab=smtp')->with('message', 'Opciones de correo guardadas.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Envía un correo de prueba para verificar los ajustes SMTP guardados.    //
    /////////////////////////////////////////////////////////////////////////////
    public function testEmail(): RedirectResponse
    {
        if (! auth()->user()?->can('settings.manage')) {
            return redirect()->to('/')->with('error', 'Sin permiso.');
        }

        $rules = [
            'test_email' => [
                'label' => 'Correo de prueba',
                'rules' => 'required|valid_email',
            ],
        ];
        if (! $this->validateData($this->request->getPost(), $rules)) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }

        $to  = (string) $this->validator->getValidated()['test_email'];
        $res = (new NotificationService())->sendTestEmail($to);

        if ($res['ok']) {
            return redirect()->to('/settings?tab=smtp')->with('message', 'Correo enviado a ' . $to . '.');
        }

        return redirect()->to('/settings?tab=smtp')->with('error', 'Error al enviar correo. Revisa el SMTP.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Guarda la configuración del asistente de IA (Cloud API u Ollama local). //
    /////////////////////////////////////////////////////////////////////////////
    public function saveAi(): RedirectResponse
    {
        if (! auth()->user()?->can('settings.manage')) {
            return redirect()->to('/')->with('error', 'Sin permiso.');
        }

        $provider = (string) ($this->request->getPost('provider') ?? 'cloud');
        if (! in_array($provider, ['cloud', 'ollama', 'lmstudio'], true)) {
            $provider = 'cloud';
        }

        $rules = [
            'provider'       => ['label' => 'Modo de IA', 'rules' => 'required|in_list[cloud,ollama,lmstudio]'],
            'cloud_preset'   => ['label' => 'Proveedor Cloud', 'rules' => 'permit_empty|in_list[gemini,openai,groq,custom]'],
            'cloud_url'      => ['label' => 'URL API Cloud', 'rules' => ($provider === 'cloud' ? 'required|' : 'permit_empty|') . 'valid_url_strict|max_length[255]'],
            'cloud_model'    => ['label' => 'Modelo Cloud', 'rules' => ($provider === 'cloud' ? 'required|' : 'permit_empty|') . 'max_length[120]'],
            'cloud_key'      => ['label' => 'API Key', 'rules' => 'permit_empty|max_length[255]'],
            'ollama_url'     => ['label' => 'URL de Ollama', 'rules' => ($provider === 'ollama' ? 'required|' : 'permit_empty|') . 'valid_url_strict|max_length[255]'],
            'ollama_model'   => ['label' => 'Modelo de Ollama', 'rules' => ($provider === 'ollama' ? 'required|' : 'permit_empty|') . 'max_length[120]'],
            'lmstudio_url'   => ['label' => 'URL de LM Studio', 'rules' => ($provider === 'lmstudio' ? 'required|' : 'permit_empty|') . 'valid_url_strict|max_length[255]'],
            'lmstudio_model' => ['label' => 'Modelo de LM Studio', 'rules' => ($provider === 'lmstudio' ? 'required|' : 'permit_empty|') . 'max_length[120]'],
        ];

        if (! $this->validateData($this->request->getPost(), $rules)) {
            return redirect()->to('/settings?tab=ai')->withInput()->with('errors', $this->validator->getErrors());
        }

        $data     = $this->validator->getValidated();
        $settings = service('settings');

        $settings->set('Ai.enabled', (bool) $this->request->getPost('enabled'));
        $settings->set('Ai.provider', $data['provider']);
        $settings->set('Ai.cloudPreset', (string) ($data['cloud_preset'] ?: 'gemini'));
        $settings->set('Ai.cloudUrl', rtrim((string) $data['cloud_url'], '/'));
        $settings->set('Ai.cloudModel', trim((string) $data['cloud_model']));
        if (! empty($data['cloud_key'])) {
            $settings->set('Ai.cloudApiKey', trim((string) $data['cloud_key']));
        }
        $settings->set('Ai.ollamaUrl', rtrim((string) $data['ollama_url'], '/'));
        $settings->set('Ai.ollamaModel', trim((string) $data['ollama_model']));
        $settings->set('Ai.lmstudioUrl', rtrim((string) ($data['lmstudio_url'] ?? ''), '/'));
        $settings->set('Ai.lmstudioModel', trim((string) ($data['lmstudio_model'] ?? '')));

        AuditLogModel::record('settings.ai_updated', null, null, 'Configuración de Asistente IA actualizada (' . $data['provider'] . ')', $this->request);

        return redirect()->to('/settings?tab=ai')->with('message', 'Configuración de Asistente IA guardada.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Prueba la conexión con el proveedor de IA configurado.                  //
    /////////////////////////////////////////////////////////////////////////////
    public function testAi(): RedirectResponse
    {
        if (! auth()->user()?->can('settings.manage')) {
            return redirect()->to('/')->with('error', 'Sin permiso.');
        }

        @set_time_limit(130);
        $res = (new AiAssistantService())->testConnection();

        if ($res['ok']) {
            return redirect()->to('/settings?tab=ai')->with('message', $res['message']);
        }

        return redirect()->to('/settings?tab=ai')->with('error', $res['message']);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Devuelve en JSON los modelos instalados en la URL de Ollama indicada.   //
    /////////////////////////////////////////////////////////////////////////////
    public function ollamaModels(): ResponseInterface
    {
        if (! auth()->user()?->can('settings.manage')) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'models' => [], 'error' => 'Sin permiso.']);
        }

        $url = (string) ($this->request->getGet('url') ?? '');
        $res = (new AiAssistantService())->listOllamaModels($url);

        return $this->response->setJSON($res);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Devuelve en JSON los modelos disponibles en la URL de LM Studio.        //
    /////////////////////////////////////////////////////////////////////////////
    public function lmstudioModels(): ResponseInterface
    {
        if (! auth()->user()?->can('settings.manage')) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'models' => [], 'error' => 'Sin permiso.']);
        }

        $url = (string) ($this->request->getGet('url') ?? '');
        $res = (new AiAssistantService())->listLmStudioModels($url);

        return $this->response->setJSON($res);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Devuelve en JSON los modelos disponibles en la API Cloud configurada.   //
    /////////////////////////////////////////////////////////////////////////////
    public function cloudModels(): ResponseInterface
    {
        if (! auth()->user()?->can('settings.manage')) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'        => false,
                'models'    => [],
                'error'     => 'Sin permiso.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $url = (string) ($this->request->getPost('url') ?? '');
        $key = (string) ($this->request->getPost('api_key') ?? '');
        $res = (new AiAssistantService())->listCloudModels($url, $key);
        $res['csrf_hash'] = csrf_hash();

        return $this->response->setJSON($res);
    }

    /////////////////////////////////////////////////////////////////////////////
    // Limpia logs, sesiones antiguas, caché y debugbar de CodeIgniter 4.      //
    /////////////////////////////////////////////////////////////////////////////
    public function clearTemp(): RedirectResponse
    {
        if (! auth()->user()?->can('settings.manage')) {
            return redirect()->to('/')->with('error', 'Sin permiso.');
        }

        cache()->clean();

        $activeSessionFile = '';
        $sid               = session_id();
        if ($sid !== '') {
            $activeSessionFile = config('Session')->cookieName . $sid;
        }

        $targets = [
            'cache'    => [],
            'logs'     => [],
            'debugbar' => [],
            'session'  => $activeSessionFile !== '' ? [$activeSessionFile] : [],
        ];

        $totalFiles = 0;
        $totalBytes = 0;

        foreach ($targets as $dir => $exclude) {
            $stats       = $this->clearWritableDirectory(WRITEPATH . $dir, $exclude);
            $totalFiles += $stats['files'];
            $totalBytes += $stats['bytes'];
        }

        $freedFormatted = $this->formatBytes($totalBytes);
        AuditLogModel::record(
            'settings.temp_cleared',
            null,
            null,
            "Limpieza CI4: {$totalFiles} archivos eliminados ({$freedFormatted})",
            $this->request
        );

        return redirect()->to('/settings?tab=maintenance')
            ->with('message', "Limpieza completada: {$totalFiles} archivo(s) eliminado(s), {$freedFormatted} liberados (sesión activa conservada).");
    }

    /**
     * Elimina archivos temporales de un subdirectorio de writable/ conservando archivos base.
     *
     * @param list<string> $exclude
     *
     * @return array{files: int, bytes: int}
     */
    private function clearWritableDirectory(string $dir, array $exclude = []): array
    {
        if (! is_dir($dir)) {
            return ['files' => 0, 'bytes' => 0];
        }

        $protected = array_merge(['.', '..', 'index.html', '.htaccess', '.gitkeep'], $exclude);
        $files     = 0;
        $bytes     = 0;

        $entries = scandir($dir);
        if ($entries === false) {
            return ['files' => 0, 'bytes' => 0];
        }

        foreach ($entries as $entry) {
            if (in_array($entry, $protected, true)) {
                continue;
            }

            $path = $dir . DIRECTORY_SEPARATOR . $entry;
            if (! is_file($path)) {
                continue;
            }

            $size = (int) @filesize($path);
            if (@unlink($path)) {
                $files++;
                $bytes += $size;
            }
        }

        return ['files' => $files, 'bytes' => $bytes];
    }

    /**
     * Calcula el tamaño en bytes de los archivos limpiables en un subdirectorio de writable/.
     */
    private function writableDirSize(string $dir): int
    {
        if (! is_dir($dir)) {
            return 0;
        }

        $protected = ['.', '..', 'index.html', '.htaccess', '.gitkeep'];
        $entries   = scandir($dir);
        if ($entries === false) {
            return 0;
        }

        $bytes = 0;
        foreach ($entries as $entry) {
            if (in_array($entry, $protected, true)) {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $entry;
            if (is_file($path)) {
                $bytes += (int) @filesize($path);
            }
        }

        return $bytes;
    }

    /**
     * Formatea un tamaño en bytes a KB o MB legibles.
     */
    private function formatBytes(int $bytes): string
    {
        return $bytes >= 1048576
            ? number_format($bytes / 1048576, 2) . ' MB'
            : number_format($bytes / 1024, 1) . ' KB';
    }

    /////////////////////////////////////////////////////////////////////////////
    // Guarda configuración del portal de Segunda Opinión y credenciales Stripe.
    /////////////////////////////////////////////////////////////////////////////
    public function saveSecondOpinion(): RedirectResponse
    {
        if (! auth()->user()?->can('settings.manage')) {
            return redirect()->to('/')->with('error', 'Sin permiso.');
        }

        $rules = [
            'stripe_mode'            => 'required|in_list[test,live]',
            'stripe_publishable_key' => 'permit_empty|max_length[255]',
            'stripe_secret_key'      => 'permit_empty|max_length[255]',
            'stripe_webhook_secret'  => 'permit_empty|max_length[255]',
            'default_center_id'      => 'permit_empty|integer',
            'notify_email'           => 'permit_empty|valid_email|max_length[180]',
            'consent_version'        => 'required|max_length[32]',
            'consent_text'           => 'required|max_length[4000]',
        ];

        if (! $this->validateData($this->request->getPost(), $rules)) {
            return redirect()->to('/settings?tab=second_opinion')->with('errors', $this->validator->getErrors());
        }

        $data     = $this->validator->getValidated();
        $settings = service('settings');
        $enabled  = (bool) $this->request->getPost('enabled');

        $settings->set('SecondOpinion.enabled', $enabled);
        $settings->set('SecondOpinion.stripeMode', $data['stripe_mode']);
        $settings->set('SecondOpinion.stripePublishableKey', trim((string) ($data['stripe_publishable_key'] ?? '')));
        if (! empty($data['stripe_secret_key'])) {
            $settings->set('SecondOpinion.stripeSecretKey', trim((string) $data['stripe_secret_key']));
        }
        if (! empty($data['stripe_webhook_secret'])) {
            $settings->set('SecondOpinion.stripeWebhookSecret', trim((string) $data['stripe_webhook_secret']));
        }
        $settings->set('SecondOpinion.defaultCenterId', ! empty($data['default_center_id']) ? (int) $data['default_center_id'] : 0);
        $settings->set('SecondOpinion.notifyEmail', trim((string) ($data['notify_email'] ?? '')));
        $settings->set('SecondOpinion.consentVersion', trim((string) $data['consent_version']));
        $settings->set('SecondOpinion.consentText', trim((string) $data['consent_text']));

        AuditLogModel::record(
            'settings.second_opinion_updated',
            null,
            null,
            'Portal de Segunda Opinión actualizado (activo: ' . ($enabled ? 'sí' : 'no') . ', modo Stripe: ' . $data['stripe_mode'] . ')',
            $this->request
        );

        return redirect()->to('/settings?tab=second_opinion')->with('message', 'Configuración del Portal de Solicitudes y Stripe guardada.');
    }

    /////////////////////////////////////////////////////////////////////////////
    // Prueba la conectividad con Stripe usando la Secret Key guardada.        //
    /////////////////////////////////////////////////////////////////////////////
    public function testStripe(): RedirectResponse
    {
        if (! auth()->user()?->can('settings.manage')) {
            return redirect()->to('/')->with('error', 'Sin permiso.');
        }

        $result = (new StripeService())->testConnection();
        if ($result['ok']) {
            return redirect()->to('/settings?tab=second_opinion')->with('message', $result['message']);
        }

        return redirect()->to('/settings?tab=second_opinion')->with('error', $result['message']);
    }
}

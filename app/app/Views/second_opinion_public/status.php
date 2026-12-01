<?php
use App\Models\SecondOpinionRequestModel;
use App\Models\SecondOpinionTariffModel;

$status   = (string) $soRequest['status'];
$meta     = SecondOpinionRequestModel::statusMeta($status);
$priceStr = SecondOpinionTariffModel::formatPrice((int) $soRequest['amount_cents'], (string) ($soRequest['currency'] ?: 'EUR'));
$token    = (string) $soRequest['public_token'];
$tariffLabel = (string) ($tariff['label'] ?? ($soRequest['declared_modality'] . (! empty($soRequest['declared_contrast']) ? ' con contraste' : ' sin contraste')));

$summaryBox = static function (string $icon, string $label, string $value, ?string $extraHtml = null): string {
    return '<div class="p-3 rounded-2 border border-primary-subtle h-100">'
        . '<span class="text-primary text-uppercase fw-semibold d-flex align-items-center gap-1 mb-1" style="font-size: 0.7rem; letter-spacing: 0.05em;">'
        . '<i class="ti ti-' . esc($icon, 'attr') . '"></i> ' . esc($label) . '</span>'
        . '<span class="fw-semibold text-body fs-3 text-truncate d-block" title="' . esc($value, 'attr') . '">' . esc($value) . '</span>'
        . ($extraHtml ?? '')
        . '</div>';
};
?>
<!DOCTYPE html>
<html lang="es" dir="ltr" data-bs-theme="light" data-color-theme="Blue_Theme" data-layout="horizontal">
<head>
  <script {csp-script-nonce}>
    (function() {
      var saved = localStorage.getItem('theme');
      var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
      document.documentElement.setAttribute('data-bs-theme', theme);
    })();
  </script>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
  <meta name="robots" content="noindex, nofollow" />
  <meta name="referrer" content="no-referrer" />
  <title><?= esc($title) ?></title>
  <meta name="theme-color" content="#5d87ff" />
  <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logos/favicon.svg') ?>" />
  <link rel="alternate icon" type="image/png" href="<?= base_url('assets/images/logos/favicon.png') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/styles.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/styles.css') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/custom.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/custom.css') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/libs/sweetalert2/dist/sweetalert2.min.css') ?>" />
  <style>
    .so-shell { width: 100%; max-width: 1200px; margin: 0 auto; padding-left: 16px; padding-right: 16px; }
    .so-shell .navbar { max-width: 100% !important; width: 100%; margin: 0 !important; }
    .so-brand-logo { height: 44px; width: auto; }
    @media (max-width: 767.98px) {
      .so-shell { padding-left: 10px; padding-right: 10px; }
    }
    @media (max-width: 575.98px) {
      .so-shell { padding-left: 8px; padding-right: 8px; }
      .so-shell .card-header { padding: 12px 14px; }
      .so-shell .card-body { padding: 14px; }
      .so-brand-logo { height: 34px; }
    }
  </style>
</head>
<body class="min-vh-100 d-flex flex-column">

  <!-- Barra superior estilo Modernize (idéntica a Portal de Resultados) -->
  <header class="sticky-top border-bottom" style="background-color: var(--bs-body-bg);">
    <div class="so-shell py-2">
      <nav class="navbar navbar-expand p-0">
        <div class="d-flex align-items-center gap-3 text-nowrap min-w-0">
          <img src="<?= base_url('assets/images/logos/pacs_line_logo_light.svg') ?>?v=<?= filemtime(FCPATH . 'assets/images/logos/pacs_line_logo_light.svg') ?>" class="light-logo so-brand-logo" alt="PACSLine" />
          <img src="<?= base_url('assets/images/logos/pacs_line_logo_dark.svg') ?>?v=<?= filemtime(FCPATH . 'assets/images/logos/pacs_line_logo_dark.svg') ?>" class="dark-logo so-brand-logo" alt="PACSLine" />
          <small class="text-muted fs-2 border-start ps-3 d-none d-sm-inline">Solicitud de Informe Radiológico</small>
        </div>

        <ul class="navbar-nav flex-row ms-auto align-items-center gap-2 flex-shrink-0">
          <li class="nav-item">
            <span class="badge <?= esc($meta['badge']) ?> fs-2 fw-semibold px-2 px-sm-3 py-2">
              <?= esc($meta['label']) ?>
            </span>
          </li>
          <li class="nav-item nav-icon-hover-bg rounded-circle">
            <button type="button" class="nav-link dark-layout btn border-0 bg-transparent shadow-none" id="btnThemeDark" title="Modo oscuro" aria-label="Cambiar a modo oscuro" style="display: flex;">
              <i class="ti ti-moon fs-6"></i>
            </button>
            <button type="button" class="nav-link light-layout btn border-0 bg-transparent shadow-none" id="btnThemeLight" title="Modo claro" aria-label="Cambiar a modo claro" style="display: none;">
              <i class="ti ti-sun fs-6"></i>
            </button>
          </li>
        </ul>
      </nav>
    </div>
  </header>

  <main class="flex-grow-1 py-3 py-sm-4">
    <div class="so-shell">

      <?php if (session('error')): ?>
        <div class="alert alert-danger border-0 shadow-sm mb-4"><?= esc((string) session('error')) ?></div>
      <?php endif; ?>
      <?php if (! empty($cancelled)): ?>
        <div class="alert alert-warning border-0 shadow-sm mb-4">Has cancelado el proceso de pago en Stripe. Puedes retomarlo cuando quieras con el botón inferior.</div>
      <?php endif; ?>

      <!-- Tarjeta resumen de la solicitud -->
      <div class="card mb-4">
        <div class="card-header bg-primary-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
          <h5 class="mb-0 text-primary fw-semibold">
            <i class="ti ti-file-description me-1"></i> Solicitud <?= esc((string) $soRequest['tracking_code']) ?>
          </h5>
          <div class="d-flex align-items-center gap-2">
            <?php if (! empty($soRequest['stripe_receipt_url'])): ?>
              <a href="<?= esc((string) $soRequest['stripe_receipt_url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                <i class="ti ti-receipt me-1"></i> Recibo Stripe
              </a>
            <?php endif; ?>
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnCopyLink" data-url="<?= esc(current_url(), 'attr') ?>">
              <i class="ti ti-copy me-1"></i> Copiar enlace
            </button>
          </div>
        </div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12 col-md-4">
              <?= $summaryBox('user', 'Paciente', (string) $soRequest['patient_name']) ?>
            </div>
            <div class="col-12 col-md-5">
              <?= $summaryBox('scan', 'Estudio contratado', $tariffLabel) ?>
            </div>
            <div class="col-12 col-md-3">
              <?php
                $amountLabel = in_array($status, [SecondOpinionRequestModel::STATUS_AWAITING_PAYMENT, SecondOpinionRequestModel::STATUS_CANCELLED], true)
                    ? 'Importe a abonar'
                    : 'Importe abonado';
              ?>
              <?= $summaryBox('currency-euro', $amountLabel, $priceStr) ?>
            </div>
          </div>
          <div class="d-flex align-items-center gap-2 mt-3 text-muted small">
            <i class="ti ti-info-circle text-primary flex-shrink-0"></i>
            <span>Guarda o copia este enlace: puedes abrirlo desde otro ordenador para subir tu CD o consultar el estado del informe.</span>
          </div>
        </div>
      </div>

      <!-- Estado 1: Pendiente de pago -->
      <?php if ($status === SecondOpinionRequestModel::STATUS_AWAITING_PAYMENT): ?>
        <div class="card text-center">
          <div class="card-body py-5">
            <div class="round-50 rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center mb-3 shadow-sm">
              <i class="ti ti-credit-card fs-7"></i>
            </div>
            <h5 class="fw-semibold mb-2">Pago pendiente de confirmación</h5>
            <p class="text-muted mb-4 mx-auto" style="max-width: 480px;">
              Una vez completado el pago seguro en Stripe (<strong><?= esc($priceStr) ?></strong>), se habilitará inmediatamente la subida de tu CD o archivo ZIP DICOM.
            </p>
            <form action="<?= base_url('request-report/s/' . $token . '/pay') ?>" method="post" class="d-inline" id="retryPayForm">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn-primary px-4 fw-semibold" id="btnRetryPay">
                <i class="ti ti-lock me-1"></i> Pagar con Stripe (<?= esc($priceStr) ?>)
              </button>
            </form>
          </div>
        </div>

      <!-- Estado 2: Pagado -> Subida de CD / ZIP con Dropzone estilo PACSLine -->
      <?php elseif ($status === SecondOpinionRequestModel::STATUS_PAID_AWAITING_UPLOAD || $status === SecondOpinionRequestModel::STATUS_PROCESSING_UPLOAD): ?>
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-body py-3 d-flex align-items-center gap-3">
            <span class="rounded-3 bg-success-subtle text-success p-2 d-inline-flex align-items-center justify-content-center flex-shrink-0">
              <i class="ti ti-circle-check fs-6"></i>
            </span>
            <div>
              <strong class="text-success d-block">¡Pago confirmado!</strong>
              <span class="text-muted small">Tu pago se ha procesado correctamente. Ya puedes enviar tu estudio al radiólogo.</span>
            </div>
          </div>
        </div>

        <div class="card mb-4">
          <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
            <h5 class="mb-0 text-primary fw-semibold">
              <i class="ti ti-cloud-upload me-1"></i> Subir estudio DICOM
            </h5>
            <span class="text-muted small d-none d-sm-inline">ZIP hasta 2 GB o carpeta de CD/USB</span>
          </div>
          <div class="card-body">

            <!-- Dropzone unificado estilo Modernize (idéntico a studies/upload.php) -->
            <div id="soDropzone" class="dropzone-modern-wrapper p-3 p-sm-5 rounded-3 border border-2 border-dashed border-secondary-subtle text-center position-relative bg-body-tertiary" style="transition: all .15s ease;">
              <input type="file" id="zipFileInput" class="visually-hidden" accept=".zip,application/zip,application/x-zip-compressed">
              <input type="file" id="cdFolderInput" class="visually-hidden" webkitdirectory directory multiple>

              <!-- Estado inicial -->
              <div id="dropzonePrompt">
                <div class="round-50 rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center mb-3 shadow-sm">
                  <i class="ti ti-cloud-upload fs-7"></i>
                </div>
                <h6 class="fw-semibold mb-3">Arrastra aquí tu archivo .ZIP o selecciona una opción</h6>
                <div class="d-grid d-sm-flex flex-wrap justify-content-sm-center gap-2">
                  <label for="zipFileInput" class="btn btn-sm btn-primary px-3 py-2 py-sm-1 mb-0" style="cursor: pointer;">
                    <i class="ti ti-file-zip me-1"></i> Seleccionar archivo .ZIP
                  </label>
                  <label for="cdFolderInput" class="btn btn-sm btn-outline-primary px-3 py-2 py-sm-1 mb-0" style="cursor: pointer;">
                    <i class="ti ti-disc me-1"></i> Seleccionar carpeta de CD / USB
                  </label>
                </div>
              </div>

              <!-- Estado analizando carpeta -->
              <div id="dropzoneScanning" class="d-none">
                <div class="spinner-border text-primary mb-3" role="status"></div>
                <h6 class="fw-semibold mb-1">Analizando archivos del CD en tu dispositivo...</h6>
                <span class="text-muted small" id="scanStatusText">Buscando imágenes DICOM válidas</span>
              </div>

              <!-- Estado listo para subir -->
              <div id="dropzonePreview" class="d-none">
                <div class="round-50 rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3 shadow-sm">
                  <i class="ti ti-file-check fs-7"></i>
                </div>
                <h6 class="fw-semibold mb-1 text-break" id="previewTitle">estudio.zip</h6>
                <span class="text-muted small d-block mb-3" id="previewSubtitle">0 MB</span>
                <div class="d-grid d-sm-flex flex-wrap justify-content-sm-center gap-2">
                  <label for="zipFileInput" class="btn btn-sm btn-outline-primary px-3 py-2 py-sm-1 mb-0" style="cursor: pointer;">
                    <i class="ti ti-file-zip me-1"></i> Cambiar .ZIP
                  </label>
                  <label for="cdFolderInput" class="btn btn-sm btn-outline-secondary px-3 py-2 py-sm-1 mb-0" style="cursor: pointer;">
                    <i class="ti ti-disc me-1"></i> Cambiar carpeta CD
                  </label>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Card de informe médico previo opcional (mismo diseño) -->
        <div class="card mb-4">
          <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
            <h5 class="mb-0 text-primary fw-semibold">
              <i class="ti ti-paperclip me-1"></i> Subir informe previo (opcional)
            </h5>
            <span class="text-muted small d-none d-sm-inline">PDF, JPG o PNG hasta 15 MB</span>
          </div>
          <div class="card-body">
            <div id="priorDropzone" class="dropzone-modern-wrapper p-3 p-sm-5 rounded-3 border border-2 border-dashed border-secondary-subtle text-center position-relative bg-body-tertiary" style="transition: all .15s ease;">
              <input type="file" id="priorReportInput" class="visually-hidden" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">

              <div id="priorDropzonePrompt">
                <div class="round-50 rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center mb-3 shadow-sm">
                  <i class="ti ti-file-text fs-7"></i>
                </div>
                <h6 class="fw-semibold mb-3">Arrastra aquí tu informe previo o selecciona un archivo</h6>
                <div class="d-grid d-sm-flex flex-wrap justify-content-sm-center gap-2">
                  <label for="priorReportInput" class="btn btn-sm btn-primary px-3 py-2 py-sm-1 mb-0" style="cursor: pointer;">
                    <i class="ti ti-upload me-1"></i> Seleccionar archivo
                  </label>
                </div>
              </div>

              <div id="priorDropzonePreview" class="d-none">
                <div class="round-50 rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3 shadow-sm">
                  <i class="ti ti-file-check fs-7"></i>
                </div>
                <h6 class="fw-semibold mb-1 text-break" id="priorPreviewTitle">informe.pdf</h6>
                <span class="text-muted small d-block mb-3" id="priorPreviewSubtitle">0 MB</span>
                <div class="d-grid d-sm-flex flex-wrap justify-content-sm-center gap-2">
                  <label for="priorReportInput" class="btn btn-sm btn-outline-primary px-3 py-2 py-sm-1 mb-0" style="cursor: pointer;">
                    <i class="ti ti-upload me-1"></i> Cambiar archivo
                  </label>
                  <button type="button" class="btn btn-sm btn-outline-danger px-3 py-2 py-sm-1 mb-0" id="btnClearPrior">
                    <i class="ti ti-x me-1"></i> Quitar
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Barra de progreso y envío -->
        <div id="uploadProgressWrap" class="mb-4 d-none">
          <div class="d-flex justify-content-between small mb-1">
            <span id="uploadStatusText" class="fw-semibold text-primary">Preparando subida...</span>
            <span id="uploadPctText" class="fw-semibold">0%</span>
          </div>
          <div class="progress" style="height: 10px;">
            <div id="uploadProgressBar" class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" style="width: 0%"></div>
          </div>
        </div>

        <div id="uploadErrorBox" class="alert alert-danger border-0 d-none mb-4"></div>

        <div class="d-grid d-sm-flex justify-content-sm-center">
          <button type="button" class="btn btn-primary px-4 fw-semibold" id="btnStartUpload" disabled>
            <i class="ti ti-cloud-upload me-1"></i> Enviar estudio para informe
          </button>
        </div>

      <!-- Estado 3: Recibido / En lectura -->
      <?php elseif ($status === SecondOpinionRequestModel::STATUS_PENDING_REVIEW || $status === SecondOpinionRequestModel::STATUS_ASSIGNED): ?>
        <div class="card text-center">
          <div class="card-body py-5">
            <div class="round-50 rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center mb-3 shadow-sm">
              <i class="ti ti-stethoscope fs-7"></i>
            </div>
            <h5 class="fw-semibold mb-2">
              <?= $status === SecondOpinionRequestModel::STATUS_ASSIGNED ? 'Tu estudio está siendo revisado por un radiólogo especialista' : '¡Imágenes recibidas correctamente!' ?>
            </h5>
            <p class="text-muted mb-0 mx-auto" style="max-width: 540px;">
              Te enviaremos un correo electrónico con el enlace cuando tu informe esté listo.
            </p>
          </div>
        </div>

      <!-- Estado 4: Completado -->
      <?php elseif ($status === SecondOpinionRequestModel::STATUS_COMPLETED): ?>
        <div class="card text-center">
          <div class="card-body py-5">
            <div class="round-50 rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3 shadow-sm">
              <i class="ti ti-file-check fs-7"></i>
            </div>
            <h5 class="fw-semibold text-success mb-2">¡Tu informe radiológico está listo!</h5>
            <p class="text-muted mb-4 mx-auto" style="max-width: 520px;">
              Accede al visor de imágenes DICOM y descarga tu informe médico firmado en PDF con tu documento y fecha de nacimiento.
            </p>
            <?php if (! empty($magicLinkUrl)): ?>
              <a href="<?= esc($magicLinkUrl) ?>" class="btn btn-success px-4 fw-semibold">
                <i class="ti ti-external-link me-1"></i> Ver informe y estudio
              </a>
            <?php endif; ?>
          </div>
        </div>

      <!-- Cancelado / Reembolsado -->
      <?php else: ?>
        <div class="card text-center">
          <div class="card-body py-5">
            <div class="round-50 rounded-circle bg-secondary-subtle text-secondary d-inline-flex align-items-center justify-content-center mb-3 shadow-sm">
              <i class="ti ti-info-circle fs-7"></i>
            </div>
            <h5 class="fw-semibold mb-2">Solicitud <?= esc($meta['label']) ?></h5>
            <p class="text-muted mb-4">Si necesitas iniciar una nueva solicitud de informe radiológico, puedes hacerlo desde el portal principal.</p>
            <a href="<?= base_url('request-report') ?>" class="btn btn-outline-primary">Nueva solicitud</a>
          </div>
        </div>
      <?php endif; ?>

    </div>
  </main>

<script src="<?= base_url('assets/libs/sweetalert2/dist/sweetalert2.min.js') ?>"></script>
<script {csp-script-nonce}>
(function() {
  // Toggle modo claro / oscuro
  var btnDark = document.getElementById('btnThemeDark');
  var btnLight = document.getElementById('btnThemeLight');
  function syncThemeIcons() {
    var isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    if (btnDark) btnDark.style.display = isDark ? 'none' : 'flex';
    if (btnLight) btnLight.style.display = isDark ? 'flex' : 'none';
  }
  function setTheme(t) {
    document.documentElement.setAttribute('data-bs-theme', t);
    try { localStorage.setItem('theme', t); } catch (e) {}
    syncThemeIcons();
  }
  if (btnDark) btnDark.addEventListener('click', function() { setTheme('dark'); });
  if (btnLight) btnLight.addEventListener('click', function() { setTheme('light'); });
  syncThemeIcons();

  // Botón copiar enlace
  var btnCopy = document.getElementById('btnCopyLink');
  if (btnCopy) {
    btnCopy.addEventListener('click', function() {
      var url = btnCopy.getAttribute('data-url') || window.location.href;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(function() {
          var orig = btnCopy.innerHTML;
          btnCopy.innerHTML = '<i class="ti ti-check me-1"></i> Copiado';
          setTimeout(function() { btnCopy.innerHTML = orig; }, 2000);
        });
      }
    });
  }

  // Spinner reintentar pago
  var retryForm = document.getElementById('retryPayForm');
  if (retryForm) {
    retryForm.addEventListener('submit', function() {
      var b = document.getElementById('btnRetryPay');
      b.disabled = true;
      b.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Redirigiendo a Stripe...';
    });
  }

  // Dropzone unificado (ZIP por chunks + Carpeta CD DICOM)
  var btnStart = document.getElementById('btnStartUpload');
  if (!btnStart) return;

  var csrfName = '<?= esc(csrf_token()) ?>';
  var csrfHash = '<?= esc(csrf_hash()) ?>';
  var chunkUrl = '<?= base_url('request-report/s/' . $token . '/chunk') ?>';
  var finalUrl = '<?= base_url('request-report/s/' . $token . '/finalize') ?>';

  var activeMode = null; // 'zip_chunk' | 'dicom_batch'
  var dicomFiles = [];
  var zipFile = null;
  var priorFile = null;

  var dropzone = document.getElementById('soDropzone');
  var promptEl = document.getElementById('dropzonePrompt');
  var scanEl = document.getElementById('dropzoneScanning');
  var scanText = document.getElementById('scanStatusText');
  var previewEl = document.getElementById('dropzonePreview');
  var previewTitle = document.getElementById('previewTitle');
  var previewSubtitle = document.getElementById('previewSubtitle');

  var priorDropzone = document.getElementById('priorDropzone');
  var priorPromptEl = document.getElementById('priorDropzonePrompt');
  var priorPreviewEl = document.getElementById('priorDropzonePreview');
  var priorPreviewTitle = document.getElementById('priorPreviewTitle');
  var priorPreviewSubtitle = document.getElementById('priorPreviewSubtitle');
  var btnClearPrior = document.getElementById('btnClearPrior');

  var cdInput = document.getElementById('cdFolderInput');
  var zipInput = document.getElementById('zipFileInput');
  var priorInput = document.getElementById('priorReportInput');
  var progWrap = document.getElementById('uploadProgressWrap');
  var progBar = document.getElementById('uploadProgressBar');
  var statusText = document.getElementById('uploadStatusText');
  var pctText = document.getElementById('uploadPctText');
  var errBox = document.getElementById('uploadErrorBox');

  function showError(msg, opts) {
    var options = opts || {};
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        icon: options.icon || 'error',
        title: options.title || 'No se pudo completar la subida',
        text: msg,
        confirmButtonText: 'Entendido',
        customClass: {
          confirmButton: 'btn btn-primary'
        },
        buttonsStyling: false
      });
    } else {
      errBox.textContent = msg;
      errBox.classList.remove('d-none');
    }
  }
  function clearError() {
    errBox.classList.add('d-none');
    errBox.textContent = '';
  }
  function setDropzoneState(state) {
    promptEl.classList.toggle('d-none', state !== 'prompt');
    scanEl.classList.toggle('d-none', state !== 'scanning');
    previewEl.classList.toggle('d-none', state !== 'preview');
  }
  function setProgress(pct, text) {
    progWrap.classList.remove('d-none');
    var clamped = Math.max(0, Math.min(100, Math.round(pct)));
    progBar.style.width = clamped + '%';
    pctText.textContent = clamped + '%';
    statusText.textContent = text;
  }

  function isDicomFile(file) {
    return new Promise(function(resolve) {
      if (file.size < 132 || file.size > 128 * 1024 * 1024) return resolve(false);
      var upper = file.name.toUpperCase();
      if (upper === 'DICOMDIR' || upper === 'AUTORUN.INF') return resolve(false);
      var reader = new FileReader();
      reader.onload = function(e) {
        var buf = new Uint8Array(e.target.result);
        var ok = buf.length >= 132 && buf[128] === 68 && buf[129] === 73 && buf[130] === 67 && buf[131] === 77;
        resolve(ok);
      };
      reader.onerror = function() { resolve(false); };
      reader.readAsArrayBuffer(file.slice(0, 132));
    });
  }

  function selectZipFile(file) {
    clearError();
    if (!file) return;
    if (!file.name.toLowerCase().endsWith('.zip')) {
      showError('El archivo seleccionado no es un .zip válido. Si tienes archivos DICOM sueltos, usa "Seleccionar carpeta de CD / USB".');
      return;
    }
    zipFile = file;
    dicomFiles = [];
    activeMode = 'zip_chunk';
    var mb = (file.size / (1024 * 1024)).toFixed(2);
    previewTitle.textContent = file.name;
    previewSubtitle.textContent = mb + ' MB · Archivo ZIP listo para subida fragmentada';
    setDropzoneState('preview');
    btnStart.disabled = false;
  }

  async function selectFileListForDicom(fileList) {
    clearError();
    var all = Array.from(fileList || []);
    if (all.length === 0) return;

    // Si arrastraron un único .zip, tratarlo directamente como ZIP
    if (all.length === 1 && all[0].name.toLowerCase().endsWith('.zip')) {
      selectZipFile(all[0]);
      return;
    }

    dicomFiles = [];
    zipFile = null;
    activeMode = null;
    btnStart.disabled = true;
    setDropzoneState('scanning');
    scanText.textContent = 'Analizando ' + all.length + ' archivos...';

    for (var i = 0; i < all.length; i++) {
      if (await isDicomFile(all[i])) {
        dicomFiles.push(all[i]);
      }
    }

    if (dicomFiles.length === 0) {
      setDropzoneState('prompt');
      showError('No se encontraron imágenes DICOM válidas en la selección. Comprueba la carpeta del CD o sube un archivo .zip.');
      return;
    }

    activeMode = 'dicom_batch';
    var totalMB = (dicomFiles.reduce(function(a, f) { return a + f.size; }, 0) / (1024 * 1024)).toFixed(2);
    previewTitle.textContent = dicomFiles.length + ' imágenes DICOM detectadas';
    previewSubtitle.textContent = totalMB + ' MB · Archivos no médicos descartados automáticamente';
    setDropzoneState('preview');
    btnStart.disabled = false;
  }

  zipInput.addEventListener('change', function() {
    if (zipInput.files && zipInput.files[0]) {
      selectZipFile(zipInput.files[0]);
    }
  });

  cdInput.addEventListener('change', function() {
    if (cdInput.files && cdInput.files.length > 0) {
      selectFileListForDicom(cdInput.files);
    }
  });

  // Drag & Drop en toda la zona
  ['dragenter', 'dragover'].forEach(function(evt) {
    dropzone.addEventListener(evt, function(e) {
      e.preventDefault();
      e.stopPropagation();
      dropzone.classList.add('border-primary', 'bg-primary-subtle');
    });
  });
  ['dragleave', 'drop'].forEach(function(evt) {
    dropzone.addEventListener(evt, function(e) {
      e.preventDefault();
      e.stopPropagation();
      dropzone.classList.remove('border-primary', 'bg-primary-subtle');
    });
  });
  dropzone.addEventListener('drop', function(e) {
    if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
      selectFileListForDicom(e.dataTransfer.files);
    }
  });

  // Dropzone para informe médico previo opcional
  function selectPriorReport(file) {
    if (!file) return;
    clearError();
    var allowedExt = /\.(pdf|jpe?g|png)$/i;
    if (!allowedExt.test(file.name)) {
      showError('El informe previo debe ser un archivo PDF, JPG o PNG.');
      return;
    }
    if (file.size > 15 * 1024 * 1024) {
      showError('El informe previo supera el límite de 15 MB.');
      return;
    }
    priorFile = file;
    priorPreviewTitle.textContent = file.name;
    priorPreviewSubtitle.textContent = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
    priorPromptEl.classList.add('d-none');
    priorPreviewEl.classList.remove('d-none');
  }

  function clearPriorReport() {
    priorFile = null;
    priorInput.value = '';
    priorPreviewEl.classList.add('d-none');
    priorPromptEl.classList.remove('d-none');
  }

  if (priorInput) {
    priorInput.addEventListener('change', function() {
      if (this.files && this.files[0]) {
        selectPriorReport(this.files[0]);
      }
    });
  }
  if (btnClearPrior) {
    btnClearPrior.addEventListener('click', clearPriorReport);
  }
  if (priorDropzone) {
    ['dragenter', 'dragover'].forEach(function(evt) {
      priorDropzone.addEventListener(evt, function(e) {
        e.preventDefault();
        e.stopPropagation();
        priorDropzone.classList.add('border-primary', 'bg-primary-subtle');
      });
    });
    ['dragleave', 'drop'].forEach(function(evt) {
      priorDropzone.addEventListener(evt, function(e) {
        e.preventDefault();
        e.stopPropagation();
        priorDropzone.classList.remove('border-primary', 'bg-primary-subtle');
      });
    });
    priorDropzone.addEventListener('drop', function(e) {
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
        selectPriorReport(e.dataTransfer.files[0]);
      }
    });
  }

  btnStart.addEventListener('click', async function() {
    if (!activeMode) return;
    clearError();
    btnStart.disabled = true;
    btnStart.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Subiendo estudio...';

    try {
      if (activeMode === 'dicom_batch') {
        var batchSize = 8;
        var total = dicomFiles.length;
        for (var i = 0; i < total; i += batchSize) {
          var slice = dicomFiles.slice(i, i + batchSize);
          var fd = new FormData();
          fd.append(csrfName, csrfHash);
          fd.append('mode', 'dicom_batch');
          slice.forEach(function(f) { fd.append('files[]', f, f.name); });

          setProgress((i / total) * 90, 'Subiendo imágenes DICOM (' + Math.min(i + batchSize, total) + ' / ' + total + ')...');
          var res = await fetch(chunkUrl, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
          var json = await res.json();
          if (json.csrf_hash) csrfHash = json.csrf_hash;
          if (!res.ok || !json.ok) throw new Error(json.error || 'Error subiendo lote de imágenes.');
        }

        setProgress(95, 'Registrando estudio y adjuntos...');
        var fdf = new FormData();
        fdf.append(csrfName, csrfHash);
        fdf.append('mode', 'dicom_batch');
        if (priorFile) {
          fdf.append('prior_report', priorFile);
        }
        var resF = await fetch(finalUrl, { method: 'POST', body: fdf, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        var jsonF = await resF.json();
        if (jsonF.csrf_hash) csrfHash = jsonF.csrf_hash;
        if (!resF.ok || !jsonF.ok) {
          var errF = new Error(jsonF.error || 'Error al finalizar la subida.');
          errF.status = resF.status;
          throw errF;
        }
        setProgress(100, '¡Completado! Actualizando...');
        window.location.href = jsonF.redirect_url;
      } else {
        var chunkSize = 5 * 1024 * 1024; // 5 MB
        var totalChunks = Math.ceil(zipFile.size / chunkSize);
        var uploadId = 'u' + Date.now() + '_' + Math.random().toString(36).slice(2, 8);

        for (var c = 0; c < totalChunks; c++) {
          var start = c * chunkSize;
          var end = Math.min(zipFile.size, start + chunkSize);
          var blob = zipFile.slice(start, end);
          var fdc = new FormData();
          fdc.append(csrfName, csrfHash);
          fdc.append('mode', 'zip_chunk');
          fdc.append('upload_id', uploadId);
          fdc.append('chunk_index', String(c));
          fdc.append('total_chunks', String(totalChunks));
          fdc.append('chunk', blob, 'chunk_' + c + '.part');

          setProgress(((c + 1) / totalChunks) * 85, 'Subiendo archivo ZIP (parte ' + (c + 1) + ' de ' + totalChunks + ')...');
          var rc = await fetch(chunkUrl, { method: 'POST', body: fdc, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
          var jc = await rc.json();
          if (jc.csrf_hash) csrfHash = jc.csrf_hash;
          if (!rc.ok || !jc.ok) throw new Error(jc.error || 'Error al subir fragmento ' + (c + 1));
        }

        setProgress(92, 'Extrayendo imágenes DICOM e ingresando al PACS...');
        var fdFin = new FormData();
        fdFin.append(csrfName, csrfHash);
        fdFin.append('mode', 'zip_chunk');
        fdFin.append('upload_id', uploadId);
        fdFin.append('total_chunks', String(totalChunks));
        if (priorFile) {
          fdFin.append('prior_report', priorFile);
        }
        var rf = await fetch(finalUrl, { method: 'POST', body: fdFin, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        var jf = await rf.json();
        if (jf.csrf_hash) csrfHash = jf.csrf_hash;
        if (!rf.ok || !jf.ok) {
          var errZ = new Error(jf.error || 'Error al procesar el archivo ZIP.');
          errZ.status = rf.status;
          throw errZ;
        }
        setProgress(100, '¡Completado! Actualizando...');
        window.location.href = jf.redirect_url;
      }
    } catch (e) {
      progWrap.classList.add('d-none');
      showError(
        e.message || 'Ocurrió un error durante la subida.',
        e.status === 409 ? { icon: 'warning', title: 'Estudio ya registrado' } : {}
      );
      btnStart.disabled = false;
      btnStart.innerHTML = '<i class="ti ti-cloud-upload me-1"></i> Reintentar envío';
    }
  });
})();
</script>
</body>
</html>

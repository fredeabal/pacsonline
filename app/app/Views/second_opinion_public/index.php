<?php
use App\Models\SecondOpinionTariffModel;

// Construir mapa JS de tarifas activas por "MODALIDAD_CONTRASTE"
$tariffMap = [];
$modalitiesAvailable = [];
foreach ($tariffs as $t) {
    $mod = strtoupper((string) $t['modality']);
    $con = (int) $t['with_contrast'];
    $tariffMap[$mod . '_' . $con] = [
        'id'              => (int) $t['id'],
        'modality'        => $mod,
        'with_contrast'   => $con,
        'label'           => (string) $t['label'],
        'description'     => (string) ($t['description'] ?? ''),
        'price_cents'     => (int) $t['price_cents'],
        'price_formatted' => SecondOpinionTariffModel::formatPrice((int) $t['price_cents'], (string) ($t['currency'] ?: 'EUR')),
        'estimated_hours' => (int) ($t['estimated_hours'] ?: 48),
        'currency'        => strtoupper((string) ($t['currency'] ?: 'EUR')),
    ];
    $modalitiesAvailable[$mod] = true;
}

$oldModality = strtoupper((string) old('modality', array_key_first($modalitiesAvailable) ?: 'RM'));
$oldContrast = (string) old('with_contrast', '0');
$oldReqType  = (string) old('requester_type', 'patient');
$errors      = session('errors') ?? [];
?>
<!DOCTYPE html>
<html lang="es" dir="ltr" data-bs-theme="light" data-color-theme="Blue_Theme">
<head>
  <script {csp-script-nonce}>
    (function() {
      var saved = localStorage.getItem('theme');
      var theme = saved || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
      document.documentElement.setAttribute('data-bs-theme', theme);
    })();
  </script>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= esc($title) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logos/favicon.svg') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/styles.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/styles.css') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/custom.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/custom.css') ?>" />
  <style>
    .so-shell { width: 100%; max-width: 1200px; margin: 0 auto; padding-left: 16px; padding-right: 16px; }
    .so-shell .navbar { max-width: 100% !important; width: 100%; margin: 0 !important; }
    .so-brand-logo { height: 44px; width: auto; }
    .so-mod-card { cursor: pointer; transition: all .15s ease; border: 2px solid var(--bs-border-color); }
    .so-mod-card:hover { border-color: var(--bs-primary); }
    .so-mod-card.active { border-color: var(--bs-primary); background-color: var(--bs-primary-bg-subtle); }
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

  <!-- Barra superior estilo Modernize -->
  <header class="sticky-top border-bottom" style="background-color: var(--bs-body-bg);">
    <div class="so-shell py-2">
      <nav class="navbar navbar-expand p-0">
        <div class="d-flex align-items-center gap-3 text-nowrap min-w-0">
          <img src="<?= base_url('assets/images/logos/pacs_line_logo_light.svg') ?>?v=<?= filemtime(FCPATH . 'assets/images/logos/pacs_line_logo_light.svg') ?>" class="light-logo so-brand-logo" alt="PACSLine" />
          <img src="<?= base_url('assets/images/logos/pacs_line_logo_dark.svg') ?>?v=<?= filemtime(FCPATH . 'assets/images/logos/pacs_line_logo_dark.svg') ?>" class="dark-logo so-brand-logo" alt="PACSLine" />
          <small class="text-muted fs-2 border-start ps-3 d-none d-sm-inline">Solicitud de Informe Radiológico</small>
        </div>

        <ul class="navbar-nav flex-row ms-auto align-items-center gap-2 flex-shrink-0">
          <?php if (($stripeMode ?? 'live') === 'test'): ?>
            <li class="nav-item">
              <span class="badge bg-warning-subtle text-warning fs-2 px-2 px-sm-3 py-2">Stripe Test</span>
            </li>
          <?php endif; ?>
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

  <!-- Stepper -->
  <div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
      <div class="row text-center g-2">
        <div class="col-4">
          <div class="fw-semibold text-primary"><span class="badge rounded-pill bg-primary me-1">1</span> Estudio y datos</div>
        </div>
        <div class="col-4 text-muted">
          <div><span class="badge rounded-pill bg-secondary-subtle text-secondary me-1">2</span> Pago seguro (Stripe)</div>
        </div>
        <div class="col-4 text-muted">
          <div><span class="badge rounded-pill bg-secondary-subtle text-secondary me-1">3</span> Subida de CD / ZIP</div>
        </div>
      </div>
    </div>
  </div>

  <?php if (session('error')): ?>
    <div class="alert alert-danger"><?= esc((string) session('error')) ?></div>
  <?php endif; ?>
  <?php if (! empty($errors) && is_array($errors)): ?>
    <div class="alert alert-danger">
      <ul class="mb-0 ps-3">
        <?php foreach ($errors as $err): ?>
          <li><?= esc((string) $err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form action="<?= base_url('request-report/checkout') ?>" method="post" id="soWizardForm">
    <?= csrf_field() ?>
    <input type="hidden" name="modality" id="inputModality" value="<?= esc($oldModality) ?>">
    <input type="hidden" name="with_contrast" id="inputContrast" value="<?= esc($oldContrast) ?>">

    <!-- Bloque 1: Selección de modalidad y contraste -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-primary-subtle">
        <h5 class="mb-0 text-primary fw-semibold"><i class="ti ti-scan me-1"></i> 1. Selecciona el tipo de estudio (1 estudio por solicitud)</h5>
      </div>
      <div class="card-body">
        <div class="row g-3 mb-3">
          <?php
          $modMeta = [
              'RX'     => ['title' => 'Radiografía (RX)', 'icon' => 'ti-bone', 'sub' => 'Simple o con contraste'],
              'TC'     => ['title' => 'Tomografía (TC / TAC)', 'icon' => 'ti-layers-subtract', 'sub' => 'Con o sin contraste'],
              'RM'     => ['title' => 'Resonancia Magnética (RM)', 'icon' => 'ti-brain', 'sub' => 'Con o sin contraste'],
              'PET-CT' => ['title' => 'Medicina Nuclear (PET-CT)', 'icon' => 'ti-atom', 'sub' => 'Estudio híbrido PET / TC'],
              'US'     => ['title' => 'Ecografía (US)', 'icon' => 'ti-wave-sine', 'sub' => 'Estudio ecográfico'],
              'MG'     => ['title' => 'Mamografía (MG)', 'icon' => 'ti-scan', 'sub' => 'Estudio mamográfico'],
              'NM'     => ['title' => 'Medicina Nuclear (NM)', 'icon' => 'ti-atom', 'sub' => 'Gammagrafía / SPECT'],
              'DEXA'   => ['title' => 'Densitometría (DEXA)', 'icon' => 'ti-bone', 'sub' => 'Densitometría ósea'],
          ];
          foreach (array_keys($modalitiesAvailable) as $code):
              $sampleTariff = $tariffMap[$code . '_0'] ?? $tariffMap[$code . '_1'] ?? null;
              $hasBothCon   = isset($tariffMap[$code . '_0'], $tariffMap[$code . '_1']);
              $info         = $modMeta[$code] ?? [
                  'title' => (string) ($sampleTariff['label'] ?? $code),
                  'icon'  => 'ti-scan',
                  'sub'   => $hasBothCon ? 'Con o sin contraste' : 'Estudio diagnóstico',
              ];
          ?>
            <div class="col-6 col-lg-3">
              <div class="card so-mod-card h-100 mb-0 <?= $oldModality === $code ? 'active' : '' ?>" data-modality="<?= esc($code, 'attr') ?>">
                <div class="card-body text-center py-3 px-2 px-sm-3">
                  <i class="ti <?= esc($info['icon'], 'attr') ?> fs-8 text-primary d-block mb-2"></i>
                  <div class="fw-bold small fs-sm-4"><?= esc($info['title']) ?></div>
                  <small class="text-muted d-none d-sm-inline"><?= esc($info['sub']) ?></small>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Selector de contraste (solo TC / RM) -->
        <div id="contrastBox" class="mb-3" style="display: none;">
          <label class="form-label fw-semibold d-block">¿El estudio fue realizado con contraste?</label>
          <div class="btn-group" role="group">
            <button type="button" class="btn btn-outline-primary so-contrast-btn" data-contrast="0">Sin contraste</button>
            <button type="button" class="btn btn-outline-primary so-contrast-btn" data-contrast="1">Con contraste</button>
          </div>
        </div>

        <!-- Resumen dinámico de tarifa -->
        <div class="p-3 rounded-3 bg-primary-subtle border border-primary-subtle d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
            <div class="fw-bold fs-4" id="summaryLabel">—</div>
            <div class="text-muted small" id="summaryDesc">Selecciona la modalidad para ver la tarifa aplicable.</div>
            <div class="text-muted small mt-1"><i class="ti ti-clock me-1"></i> Plazo estimado de informe: <strong id="summarySla">48 h</strong> tras recibir las imágenes.</div>
          </div>
          <div class="text-md-end">
            <span class="text-muted small d-block">Tarifa plana (impuestos incluidos)</span>
            <span class="fs-8 fw-bolder text-primary" id="summaryPrice">—</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Bloque 2: Datos del solicitante y paciente -->
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header bg-primary-subtle">
        <h5 class="mb-0 text-primary fw-semibold"><i class="ti ti-user-heart me-1"></i> 2. Datos de contacto y del paciente</h5>
      </div>
      <div class="card-body">
        <div class="mb-3">
          <label class="form-label fw-semibold d-block">¿Quién realiza la solicitud?</label>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="requester_type" id="reqTypePatient" value="patient" <?= $oldReqType === 'patient' ? 'checked' : '' ?>>
            <label class="form-check-label" for="reqTypePatient">Soy el paciente / familiar</label>
          </div>
          <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="requester_type" id="reqTypeDoctor" value="doctor" <?= $oldReqType === 'doctor' ? 'checked' : '' ?>>
            <label class="form-check-label" for="reqTypeDoctor">Soy médico derivante</label>
          </div>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <label for="requester_name" class="form-label fw-semibold">Nombre del solicitante *</label>
            <input type="text" class="form-control" id="requester_name" name="requester_name" value="<?= esc((string) old('requester_name')) ?>" required>
          </div>
          <div class="col-md-5">
            <label for="requester_email" class="form-label fw-semibold">Correo electrónico *</label>
            <input type="email" class="form-control" id="requester_email" name="requester_email" value="<?= esc((string) old('requester_email')) ?>" required>
            <div class="form-text">Recibirás el recibo de Stripe, tu enlace de subida y el informe final.</div>
          </div>
          <div class="col-md-3">
            <label for="requester_phone" class="form-label fw-semibold">Teléfono</label>
            <input type="text" class="form-control" id="requester_phone" name="requester_phone" value="<?= esc((string) old('requester_phone')) ?>" placeholder="+34 ...">
          </div>
        </div>

        <hr class="my-3">

        <div class="row g-3 mb-3">
          <div class="col-md-5">
            <label for="patient_name" class="form-label fw-semibold">Nombre completo del paciente *</label>
            <input type="text" class="form-control" id="patient_name" name="patient_name" value="<?= esc((string) old('patient_name')) ?>" required>
          </div>
          <div class="col-md-4">
            <label for="patient_document" class="form-label fw-semibold">DNI / NIE / Pasaporte *</label>
            <input type="text" class="form-control text-uppercase" id="patient_document" name="patient_document" value="<?= esc((string) old('patient_document')) ?>" required>
            <div class="form-text">Se usará para proteger el acceso a tu informe final.</div>
          </div>
          <div class="col-md-3">
            <label for="patient_birth_date" class="form-label fw-semibold">Fecha de nacimiento *</label>
            <input type="date" class="form-control" id="patient_birth_date" name="patient_birth_date" value="<?= esc((string) old('patient_birth_date')) ?>" required>
          </div>
        </div>

        <div class="mb-3">
          <label for="clinical_reason" class="form-label fw-semibold">Motivo de consulta / antecedentes relevantes *</label>
          <textarea class="form-control" id="clinical_reason" name="clinical_reason" rows="4" required minlength="10"
                    placeholder="Describe brevemente tus síntomas, diagnóstico previo o la duda concreta que deseas que resuelva el radiólogo..."><?= esc((string) old('clinical_reason')) ?></textarea>
        </div>

        <div class="p-3 rounded-3 bg-body-tertiary border mb-3">
          <div class="small text-muted mb-2"><?= nl2br(esc($consentText)) ?></div>
          <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" value="1" id="consent_accepted" name="consent_accepted" <?= old('consent_accepted') ? 'checked' : '' ?> required>
            <label class="form-check-label fw-semibold" for="consent_accepted">
              He leído y acepto el consentimiento informado (<?= esc($consentVersion) ?>) y confirmo que la tarifa corresponde a 1 estudio DICOM.
            </label>
          </div>
        </div>

        <div class="d-grid d-md-flex flex-wrap justify-content-md-between align-items-md-center gap-3 pt-2">
          <div class="text-muted small">
            <i class="ti ti-lock text-success me-1"></i> Pago cifrado mediante <strong>Stripe Checkout</strong>. Después del pago podrás subir tu CD o ZIP al instante o desde otro ordenador.
          </div>
          <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" id="btnCheckout">
            <i class="ti ti-credit-card me-1"></i> Continuar al pago seguro
          </button>
        </div>
      </div>
    </div>
  </form>
</div>
</main>

<script {csp-script-nonce}>
(function() {
  var tariffs = <?= json_encode($tariffMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var inputMod = document.getElementById('inputModality');
  var inputCon = document.getElementById('inputContrast');
  var contrastBox = document.getElementById('contrastBox');
  var cards = document.querySelectorAll('.so-mod-card');
  var conBtns = document.querySelectorAll('.so-contrast-btn');
  var summaryLabel = document.getElementById('summaryLabel');
  var summaryDesc = document.getElementById('summaryDesc');
  var summaryPrice = document.getElementById('summaryPrice');
  var summarySla = document.getElementById('summarySla');
  var btnCheckout = document.getElementById('btnCheckout');

  function refreshUI() {
    var mod = inputMod.value;
    var hasCon0 = Boolean(tariffs[mod + '_0']);
    var hasCon1 = Boolean(tariffs[mod + '_1']);

    cards.forEach(function(c) {
      c.classList.toggle('active', c.getAttribute('data-modality') === mod);
    });

    if (!hasCon1) {
      contrastBox.style.display = 'none';
      inputCon.value = '0';
    } else {
      contrastBox.style.display = 'block';
      if (inputCon.value === '0' && !hasCon0) inputCon.value = '1';
      if (inputCon.value === '1' && !hasCon1) inputCon.value = '0';
    }

    conBtns.forEach(function(b) {
      var v = b.getAttribute('data-contrast');
      var available = Boolean(tariffs[mod + '_' + v]);
      b.disabled = !available;
      b.classList.toggle('active', inputCon.value === v);
      b.classList.toggle('btn-primary', inputCon.value === v);
      b.classList.toggle('btn-outline-primary', inputCon.value !== v);
    });

    var current = tariffs[mod + '_' + inputCon.value] || tariffs[mod + '_0'] || tariffs[mod + '_1'];
    if (current) {
      summaryLabel.textContent = current.label;
      summaryDesc.textContent = current.description || 'Revisión especializada de 1 estudio DICOM.';
      summaryPrice.textContent = current.price_formatted;
      summarySla.textContent = current.estimated_hours + ' h';
      btnCheckout.disabled = false;
    } else {
      summaryLabel.textContent = 'Tarifa no disponible';
      summaryDesc.textContent = '';
      summaryPrice.textContent = '—';
      btnCheckout.disabled = true;
    }
  }

  cards.forEach(function(c) {
    c.addEventListener('click', function() {
      inputMod.value = c.getAttribute('data-modality');
      refreshUI();
    });
  });

  conBtns.forEach(function(b) {
    b.addEventListener('click', function() {
      inputCon.value = b.getAttribute('data-contrast');
      refreshUI();
    });
  });

  // Autocompletar nombre del paciente si es el propio paciente
  var reqName = document.getElementById('requester_name');
  var patName = document.getElementById('patient_name');
  reqName.addEventListener('blur', function() {
    if (document.getElementById('reqTypePatient').checked && patName.value.trim() === '') {
      patName.value = reqName.value.trim();
    }
  });

  document.getElementById('soWizardForm').addEventListener('submit', function() {
    btnCheckout.disabled = true;
    btnCheckout.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Redirigiendo a Stripe...';
  });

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

  refreshUI();
})();
</script>
</body>
</html>

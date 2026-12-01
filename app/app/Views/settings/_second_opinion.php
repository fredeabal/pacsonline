<?php
/** Pestaña de configuración del Portal de Segunda Opinión y pasarela Stripe. */
$so = $secondOpinion ?? [];
$publicPortalUrl = base_url('request-report');
$webhookUrl      = base_url('api/webhooks/stripe');
?>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card border shadow-sm h-100 mb-0">
      <div class="card-body d-flex align-items-center gap-3 p-3">
        <span class="rounded-3 <?= ! empty($so['enabled']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> p-3 flex-shrink-0">
          <i class="ti ti-stethoscope fs-7"></i>
        </span>
        <div class="min-w-0">
          <span class="text-muted fs-2 d-block">Portal Público</span>
          <h5 class="fw-bold mb-0 <?= ! empty($so['enabled']) ? 'text-success' : 'text-secondary' ?>">
            <?= ! empty($so['enabled']) ? 'Activo' : 'Desactivado' ?>
          </h5>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card border shadow-sm h-100 mb-0">
      <div class="card-body d-flex align-items-center gap-3 p-3">
        <span class="rounded-3 <?= ! empty($so['hasSecretKey']) ? 'bg-primary-subtle text-primary' : 'bg-warning-subtle text-warning' ?> p-3 flex-shrink-0">
          <i class="ti ti-brand-stripe fs-7"></i>
        </span>
        <div class="min-w-0">
          <span class="text-muted fs-2 d-block">Pasarela Stripe</span>
          <h5 class="fw-bold mb-0 <?= ! empty($so['hasSecretKey']) ? 'text-primary' : 'text-warning' ?>">
            <?= ! empty($so['hasSecretKey']) ? ('Configurada (' . strtoupper((string) ($so['stripeMode'] ?? 'test')) . ')') : 'Pendiente de claves' ?>
          </h5>
        </div>
      </div>
    </div>
  </div>

  <div class="col-md-4">
    <div class="card border shadow-sm h-100 mb-0">
      <div class="card-body d-flex align-items-center justify-content-between gap-2 p-3">
        <div class="min-w-0">
          <span class="text-muted fs-2 d-block">Tarifario público (EUR)</span>
          <a href="<?= base_url('second-opinion/tariffs') ?>" class="btn btn-sm btn-outline-primary mt-1">
            <i class="ti ti-currency-euro me-1"></i> Gestionar Tarifas
          </a>
        </div>
        <a href="<?= esc($publicPortalUrl) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary flex-shrink-0" title="Abrir portal público">
          <i class="ti ti-external-link"></i>
        </a>
      </div>
    </div>
  </div>
</div>

<form id="testStripeForm" action="<?= base_url('settings/test-stripe') ?>" method="post" class="d-none">
  <?= csrf_field() ?>
</form>

<form action="<?= base_url('settings/second-opinion') ?>" method="post">
  <?= csrf_field() ?>

  <!-- Card 1: Operación y Consentimiento -->
  <div class="card mb-4">
    <div class="card-header bg-primary-subtle">
      <h5 class="mb-0 text-primary fw-semibold">Operación y Consentimiento</h5>
    </div>
    <div class="card-body">
      <div class="form-check form-switch mb-4">
        <input class="form-check-input" type="checkbox" role="switch" id="so_enabled" name="enabled" value="1" <?= ! empty($so['enabled']) ? 'checked' : '' ?>>
        <label class="form-check-label fw-semibold" for="so_enabled">
          Habilitar portal público de solicitud de informes radiológicos
        </label>
        <div class="form-text">URL pública: <a href="<?= esc($publicPortalUrl) ?>" target="_blank" rel="noopener"><?= esc($publicPortalUrl) ?></a></div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <label for="so_default_center_id" class="form-label fw-semibold">Centro asignado por defecto</label>
          <select class="form-select" id="so_default_center_id" name="default_center_id">
            <option value="">Sin centro fijo</option>
            <?php foreach ($centers ?? [] as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= (int) ($so['defaultCenterId'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                <?= esc((string) $c['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-5">
          <label for="so_notify_email" class="form-label fw-semibold">Email de aviso interno</label>
          <input type="email" class="form-control" id="so_notify_email" name="notify_email"
                 value="<?= esc((string) ($so['notifyEmail'] ?? '')) ?>" placeholder="coordinacion@clinica.com">
          <div class="form-text">Recibe un aviso cuando un paciente paga y completa la subida del CD/ZIP.</div>
        </div>

        <div class="col-md-3">
          <label for="so_consent_version" class="form-label fw-semibold">Versión consentimiento</label>
          <input type="text" class="form-control" id="so_consent_version" name="consent_version"
                 value="<?= esc((string) ($so['consentVersion'] ?? 'v1.0')) ?>" maxlength="32">
        </div>

        <div class="col-12">
          <label for="so_consent_text" class="form-label fw-semibold">Texto de consentimiento informado</label>
          <textarea class="form-control" id="so_consent_text" name="consent_text" rows="3"><?= esc((string) ($so['consentText'] ?? '')) ?></textarea>
        </div>
      </div>

      <div class="d-flex justify-content-center">
        <button type="submit" class="btn btn-sm btn-primary">
          <i class="ti ti-device-floppy me-1"></i> Guardar configuración
        </button>
      </div>
    </div>
  </div>

  <!-- Card 2: Pasarela Stripe -->
  <div class="card mb-4">
    <div class="card-header bg-primary-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h5 class="mb-0 text-primary fw-semibold">Credenciales de Stripe</h5>
      <button type="submit" form="testStripeForm" class="btn btn-sm btn-outline-primary">
        <i class="ti ti-plug-connected me-1"></i> Probar conexión Stripe
      </button>
    </div>
    <div class="card-body">
      <div class="row g-3 mb-4">
        <div class="col-md-3">
          <label for="stripe_mode" class="form-label fw-semibold">Entorno</label>
          <select class="form-select" id="stripe_mode" name="stripe_mode">
            <option value="test" <?= ($so['stripeMode'] ?? 'test') === 'test' ? 'selected' : '' ?>>Pruebas (Test)</option>
            <option value="live" <?= ($so['stripeMode'] ?? 'test') === 'live' ? 'selected' : '' ?>>Producción (Live)</option>
          </select>
        </div>

        <div class="col-md-9">
          <label for="stripe_publishable_key" class="form-label fw-semibold">Publishable Key (pk_...)</label>
          <input type="text" class="form-control font-monospace" id="stripe_publishable_key" name="stripe_publishable_key"
                 value="<?= esc((string) ($so['stripePublishableKey'] ?? '')) ?>" placeholder="pk_test_...">
        </div>

        <div class="col-md-6">
          <label for="stripe_secret_key" class="form-label fw-semibold">Secret Key (sk_...)</label>
          <input type="password" class="form-control font-monospace" id="stripe_secret_key" name="stripe_secret_key"
                 placeholder="<?= ! empty($so['hasSecretKey']) ? '•••••••• (guardada, dejar vacío para mantener)' : 'sk_test_...' ?>" autocomplete="new-password">
        </div>

        <div class="col-md-6">
          <label for="stripe_webhook_secret" class="form-label fw-semibold">Webhook Signing Secret (whsec_...)</label>
          <input type="password" class="form-control font-monospace" id="stripe_webhook_secret" name="stripe_webhook_secret"
                 placeholder="<?= ! empty($so['hasWebhookSecret']) ? '•••••••• (guardado, dejar vacío para mantener)' : 'whsec_...' ?>" autocomplete="new-password">
          <div class="form-text">Endpoint para configurar en Stripe: <code><?= esc($webhookUrl) ?></code> (evento <code>checkout.session.completed</code>).</div>
        </div>
      </div>

      <div class="d-flex justify-content-center">
        <button type="submit" class="btn btn-sm btn-primary">
          <i class="ti ti-device-floppy me-1"></i> Guardar configuración
        </button>
      </div>
    </div>
  </div>
</form>

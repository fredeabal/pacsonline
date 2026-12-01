<?php
use App\Models\SecondOpinionRequestModel;
use App\Models\SecondOpinionTariffModel;

$status     = (string) $soRequest['status'];
$meta       = SecondOpinionRequestModel::statusMeta($status);
$price      = SecondOpinionTariffModel::formatPrice((int) $soRequest['amount_cents'], (string) ($soRequest['currency'] ?: 'EUR'));
$publicUrl  = base_url('request-report/s/' . (string) $soRequest['public_token']);
$hasWarning = ! empty($soRequest['modality_mismatch']) || ((int) ($soRequest['detected_studies_count'] ?? 0) > 1);
$reportDone = $report !== null && ($report['status'] ?? '') === 'final';

$statusBadgeClass = static function (string $badge): string {
    if (preg_match('/bg-([a-z]+)-subtle/', $badge, $m)) {
        return $badge . ' border border-' . $m[1] . '-subtle fs-2 fw-semibold';
    }
    return $badge . ' fs-2 fw-semibold';
};

// Caja de dato del resumen (idéntica a studies/case.php)
$summaryBox = static function (string $icon, string $label, string $value, bool $uppercase = false): string {
    $valClass = 'fw-semibold text-body fs-3 text-truncate d-block' . ($uppercase ? ' text-uppercase' : '');
    return '<div class="p-3 rounded-2 border border-primary-subtle h-100">'
        . '<span class="text-primary text-uppercase fw-semibold d-flex align-items-center gap-1 mb-1" style="font-size: 0.7rem; letter-spacing: 0.05em;">'
        . '<i class="ti ti-' . esc($icon, 'attr') . '"></i> ' . esc($label) . '</span>'
        . '<span class="' . $valClass . '" title="' . esc($value, 'attr') . '">' . esc($value) . '</span>'
        . '</div>';
};
?>
<?= view('template/header') ?>

<?php if ($hasWarning): ?>
  <div class="alert alert-danger border border-danger-subtle d-flex align-items-start gap-2 mb-4">
    <i class="ti ti-alert-triangle fs-6 mt-1 flex-shrink-0"></i>
    <div>
      <strong>Atención — Discrepancia detectada en el estudio subido:</strong>
      Se contrató <strong><?= esc((string) $soRequest['declared_modality']) ?><?= ! empty($soRequest['declared_contrast']) ? ' con contraste' : ' sin contraste' ?></strong> (1 estudio),
      pero en el CD/ZIP se detectó modalidad <strong><?= esc((string) ($soRequest['detected_modality'] ?: 'N/D')) ?></strong>
      y <strong><?= (int) ($soRequest['detected_studies_count'] ?? 0) ?> estudio(s)</strong>.
      Revisa el caso antes de asignar al radiólogo o gestiona el reembolso/diferencia con el solicitante.
    </div>
  </div>
<?php endif; ?>

<!-- Cabecera / Resumen principal (idéntica a studies/case.php) -->
<div class="card mb-4">
  <div class="card-header bg-primary-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <h5 class="mb-0 text-primary fw-semibold">Solicitud <?= esc((string) $soRequest['tracking_code']) ?></h5>
      <span class="badge <?= esc($statusBadgeClass($meta['badge'])) ?>"><?= esc($meta['label']) ?></span>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="<?= esc($publicUrl) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
        <i class="ti ti-external-link fs-4"></i> <span class="d-none d-sm-inline">Vista del solicitante</span>
      </a>
      <a href="<?= base_url('second-opinion') ?>" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
        <i class="ti ti-arrow-left fs-4"></i> <span class="d-none d-sm-inline">Volver</span>
      </a>
    </div>
  </div>
  <div class="card-body">
    <div class="row g-3 mb-3">
      <div class="col-12 col-sm-6 col-lg-4">
        <?= $summaryBox('user', 'Paciente', (string) $soRequest['patient_name'], true) ?>
      </div>
      <div class="col-12 col-sm-6 col-lg-4">
        <?= $summaryBox('id', 'Documento', (string) ($soRequest['patient_document'] ?: '—'), true) ?>
      </div>
      <div class="col-12 col-sm-6 col-lg-4">
        <?= $summaryBox('calendar', 'Fecha de nacimiento', ! empty($soRequest['patient_birth_date']) ? format_date((string) $soRequest['patient_birth_date']) : '—') ?>
      </div>
      <div class="col-12 col-sm-6 col-lg-4">
        <?= $summaryBox('user-check', 'Solicitante (' . ($soRequest['requester_type'] === 'doctor' ? 'Médico' : 'Paciente') . ')', (string) $soRequest['requester_name']) ?>
      </div>
      <div class="col-12 col-sm-6 col-lg-4">
        <?= $summaryBox('mail', 'Correo electrónico', (string) $soRequest['requester_email']) ?>
      </div>
      <div class="col-12 col-sm-6 col-lg-4">
        <?= $summaryBox('phone', 'Teléfono', (string) ($soRequest['requester_phone'] ?: '—')) ?>
      </div>
    </div>

    <div class="mb-3">
      <span class="text-primary text-uppercase fw-semibold d-flex align-items-center gap-1 mb-2" style="font-size: 0.7rem; letter-spacing: 0.05em;">
        <i class="ti ti-notes"></i> Motivo de consulta
      </span>
      <div class="p-3 rounded-2 bg-body-tertiary border"><?= nl2br(esc((string) $soRequest['clinical_reason'])) ?></div>
    </div>

    <div class="small text-muted">
      Consentimiento informado <strong><?= esc((string) ($soRequest['consent_version'] ?: 'v1.0')) ?></strong> aceptado el
      <?= ! empty($soRequest['consent_accepted_at']) ? esc(format_datetime((string) $soRequest['consent_accepted_at'])) : '—' ?> (IP: <?= esc((string) ($soRequest['consent_ip'] ?: '—')) ?>).
    </div>
  </div>
</div>

<!-- Estudio DICOM vinculado -->
<div class="card mb-4">
  <div class="card-header bg-primary-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="mb-0 text-primary fw-semibold">Estudio DICOM vinculado</h5>
    <?php if (! empty($soRequest['study_instance_uid'])): ?>
      <div class="d-flex flex-wrap gap-2">
        <a href="<?= base_url('studies/case/' . urlencode((string) $soRequest['study_instance_uid'])) ?>" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1">
          <i class="ti ti-folder-open fs-4"></i> Abrir Caso
        </a>
        <a href="<?= base_url('reports/edit/' . urlencode((string) $soRequest['study_instance_uid'])) ?>" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
          <i class="ti ti-file-text fs-4"></i> Informe Médico
        </a>
      </div>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <?php if (! empty($soRequest['study_instance_uid'])): ?>
      <div class="row g-3">
        <div class="col-md-6">
          <span class="text-muted small d-block">StudyInstanceUID</span>
          <code class="text-break"><?= esc((string) $soRequest['study_instance_uid']) ?></code>
        </div>
        <div class="col-md-3">
          <span class="text-muted small d-block">Instancias subidas</span>
          <strong><?= (int) $soRequest['uploaded_files_count'] ?> archivos DICOM</strong>
        </div>
        <div class="col-md-3">
          <span class="text-muted small d-block">Modalidad detectada</span>
          <span class="badge <?= $hasWarning ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle' ?> fs-2 fw-semibold">
            <?= esc((string) ($soRequest['detected_modality'] ?: 'N/D')) ?>
          </span>
        </div>
        <div class="col-md-6">
          <span class="text-muted small d-block mb-1">Estado del informe médico</span>
          <?php if ($reportDone): ?>
            <span class="badge bg-success-subtle text-success border border-success-subtle fs-2 fw-semibold">Firmado / Publicado</span>
          <?php elseif ($report !== null): ?>
            <span class="badge bg-warning-subtle text-warning border border-warning-subtle fs-2 fw-semibold">Borrador</span>
          <?php else: ?>
            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle fs-2 fw-semibold">Sin informe</span>
          <?php endif; ?>
        </div>
        <div class="col-md-6">
          <span class="text-muted small d-block">Informe previo adjunto</span>
          <span><?= esc((string) ($soRequest['prior_report_filename'] ?: 'Ninguno')) ?></span>
        </div>
      </div>
    <?php else: ?>
      <div class="text-center py-3 text-muted">
        <i class="ti ti-cloud-upload d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
        <span>El solicitante aún no ha subido el CD/ZIP DICOM.</span>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Pago Stripe -->
<div class="card mb-4">
  <div class="card-header bg-primary-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="mb-0 text-primary fw-semibold">Pago Stripe</h5>
    <div class="d-flex flex-wrap gap-2">
      <?php if (! empty($soRequest['stripe_receipt_url'])): ?>
        <a href="<?= esc((string) $soRequest['stripe_receipt_url']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1">
          <i class="ti ti-receipt fs-4"></i> Ver recibo Stripe
        </a>
      <?php endif; ?>
      <?php if (! empty($canManage) && ! empty($soRequest['stripe_payment_intent_id']) && $status !== SecondOpinionRequestModel::STATUS_REFUNDED): ?>
        <form action="<?= base_url('second-opinion/' . (int) $soRequest['id'] . '/refund') ?>" method="post" id="soRefundForm" class="m-0">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1">
            <i class="ti ti-receipt-refund fs-4"></i> Reembolsar en Stripe
          </button>
        </form>
      <?php endif; ?>
      <?php if (! empty($canManage) && SecondOpinionRequestModel::canBeDeleted($soRequest)): ?>
        <form action="<?= base_url('second-opinion/' . (int) $soRequest['id'] . '/delete') ?>" method="post" id="soDeleteForm" class="m-0">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-danger d-inline-flex align-items-center gap-1">
            <i class="ti ti-trash fs-4"></i> Eliminar solicitud
          </button>
        </form>
      <?php endif; ?>
    </div>
  </div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-12 col-sm-6 col-lg-4">
        <span class="text-muted small d-block">Tarifa</span>
        <strong><?= esc((string) ($tariff['label'] ?? $soRequest['declared_modality'])) ?></strong>
      </div>
      <div class="col-6 col-sm-6 col-lg-2">
        <span class="text-muted small d-block">Importe</span>
        <strong class="fs-5 text-primary"><?= esc($price) ?></strong>
      </div>
      <div class="col-6 col-sm-6 col-lg-3">
        <span class="text-muted small d-block mb-1">Estado del pago</span>
        <?php
          [$payBadge, $payLabel] = match (strtolower((string) ($soRequest['stripe_payment_status'] ?? ''))) {
              'paid'                => ['bg-success-subtle text-success border border-success-subtle', 'Pagado'],
              'refunded'            => ['bg-danger-subtle text-danger border border-danger-subtle', 'Reembolsado'],
              'partially_refunded'  => ['bg-warning-subtle text-warning border border-warning-subtle', 'Reemb. parcial'],
              'expired'             => ['bg-dark-subtle text-dark border border-dark-subtle', 'Expirado'],
              'no_payment_required' => ['bg-info-subtle text-info border border-info-subtle', 'Sin coste'],
              default               => ['bg-secondary-subtle text-secondary border border-secondary-subtle', 'Pendiente'],
          };
        ?>
        <span class="badge <?= $payBadge ?> fs-2 fw-semibold"><?= $payLabel ?></span>
      </div>
      <div class="col-12 col-sm-6 col-lg-3">
        <span class="text-muted small d-block">Fecha pago</span>
        <span><?= ! empty($soRequest['paid_at']) ? esc(format_datetime((string) $soRequest['paid_at'])) : '—' ?></span>
      </div>
    </div>
  </div>
</div>

<?php if (! empty($canManage)): ?>
  <!-- Asignar médico radiólogo -->
  <div class="card mb-4">
    <div class="card-header bg-primary-subtle">
      <h5 class="mb-0 text-primary fw-semibold">Asignar médico radiólogo</h5>
    </div>
    <div class="card-body">
      <form action="<?= base_url('second-opinion/' . (int) $soRequest['id'] . '/assign') ?>" method="post" class="d-flex flex-column flex-sm-row align-items-stretch gap-2">
        <?= csrf_field() ?>
        <div class="input-group flex-nowrap flex-grow-1 min-w-0">
          <span class="input-group-text"><i class="ti ti-stethoscope"></i></span>
          <div class="flex-grow-1 min-w-0">
            <select name="assigned_doctor_id" class="form-select" <?= empty($soRequest['study_instance_uid']) ? 'disabled' : '' ?>>
              <option value="">Selecciona radiólogo...</option>
              <?php foreach ($doctors as $doc): ?>
                <option value="<?= (int) $doc->id ?>" <?= (int) ($soRequest['assigned_doctor_id'] ?? 0) === (int) $doc->id ? 'selected' : '' ?>>
                  <?= esc($doc->full_name ?: $doc->username) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <button type="submit" class="btn btn-primary text-nowrap flex-shrink-0" <?= empty($soRequest['study_instance_uid']) ? 'disabled' : '' ?>>
          <i class="ti ti-user-check me-1"></i> Asignar y notificar
        </button>
      </form>
    </div>
  </div>

  <!-- Entrega y soporte -->
  <div class="card mb-4">
    <div class="card-header bg-primary-subtle">
      <h5 class="mb-0 text-primary fw-semibold">Entrega y soporte</h5>
    </div>
    <div class="card-body">
      <div class="d-grid d-sm-flex flex-sm-wrap align-items-sm-center gap-2">
        <form action="<?= base_url('second-opinion/' . (int) $soRequest['id'] . '/deliver') ?>" method="post" class="m-0">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-success w-100" <?= $reportDone ? '' : 'disabled' ?>>
            <i class="ti ti-send me-1"></i> Entregar informe (Magic Link)
          </button>
        </form>

        <?php if ($magicLink !== null && ! empty($magicLink['token'])): ?>
          <a href="<?= base_url('paciente/' . (string) $magicLink['token']) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success">
            <i class="ti ti-link me-1"></i> Abrir Magic Link entregado
          </a>
        <?php endif; ?>

        <?php if (in_array($status, [SecondOpinionRequestModel::STATUS_PENDING_REVIEW, SecondOpinionRequestModel::STATUS_ASSIGNED], true)): ?>
          <form action="<?= base_url('second-opinion/' . (int) $soRequest['id'] . '/reopen-upload') ?>" method="post" id="soReopenUploadForm" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-warning w-100">
              <i class="ti ti-refresh me-1"></i> Reabrir enlace de subida CD/ZIP
            </button>
          </form>
        <?php endif; ?>

        <button type="button" class="btn btn-sm btn-primary" id="btnCopyUploadLink" data-url="<?= esc($publicUrl, 'attr') ?>">
          <i class="ti ti-copy me-1"></i> Copiar enlace de subida
        </button>

        <?php if (! empty($soRequest['requester_email']) && in_array($status, [SecondOpinionRequestModel::STATUS_PAID_AWAITING_UPLOAD, SecondOpinionRequestModel::STATUS_PENDING_REVIEW, SecondOpinionRequestModel::STATUS_ASSIGNED], true)): ?>
          <form action="<?= base_url('second-opinion/' . (int) $soRequest['id'] . '/resend-upload-link') ?>" method="post" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-outline-primary w-100">
              <i class="ti ti-mail-forward me-1"></i> Reenviar enlace por correo
            </button>
          </form>
        <?php endif; ?>
      </div>
      <?php if (! $reportDone): ?>
        <small class="text-muted d-block mt-2">La entrega se habilitará cuando el informe médico esté firmado.</small>
      <?php endif; ?>
    </div>
  </div>

  <!-- Notas internas de coordinación -->
  <div class="card">
    <div class="card-header bg-primary-subtle">
      <h5 class="mb-0 text-primary fw-semibold">Notas internas de coordinación</h5>
    </div>
    <div class="card-body">
      <form action="<?= base_url('second-opinion/' . (int) $soRequest['id'] . '/notes') ?>" method="post">
        <?= csrf_field() ?>
        <textarea name="admin_notes" class="form-control mb-3" rows="3" placeholder="Anotaciones internas (no visibles para el paciente)..."><?= esc((string) ($soRequest['admin_notes'] ?? '')) ?></textarea>
        <button type="submit" class="btn btn-sm btn-primary">
          <i class="ti ti-device-floppy me-1"></i> Guardar notas
        </button>
      </form>
    </div>
  </div>
<?php endif; ?>

<?= $this->section('scripts') ?>
<script {csp-script-nonce}>
  (function() {
    function attachSwalConfirm(formId, opts) {
      var form = document.getElementById(formId);
      if (!form) return;
      form.addEventListener('submit', function(e) {
        if (form.dataset.confirmed === '1') return;
        e.preventDefault();
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: opts.title,
            text: opts.text,
            showCancelButton: true,
            confirmButtonText: opts.confirmText,
            cancelButtonText: 'Cancelar',
            customClass: {
              confirmButton: opts.confirmClass + ' me-2',
              cancelButton: 'btn btn-outline-secondary'
            },
            buttonsStyling: false
          }).then(function(result) {
            if (result.isConfirmed) {
              form.dataset.confirmed = '1';
              if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
              } else {
                form.submit();
              }
            }
          });
        } else if (confirm(opts.text)) {
          form.dataset.confirmed = '1';
          form.submit();
        }
      });
    }

    attachSwalConfirm('soRefundForm', {
      title: '¿Reembolsar en Stripe?',
      text: 'Se reembolsará el importe completo en Stripe. Esta acción no se puede deshacer.',
      confirmText: 'Sí, reembolsar',
      confirmClass: 'btn btn-danger'
    });

    attachSwalConfirm('soReopenUploadForm', {
      title: '¿Reabrir subida de CD/ZIP?',
      text: 'El solicitante podrá volver a subir archivos DICOM desde su enlace público.',
      confirmText: 'Sí, reabrir',
      confirmClass: 'btn btn-warning'
    });

    attachSwalConfirm('soDeleteForm', {
      title: '¿Eliminar solicitud?',
      text: 'Se eliminará permanentemente esta solicitud pendiente de pago. Esta acción no se puede deshacer.',
      confirmText: 'Sí, eliminar',
      confirmClass: 'btn btn-danger'
    });

    var btnCopy = document.getElementById('btnCopyUploadLink');
    if (btnCopy) {
      btnCopy.addEventListener('click', function() {
        var url = btnCopy.dataset.url || '';
        if (!url) return;
        var originalHtml = btnCopy.innerHTML;
        var markCopied = function() {
          btnCopy.innerHTML = '<i class="ti ti-check me-1"></i> Enlace copiado';
          setTimeout(function() { btnCopy.innerHTML = originalHtml; }, 2000);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(url).then(markCopied);
        } else {
          var tmp = document.createElement('input');
          tmp.value = url;
          document.body.appendChild(tmp);
          tmp.select();
          document.execCommand('copy');
          document.body.removeChild(tmp);
          markCopied();
        }
      });
    }
  })();
</script>
<?= $this->endSection() ?>

<?= view('template/footer') ?>

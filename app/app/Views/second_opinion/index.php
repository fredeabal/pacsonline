<?php
use App\Models\SecondOpinionRequestModel;
use App\Models\SecondOpinionTariffModel;

$statusVal       = (string) ($filters['status'] ?? 'all');
$searchVal       = (string) ($filters['q'] ?? '');
$hasActiveFilter = $searchVal !== '' || $statusVal !== 'all';

$statusBadgeClass = static function (string $badge): string {
    if (preg_match('/bg-([a-z]+)-subtle/', $badge, $m)) {
        return $badge . ' border border-' . $m[1] . '-subtle fs-2 fw-semibold';
    }
    return $badge . ' fs-2 fw-semibold';
};
?>
<?= view('template/header') ?>

<div class="card">
  <div class="card-header bg-primary-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="mb-0 text-primary fw-semibold">Solicitudes Online</h5>
    <div class="d-flex align-items-center gap-2">
      <?php if (! empty($canManage)): ?>
        <a href="<?= base_url('second-opinion/tariffs') ?>" class="btn btn-sm btn-outline-primary" title="Tarifario del portal">
          <i class="ti ti-currency-euro fs-4"></i> <span class="d-none d-md-inline ms-1">Tarifario</span>
        </a>
      <?php endif; ?>
      <a href="<?= base_url('request-report') ?>" target="_blank" rel="noopener" class="btn btn-sm btn-primary" title="Abrir portal público">
        <i class="ti ti-external-link fs-4"></i> <span class="d-none d-md-inline ms-1">Portal público</span>
      </a>
    </div>
  </div>

  <div class="card-body">
    <!-- KPIs rápidos (estilo Dashboard / Liquidación) -->
    <div class="row g-3 mb-4">
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border shadow-sm h-100 mb-0">
          <div class="card-body d-flex align-items-center gap-3 p-3">
            <span class="rounded-3 bg-warning-subtle text-warning p-3 flex-shrink-0">
              <i class="ti ti-inbox fs-7"></i>
            </span>
            <div class="min-w-0">
              <span class="text-muted fs-2 d-block">Por revisar</span>
              <h4 class="fw-bold mb-0"><?= (int) ($counts['pending_review'] ?? 0) ?></h4>
            </div>
          </div>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border shadow-sm h-100 mb-0">
          <div class="card-body d-flex align-items-center gap-3 p-3">
            <span class="rounded-3 bg-info-subtle text-info p-3 flex-shrink-0">
              <i class="ti ti-cloud-upload fs-7"></i>
            </span>
            <div class="min-w-0">
              <span class="text-muted fs-2 d-block">Pagadas (sin subir)</span>
              <h4 class="fw-bold mb-0"><?= (int) ($counts['paid_awaiting_upload'] ?? 0) ?></h4>
            </div>
          </div>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border shadow-sm h-100 mb-0">
          <div class="card-body d-flex align-items-center gap-3 p-3">
            <span class="rounded-3 bg-primary-subtle text-primary p-3 flex-shrink-0">
              <i class="ti ti-stethoscope fs-7"></i>
            </span>
            <div class="min-w-0">
              <span class="text-muted fs-2 d-block">En lectura</span>
              <h4 class="fw-bold mb-0"><?= (int) ($counts['assigned'] ?? 0) ?></h4>
            </div>
          </div>
        </div>
      </div>
      <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border shadow-sm h-100 mb-0">
          <div class="card-body d-flex align-items-center gap-3 p-3">
            <span class="rounded-3 bg-success-subtle text-success p-3 flex-shrink-0">
              <i class="ti ti-circle-check fs-7"></i>
            </span>
            <div class="min-w-0">
              <span class="text-muted fs-2 d-block">Entregadas</span>
              <h4 class="fw-bold mb-0"><?= (int) ($counts['completed'] ?? 0) ?></h4>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Filtros (estilo Listado de estudios) -->
    <form id="soFilterForm" method="get" action="<?= base_url('second-opinion') ?>" class="row g-2 mb-3">
      <div class="col-12 col-md-4">
        <div class="input-group flex-nowrap">
          <span class="input-group-text"><i class="ti ti-list-check"></i></span>
          <div class="flex-grow-1 min-w-0">
            <select name="status" id="soStatusFilter" class="form-select" aria-label="Filtrar por estado">
              <option value="all" <?= $statusVal === 'all' ? 'selected' : '' ?>>Estado: Todos</option>
              <?php foreach (SecondOpinionRequestModel::STATUS_META as $stKey => $stMeta): ?>
                <option value="<?= esc($stKey, 'attr') ?>" <?= $statusVal === $stKey ? 'selected' : '' ?>>
                  Estado: <?= esc($stMeta['label']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>
      <div class="col-12 col-md-8">
        <div class="input-group">
          <span class="input-group-text"><i class="ti ti-search"></i></span>
          <input type="text" name="q" class="form-control" value="<?= esc($searchVal) ?>" placeholder="Buscar por código INF-..., paciente, DNI o correo..." autocomplete="off">
          <?php if ($hasActiveFilter): ?>
            <a href="<?= base_url('second-opinion') ?>" class="input-group-text text-muted text-decoration-none" title="Limpiar filtros">
              <i class="ti ti-x"></i>
            </a>
          <?php endif; ?>
        </div>
      </div>
    </form>

    <!-- Vista Escritorio -->
    <div class="mb-4 border rounded-1 table-responsive d-none d-md-block" tabindex="0" role="region" aria-label="Listado de solicitudes online">
      <table class="table text-nowrap mb-0 align-middle table-hover" id="secondOpinionTable">
        <thead>
          <tr>
            <th>Código</th>
            <th>Paciente / Solicitante</th>
            <th class="text-center">Contratado</th>
            <th class="text-center">Detectado</th>
            <th class="text-end">Importe</th>
            <th>Médico</th>
            <th class="text-center">Estado</th>
            <th class="text-end pe-3">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($requests)): ?>
            <tr>
              <td colspan="8" class="text-center py-4 text-muted">
                <div class="py-3">
                  <i class="ti ti-inbox d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
                  <span>No hay solicitudes online registradas.</span>
                </div>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($requests as $r):
              $meta      = SecondOpinionRequestModel::statusMeta((string) $r['status']);
              $price     = SecondOpinionTariffModel::formatPrice((int) $r['amount_cents'], (string) ($r['currency'] ?: 'EUR'));
              $hasWarn   = ! empty($r['modality_mismatch']) || ((int) ($r['detected_studies_count'] ?? 0) > 1);
              $detailUrl = base_url('second-opinion/' . (int) $r['id']);
              $publicUrl = base_url('request-report/s/' . (string) $r['public_token']);
              $docLabel  = ! empty($r['assigned_doctor_id'])
                  ? (string) ($doctorsMap[(int) $r['assigned_doctor_id']] ?? ('#' . $r['assigned_doctor_id']))
                  : '';
              $createdDisp = ! empty($r['created_at']) ? format_date((string) $r['created_at']) : '—';
            ?>
              <tr class="cursor-pointer" onclick="window.location.href='<?= esc($detailUrl, 'attr') ?>'">
                <td>
                  <div class="fw-semibold text-body"><?= esc((string) $r['tracking_code']) ?></div>
                  <div class="text-muted small"><?= esc($createdDisp) ?></div>
                </td>
                <td>
                  <div class="fw-semibold text-body text-truncate" style="max-width: 220px;" title="<?= esc((string) $r['patient_name']) ?>"><?= esc((string) $r['patient_name']) ?></div>
                  <div class="text-muted small text-truncate" style="max-width: 220px;" title="<?= esc((string) $r['requester_email']) ?>"><?= esc((string) $r['requester_email']) ?></div>
                </td>
                <td class="text-center">
                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold">
                    <?= esc((string) $r['declared_modality']) ?><?= ! empty($r['declared_contrast']) ? ' +C' : '' ?>
                  </span>
                </td>
                <td class="text-center">
                  <?php if (! empty($r['detected_modality'])): ?>
                    <span class="badge <?= $hasWarn ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' ?> fs-2 fw-semibold"
                          title="<?= $hasWarn ? 'Discrepancia entre lo pagado y lo detectado en el CD/ZIP' : 'Modalidad detectada en Orthanc' ?>">
                      <?= esc((string) $r['detected_modality']) ?>
                      <?php if ((int) ($r['detected_studies_count'] ?? 0) > 1): ?>
                        (<?= (int) $r['detected_studies_count'] ?>)
                      <?php endif; ?>
                    </span>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td class="text-end fw-semibold"><?= esc($price) ?></td>
                <td class="text-truncate" style="max-width: 160px;" title="<?= esc($docLabel ?: 'Sin asignar') ?>">
                  <?= $docLabel !== '' ? esc($docLabel) : '<span class="text-muted">Sin asignar</span>' ?>
                </td>
                <td class="text-center">
                  <span class="badge <?= esc($statusBadgeClass($meta['badge'])) ?>"><?= esc($meta['label']) ?></span>
                </td>
                <td class="text-end pe-3" onclick="event.stopPropagation();">
                  <div class="dropdown dropstart d-inline-block">
                    <button type="button" class="btn btn-link text-muted p-1 d-inline-block border-0 shadow-none text-decoration-none" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" title="Acciones" aria-label="Acciones">
                      <i class="ti ti-dots-vertical fs-6"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                      <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="<?= esc($detailUrl) ?>">
                          <i class="ti ti-eye fs-5"></i> Ver solicitud
                        </a>
                      </li>
                      <?php if (! empty($r['study_instance_uid'])): ?>
                        <li>
                          <a class="dropdown-item d-flex align-items-center gap-2" href="<?= base_url('studies/case/' . urlencode((string) $r['study_instance_uid'])) ?>">
                            <i class="ti ti-folder-open fs-5"></i> Abrir caso DICOM
                          </a>
                        </li>
                      <?php endif; ?>
                      <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="<?= esc($publicUrl) ?>" target="_blank" rel="noopener">
                          <i class="ti ti-external-link fs-5"></i> Vista del solicitante
                        </a>
                      </li>
                      <?php if (! empty($canManage) && SecondOpinionRequestModel::canBeDeleted($r)): ?>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                          <form action="<?= base_url('second-opinion/' . (int) $r['id'] . '/delete') ?>" method="post" class="delete-so-form m-0" data-code="<?= esc((string) $r['tracking_code'], 'attr') ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="dropdown-item text-danger d-flex align-items-center gap-2">
                              <i class="ti ti-trash fs-5"></i> Eliminar solicitud
                            </button>
                          </form>
                        </li>
                      <?php endif; ?>
                    </ul>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Vista Móvil (Cards) -->
    <div class="d-block d-md-none" id="secondOpinionCards">
      <?php if (empty($requests)): ?>
        <div class="text-center py-4 text-muted">
          <i class="ti ti-inbox d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
          <span>No hay solicitudes online registradas.</span>
        </div>
      <?php else: ?>
        <?php foreach ($requests as $r):
          $meta      = SecondOpinionRequestModel::statusMeta((string) $r['status']);
          $price     = SecondOpinionTariffModel::formatPrice((int) $r['amount_cents'], (string) ($r['currency'] ?: 'EUR'));
          $hasWarn   = ! empty($r['modality_mismatch']) || ((int) ($r['detected_studies_count'] ?? 0) > 1);
          $detailUrl = base_url('second-opinion/' . (int) $r['id']);
          $publicUrl = base_url('request-report/s/' . (string) $r['public_token']);
          $docLabel  = ! empty($r['assigned_doctor_id'])
              ? (string) ($doctorsMap[(int) $r['assigned_doctor_id']] ?? ('#' . $r['assigned_doctor_id']))
              : 'Sin asignar';
        ?>
          <div class="card border shadow-sm mb-3 mobile-card-item cursor-pointer" onclick="window.location.href='<?= esc($detailUrl, 'attr') ?>'">
            <div class="card-body p-3 d-flex justify-content-between align-items-start gap-2">
              <div class="min-w-0">
                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                  <strong class="fw-semibold text-body"><?= esc((string) $r['tracking_code']) ?></strong>
                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold">
                    <?= esc((string) $r['declared_modality']) ?><?= ! empty($r['declared_contrast']) ? ' +C' : '' ?>
                  </span>
                  <?php if ($hasWarn && ! empty($r['detected_modality'])): ?>
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-2 fw-semibold">
                      <?= esc((string) $r['detected_modality']) ?>
                    </span>
                  <?php endif; ?>
                  <span class="badge <?= esc($statusBadgeClass($meta['badge'])) ?>"><?= esc($meta['label']) ?></span>
                </div>
                <div class="fw-semibold text-body text-truncate"><?= esc((string) $r['patient_name']) ?></div>
                <div class="text-muted small text-truncate"><?= esc((string) $r['requester_email']) ?></div>
                <div class="text-muted small mt-1">
                  <strong class="text-body"><?= esc($price) ?></strong> · <?= esc($docLabel) ?>
                </div>
              </div>
              <div class="flex-shrink-0" onclick="event.stopPropagation();">
                <div class="dropdown dropstart">
                  <button type="button" class="btn btn-link text-muted p-1 d-inline-block border-0 shadow-none text-decoration-none" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Acciones">
                    <i class="ti ti-dots-vertical fs-6"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                      <a class="dropdown-item d-flex align-items-center gap-2" href="<?= esc($detailUrl) ?>">
                        <i class="ti ti-eye fs-5"></i> Ver solicitud
                      </a>
                    </li>
                    <?php if (! empty($r['study_instance_uid'])): ?>
                      <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="<?= base_url('studies/case/' . urlencode((string) $r['study_instance_uid'])) ?>">
                          <i class="ti ti-folder-open fs-5"></i> Abrir caso DICOM
                        </a>
                      </li>
                    <?php endif; ?>
                    <li>
                      <a class="dropdown-item d-flex align-items-center gap-2" href="<?= esc($publicUrl) ?>" target="_blank" rel="noopener">
                        <i class="ti ti-external-link fs-5"></i> Vista del solicitante
                      </a>
                    </li>
                    <?php if (! empty($canManage) && SecondOpinionRequestModel::canBeDeleted($r)): ?>
                      <li><hr class="dropdown-divider"></li>
                      <li>
                        <form action="<?= base_url('second-opinion/' . (int) $r['id'] . '/delete') ?>" method="post" class="delete-so-form m-0" data-code="<?= esc((string) $r['tracking_code'], 'attr') ?>">
                          <?= csrf_field() ?>
                          <button type="submit" class="dropdown-item text-danger d-flex align-items-center gap-2">
                            <i class="ti ti-trash fs-5"></i> Eliminar solicitud
                          </button>
                        </form>
                      </li>
                    <?php endif; ?>
                  </ul>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <?php if (isset($pager) && $pager->getPageCount() > 1): ?>
      <div class="d-flex justify-content-end mt-3">
        <?= $pager->links() ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?= $this->section('scripts') ?>
<script {csp-script-nonce}>
  (function() {
    var statusSelect = document.getElementById('soStatusFilter');
    var filterForm   = document.getElementById('soFilterForm');
    if (statusSelect && filterForm) {
      statusSelect.addEventListener('change', function() {
        filterForm.submit();
      });
    }

    document.querySelectorAll('.delete-so-form').forEach(function(form) {
      form.addEventListener('submit', function(e) {
        if (form.dataset.confirmed === '1') return;
        e.preventDefault();
        var code = form.dataset.code || '';
        var msg  = code
          ? 'Se eliminará permanentemente la solicitud ' + code + ' pendiente de pago.'
          : 'Se eliminará permanentemente esta solicitud pendiente de pago.';
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: '¿Eliminar solicitud?',
            text: msg,
            showCancelButton: true,
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar',
            customClass: {
              confirmButton: 'btn btn-danger me-2',
              cancelButton: 'btn btn-outline-secondary'
            },
            buttonsStyling: false
          }).then(function(result) {
            if (result.isConfirmed) {
              form.dataset.confirmed = '1';
              form.submit();
            }
          });
        } else if (confirm(msg)) {
          form.dataset.confirmed = '1';
          form.submit();
        }
      });
    });
  })();
</script>
<?= $this->endSection() ?>

<?= view('template/footer') ?>

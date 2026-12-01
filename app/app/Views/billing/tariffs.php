<?= view('template/header') ?>

<div class="card">
  <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0 text-primary fw-semibold">Tarifario de Liquidación</h5>
    <div class="d-flex align-items-center gap-2">
      <a href="<?= base_url('billing') ?>" class="btn btn-sm btn-outline-primary" title="Volver a Liquidación">
        <i class="ti ti-arrow-left fs-4"></i> <span class="d-none d-md-inline ms-1">Volver</span>
      </a>
      <a href="<?= base_url('billing/tariffs/create') ?>" class="btn btn-sm btn-primary" title="Crear tarifa">
        <i class="ti ti-plus fs-4"></i> <span class="d-none d-md-inline ms-1">Nueva tarifa</span>
      </a>
    </div>
  </div>

  <div class="card-body">
    <div class="input-group mb-3">
      <span class="input-group-text"><i class="ti ti-search"></i></span>
      <input type="text" class="form-control table-search-input" data-target="#tariffsTable" data-cards-target="#tariffsCards" placeholder="Buscar por concepto, modalidad, centro o médico...">
    </div>

    <!-- Vista Escritorio -->
    <div class="mb-4 border rounded-1 table-responsive d-none d-md-block" tabindex="0" role="region" aria-label="Tarifas configuradas">
      <table class="table text-nowrap mb-0 align-middle table-hover" id="tariffsTable">
        <thead>
          <tr>
            <th>Concepto</th>
            <th class="text-center">Modalidad</th>
            <th>Centro</th>
            <th>Médico</th>
            <th class="text-end">Precio Base</th>
            <th class="text-end">Recargo Cte.</th>
            <th class="text-end">Recargo Urg.</th>
            <th class="text-center">Estado</th>
            <th class="text-end pe-3">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($tariffs)): ?>
            <tr>
              <td colspan="9" class="text-center py-4 text-muted">
                <div class="py-3">
                  <i class="ti ti-currency-euro d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
                  <span>No hay tarifas configuradas todavía.</span>
                </div>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($tariffs as $t):
              $sym     = \App\Models\BillingTariffModel::currencySymbol((string) $t['currency']);
              $tName   = \App\Models\BillingTariffModel::displayName($t);
              $cLabel  = ! empty($t['center_id']) ? ($centersById[(int) $t['center_id']] ?? ('Centro #' . (int) $t['center_id'])) : 'Todos';
              $dLabel  = ! empty($t['doctor_user_id']) ? ($doctorsById[(int) $t['doctor_user_id']] ?? ('Médico #' . (int) $t['doctor_user_id'])) : 'Todos';
              $editUrl = base_url('billing/tariffs/edit/' . (int) $t['id']);
            ?>
              <tr style="cursor: pointer;" onclick="window.location.href='<?= esc($editUrl, 'attr') ?>'">
                <td class="fw-semibold text-body"><?= esc($tName) ?></td>
                <td class="text-center">
                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($t['modality']) ?></span>
                </td>
                <td><?= esc($cLabel) ?></td>
                <td><?= esc($dLabel) ?></td>
                <td class="text-end fw-semibold"><?= number_format((float) $t['base_price'], 2, ',', '.') ?> <?= esc($sym) ?></td>
                <td class="text-end text-muted">+<?= number_format((float) ($t['contrast_surcharge'] ?? 0), 2, ',', '.') ?> <?= esc($sym) ?></td>
                <td class="text-end text-muted">+<?= number_format((float) $t['urgent_surcharge'], 2, ',', '.') ?> <?= esc($sym) ?></td>
                <td class="text-center">
                  <?php if (! empty($t['active'])): ?>
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success" style="width: 28px; height: 28px;" title="Activa">
                      <i class="ti ti-check fs-5"></i>
                    </div>
                  <?php else: ?>
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger" style="width: 28px; height: 28px;" title="Inactiva">
                      <i class="ti ti-x fs-5"></i>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="text-end pe-3" onclick="event.stopPropagation();">
                  <div class="dropdown dropstart d-inline-block">
                    <button type="button" class="btn btn-link text-muted p-1 d-inline-block border-0 shadow-none text-decoration-none" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" title="Acciones" aria-label="Acciones">
                      <i class="ti ti-dots-vertical fs-6"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                      <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="<?= esc($editUrl) ?>">
                          <i class="ti ti-pencil fs-5"></i> Editar
                        </a>
                      </li>
                      <li>
                        <form action="<?= base_url('billing/tariffs/delete/' . (int) $t['id']) ?>" method="post" class="d-inline delete-tariff-form">
                          <?= csrf_field() ?>
                          <button type="submit" class="dropdown-item d-flex align-items-center gap-2 text-danger">
                            <i class="ti ti-trash fs-5"></i> Eliminar
                          </button>
                        </form>
                      </li>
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
    <div class="d-block d-md-none" id="tariffsCards">
      <?php if (empty($tariffs)): ?>
        <div class="text-center py-4 text-muted">
          <i class="ti ti-currency-euro d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
          <span>No hay tarifas configuradas todavía.</span>
        </div>
      <?php else: ?>
        <?php foreach ($tariffs as $t):
          $sym     = \App\Models\BillingTariffModel::currencySymbol((string) $t['currency']);
          $tName   = \App\Models\BillingTariffModel::displayName($t);
          $cLabel  = ! empty($t['center_id']) ? ($centersById[(int) $t['center_id']] ?? ('Centro #' . (int) $t['center_id'])) : 'Todos los centros';
          $dLabel  = ! empty($t['doctor_user_id']) ? ($doctorsById[(int) $t['doctor_user_id']] ?? ('Médico #' . (int) $t['doctor_user_id'])) : 'Todos los médicos';
          $editUrl = base_url('billing/tariffs/edit/' . (int) $t['id']);
        ?>
          <div class="card border shadow-sm mb-3 mobile-card-item" style="cursor: pointer;" onclick="window.location.href='<?= esc($editUrl, 'attr') ?>'">
            <div class="card-body p-3 d-flex justify-content-between align-items-start gap-2">
              <div>
                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($t['modality']) ?></span>
                  <strong class="fw-semibold text-body"><?= esc($tName) ?></strong>
                  <strong class="fw-bold text-success"><?= number_format((float) $t['base_price'], 2, ',', '.') ?> <?= esc($sym) ?></strong>
                  <?php if ((float) ($t['contrast_surcharge'] ?? 0) > 0): ?>
                    <span class="badge bg-info-subtle text-info border border-info-subtle fs-2">+<?= number_format((float) $t['contrast_surcharge'], 2, ',', '.') ?> <?= esc($sym) ?> cte.</span>
                  <?php endif; ?>
                  <?php if ((float) $t['urgent_surcharge'] > 0): ?>
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-2">+<?= number_format((float) $t['urgent_surcharge'], 2, ',', '.') ?> <?= esc($sym) ?> urg.</span>
                  <?php endif; ?>
                </div>
                <span class="text-body small d-block fw-semibold"><?= esc($cLabel) ?> · <?= esc($dLabel) ?></span>
              </div>
              <div class="d-flex align-items-center gap-2 flex-shrink-0" onclick="event.stopPropagation();">
                <?php if (! empty($t['active'])): ?>
                  <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success" style="width: 28px; height: 28px;">
                    <i class="ti ti-check fs-5"></i>
                  </div>
                <?php else: ?>
                  <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger-subtle text-danger" style="width: 28px; height: 28px;">
                    <i class="ti ti-x fs-5"></i>
                  </div>
                <?php endif; ?>
                <div class="dropdown dropstart">
                  <button type="button" class="btn btn-link text-muted p-1 d-inline-block border-0 shadow-none text-decoration-none" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Acciones">
                    <i class="ti ti-dots-vertical fs-6"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <li>
                      <a class="dropdown-item d-flex align-items-center gap-2" href="<?= esc($editUrl) ?>">
                        <i class="ti ti-pencil fs-5"></i> Editar
                      </a>
                    </li>
                    <li>
                      <form action="<?= base_url('billing/tariffs/delete/' . (int) $t['id']) ?>" method="post" class="d-inline delete-tariff-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="dropdown-item d-flex align-items-center gap-2 text-danger">
                          <i class="ti ti-trash fs-5"></i> Eliminar
                        </button>
                      </form>
                    </li>
                  </ul>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<?= $this->section('scripts') ?>
<script {csp-script-nonce}>
  document.querySelectorAll('.delete-tariff-form').forEach(function(form) {
    form.addEventListener('submit', function(e) {
      e.preventDefault();
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'warning',
          title: '¿Eliminar tarifa?',
          text: 'Esta tarifa dejará de aplicarse en los cálculos de liquidación.',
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
            form.submit();
          }
        });
      } else if (confirm('¿Eliminar esta tarifa?')) {
        form.submit();
      }
    });
  });
</script>
<?= $this->endSection() ?>

<?= view('template/footer') ?>

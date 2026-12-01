<?php
use App\Models\SecondOpinionTariffModel;
?>
<?= view('template/header') ?>

<div class="card">
  <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h5 class="mb-0 text-primary fw-semibold">Tarifario del Portal de Solicitudes (EUR)</h5>
    <div class="d-flex align-items-center gap-2">
      <a href="<?= base_url('second-opinion') ?>" class="btn btn-sm btn-outline-primary" title="Volver a Solicitudes Online">
        <i class="ti ti-arrow-left fs-4"></i> <span class="d-none d-md-inline ms-1">Volver</span>
      </a>
      <a href="<?= base_url('request-report') ?>" target="_blank" rel="noopener" class="btn btn-sm btn-primary" title="Abrir portal público">
        <i class="ti ti-external-link fs-4"></i> <span class="d-none d-md-inline ms-1">Portal público</span>
      </a>
    </div>
  </div>

  <div class="card-body">
    <?php if (empty($tariffs)): ?>
      <div class="text-center py-4 text-muted">
        <i class="ti ti-currency-euro d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
        <span>No hay tarifas configuradas todavía.</span>
      </div>
    <?php else: ?>
      <div class="d-flex flex-column gap-3">
        <?php foreach ($tariffs as $t): ?>
          <div class="card border shadow-sm mb-0">
            <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center flex-wrap gap-2">
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc((string) $t['modality']) ?></span>
                <?php if (in_array((string) $t['modality'], ['RX', 'TC', 'RM'], true) || ! empty($t['with_contrast'])): ?>
                  <span class="badge <?= ! empty($t['with_contrast']) ? 'bg-warning-subtle text-warning border border-warning-subtle' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' ?> fs-2 fw-semibold">
                    <?= ! empty($t['with_contrast']) ? 'Con contraste' : 'Sin contraste' ?>
                  </span>
                <?php endif; ?>
              </div>
              <strong class="text-primary fs-5"><?= esc(SecondOpinionTariffModel::formatPrice((int) $t['price_cents'], (string) ($t['currency'] ?: 'EUR'))) ?></strong>
            </div>
            <div class="card-body">
              <form action="<?= base_url('second-opinion/tariffs/' . (int) $t['id']) ?>" method="post">
                <?= csrf_field() ?>

                <div class="row g-3 mb-3">
                  <div class="col-md-6">
                    <label class="form-label fw-semibold">Nombre visible</label>
                    <input type="text" name="label" class="form-control" value="<?= esc((string) $t['label']) ?>" required>
                  </div>

                  <div class="col-md-3">
                    <label class="form-label fw-semibold">Precio tarifa plana (EUR)</label>
                    <div class="input-group">
                      <input type="number" name="price_eur" step="0.01" min="1" class="form-control"
                             value="<?= esc(number_format(((int) $t['price_cents']) / 100, 2, '.', '')) ?>" required>
                      <span class="input-group-text">€</span>
                    </div>
                  </div>

                  <div class="col-md-3">
                    <label class="form-label fw-semibold">Plazo estimado (horas)</label>
                    <div class="input-group">
                      <input type="number" name="estimated_hours" min="1" max="720" class="form-control"
                             value="<?= (int) $t['estimated_hours'] ?>" required>
                      <span class="input-group-text">h</span>
                    </div>
                  </div>

                  <div class="col-12">
                    <label class="form-label fw-semibold">Descripción</label>
                    <textarea name="description" class="form-control" rows="2"><?= esc((string) ($t['description'] ?? '')) ?></textarea>
                  </div>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                  <div class="form-check form-switch mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" id="active_<?= (int) $t['id'] ?>" name="active" value="1" <?= ! empty($t['active']) ? 'checked' : '' ?>>
                    <label class="form-check-label fw-semibold" for="active_<?= (int) $t['id'] ?>">Activa en portal</label>
                  </div>
                  <button type="submit" class="btn btn-sm btn-primary">
                    <i class="ti ti-device-floppy me-1"></i> Guardar
                  </button>
                </div>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?= view('template/footer') ?>

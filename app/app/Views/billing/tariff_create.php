<?= view('template/header') ?>

<div class="card">
  <div class="card-header bg-primary-subtle d-flex justify-content-between align-items-center">
    <h5 class="mb-0 text-primary fw-semibold">Crear nueva tarifa</h5>
    <a href="<?= base_url('billing/tariffs') ?>" class="btn btn-sm btn-outline-primary">
      <i class="ti ti-arrow-left fs-4"></i> <span class="d-none d-md-inline ms-1">Volver</span>
    </a>
  </div>

  <div class="card-body">
    <form action="<?= base_url('billing/tariffs') ?>" method="post">
      <?= csrf_field() ?>

      <div class="row g-3">
        <div class="col-md-6">
          <label for="tariffName" class="form-label fw-semibold">Concepto / Nombre *</label>
          <input type="text" class="form-control" id="tariffName" name="name" value="<?= esc(old('name')) ?>" placeholder="Ej: Radiografía DX, Tomografía CT, Resonancia MR..." required>
        </div>

        <div class="col-md-6">
          <label for="tariffModality" class="form-label fw-semibold">Modalidad *</label>
          <select class="form-select" id="tariffModality" name="modality" required>
            <?php foreach ($modalities as $code => $label): ?>
              <option value="<?= esc($code) ?>" <?= old('modality', 'CT') === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-6">
          <label for="tariffCenter" class="form-label fw-semibold">Centro (opcional)</label>
          <select class="form-select" id="tariffCenter" name="center_id">
            <option value="">-- Todos los centros --</option>
            <?php foreach ($centers as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= (string) old('center_id') === (string) $c['id'] ? 'selected' : '' ?>>
                <?= esc($c['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-6">
          <label for="tariffDoctor" class="form-label fw-semibold">Médico (opcional)</label>
          <select class="form-select" id="tariffDoctor" name="doctor_user_id">
            <option value="">-- Todos los médicos --</option>
            <?php foreach ($doctors as $d): ?>
              <option value="<?= (int) $d['id'] ?>" <?= (string) old('doctor_user_id') === (string) $d['id'] ? 'selected' : '' ?>>
                <?= esc($d['label']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-3">
          <label for="tariffBasePrice" class="form-label fw-semibold">Precio base *</label>
          <input type="number" step="0.01" min="0" class="form-control" id="tariffBasePrice" name="base_price" value="<?= esc(old('base_price', '0.00')) ?>" required>
        </div>

        <div class="col-md-3">
          <label for="tariffContrast" class="form-label fw-semibold">Recargo contraste</label>
          <input type="number" step="0.01" min="0" class="form-control" id="tariffContrast" name="contrast_surcharge" value="<?= esc(old('contrast_surcharge', '0.00')) ?>">
        </div>

        <div class="col-md-3">
          <label for="tariffUrgent" class="form-label fw-semibold">Recargo urgente</label>
          <input type="number" step="0.01" min="0" class="form-control" id="tariffUrgent" name="urgent_surcharge" value="<?= esc(old('urgent_surcharge', '0.00')) ?>">
        </div>

        <div class="col-md-3">
          <label for="tariffCurrency" class="form-label fw-semibold">Moneda *</label>
          <select class="form-select" id="tariffCurrency" name="currency" required>
            <?php foreach ($currencies as $code => $label): ?>
              <option value="<?= esc($code) ?>" <?= old('currency', 'EUR') === $code ? 'selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-12">
          <label for="tariffNotes" class="form-label fw-semibold">Notas (opcional)</label>
          <input type="text" class="form-control" id="tariffNotes" name="notes" value="<?= esc(old('notes')) ?>" placeholder="Ej: Convenio 2026">
        </div>

        <div class="col-12 pt-1">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" id="tariffActive" name="active" value="1" <?= old('active', '1') ? 'checked' : '' ?>>
            <label class="form-check-label fw-semibold" for="tariffActive">Tarifa activa</label>
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-center gap-2 mt-4">
        <a href="<?= base_url('billing/tariffs') ?>" class="btn btn-sm btn-dark">Cancelar</a>
        <button type="submit" class="btn btn-sm btn-primary">
          <i class="ti ti-device-floppy me-1"></i> Guardar Tarifa
        </button>
      </div>
    </form>
  </div>
</div>

<?= view('template/footer') ?>

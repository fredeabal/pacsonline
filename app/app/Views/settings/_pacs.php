<?php /** Pestaña de configuración y estado del servidor PACS Orthanc (AET, puerto DICOM y base de datos). */ ?>
<div class="row g-3 mb-4">
  <div class="col-sm-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <span class="rounded-3 <?= $orthancAlive ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> p-3">
          <i class="ti ti-server fs-7"></i>
        </span>
        <div>
          <span class="text-muted fs-2 d-block">Servidor PACS</span>
          <h5 class="fw-bold mb-0 <?= $orthancAlive ? 'text-success' : 'text-danger' ?>">
            <?= $orthancAlive ? 'Conectado' : 'Sin conexión' ?>
          </h5>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <span class="rounded-3 bg-primary-subtle text-primary p-3">
          <i class="ti ti-scan fs-7"></i>
        </span>
        <div>
          <span class="text-muted fs-2 d-block">AE Title activo</span>
          <h5 class="fw-bold mb-0 text-primary"><?= esc($pacsAet) ?></h5>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <span class="rounded-3 bg-primary-subtle text-primary p-3">
          <i class="ti ti-plug fs-7"></i>
        </span>
        <div>
          <span class="text-muted fs-2 d-block">Puerto DICOM</span>
          <h5 class="fw-bold mb-0 text-primary"><?= (int) $pacsPort ?></h5>
        </div>
      </div>
    </div>
  </div>

  <div class="col-sm-6 col-xl-3">
    <div class="card border-0 shadow-sm h-100">
      <div class="card-body d-flex align-items-center gap-3">
        <span class="rounded-3 bg-primary-subtle text-primary p-3">
          <i class="ti ti-database fs-7"></i>
        </span>
        <div>
          <span class="text-muted fs-2 d-block">Base de datos</span>
          <?php $dbDriver = db_connect()->DBDriver; ?>
          <h5 class="fw-bold mb-0 text-body"><?= esc($dbDriver === 'Postgre' ? 'PostgreSQL' : $dbDriver) ?></h5>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-header bg-primary-subtle">
    <h5 class="mb-0 text-primary fw-semibold">Parámetros de conexión DICOM</h5>
  </div>
  <div class="card-body">
    <div class="row g-3">
      <div class="col-md-6">
        <label for="aet" class="form-label fw-semibold">AE Title del PACS</label>
        <input type="text" class="form-control text-uppercase bg-light" id="aet" value="<?= esc($pacsAet) ?>" readonly>
        <div class="form-text">Identificador DICOM configurado en el servidor.</div>
      </div>

      <div class="col-md-6">
        <label for="dicom_port" class="form-label fw-semibold">Puerto DICOM</label>
        <input type="number" class="form-control bg-light" id="dicom_port" value="<?= (int) $pacsPort ?>" readonly>
        <div class="form-text">Puerto de recepción DICOM configurado en el servidor.</div>
      </div>
    </div>
  </div>
</div>

<?php $attachReportPdf = ! empty($pacs['attachReportPdf']); ?>
<div class="card">
  <div class="card-header bg-primary-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="mb-0 text-primary fw-semibold">Opciones y automatizaciones PACS</h5>
  </div>
  <div class="card-body">
    <form action="<?= base_url('settings/pacs') ?>" method="post">
      <?= csrf_field() ?>

      <div class="list-group list-group-flush mb-4">
        <div class="list-group-item px-0 py-3">
          <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="attach_report_pdf" name="attach_report_pdf" value="1" <?= $attachReportPdf ? 'checked' : '' ?>>
            <label class="form-check-label fw-semibold" for="attach_report_pdf">
              Adjuntar informe en PDF (DICOM)
            </label>
          </div>
        </div>
      </div>

      <div class="d-flex justify-content-center">
        <button type="submit" class="btn btn-sm btn-primary">
          <i class="ti ti-device-floppy me-1"></i> Guardar Opciones PACS
        </button>
      </div>
    </form>
  </div>
</div>

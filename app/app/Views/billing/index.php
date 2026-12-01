<?= view('template/header') ?>

<?php
  $filters = $report['filters'];
  $scope   = $report['scope'];
  $kpis    = $report['kpis'];

  // Query string actual para el enlace de exportación
  $exportParams = array_filter([
      'month'     => $filters['month'],
      'date_from' => $filters['month'] === '' ? $filters['date_from'] : '',
      'date_to'   => $filters['month'] === '' ? $filters['date_to'] : '',
      'center_id' => $scope['mode'] !== 'center' && $filters['center_id'] !== null ? (string) $filters['center_id'] : '',
      'doctor_id' => $scope['mode'] !== 'own' && $filters['doctor_id'] !== null ? (string) $filters['doctor_id'] : '',
      'modality'  => $filters['modality'],
      'priority'  => $filters['priority'],
  ], static fn ($v): bool => $v !== '');
  $exportQuery = http_build_query($exportParams);
  $excelUrl    = base_url('billing/export/excel') . ($exportQuery !== '' ? '?' . $exportQuery : '');

  $baseMonthTs  = strtotime(($filters['month'] !== '' ? $filters['month'] : substr($filters['date_from'], 0, 7)) . '-01') ?: time();
  $monthDisplay = $filters['month'] !== '' ? date('m/Y', $baseMonthTs) : '';
  $dateFromDisp = format_date($filters['date_from'], '');
  $dateToDisp   = format_date($filters['date_to'], '');

  $showByDoctor  = $scope['mode'] !== 'own';
  $showByCenter  = $scope['mode'] !== 'center';
  $defaultTab    = $showByDoctor ? 'doctors' : ($showByCenter ? 'centers' : 'modalities');
  $tabCount      = ($showByDoctor ? 1 : 0) + ($showByCenter ? 1 : 0) + 2;
  $mobileTabCols = $tabCount === 3 ? 3 : 2;
  $detailSearchPlaceholder = match ($scope['mode']) {
      'own'    => 'Buscar por paciente, centro, modalidad o procedimiento...',
      'center' => 'Buscar por paciente, médico, modalidad o procedimiento...',
      default  => 'Buscar por paciente, médico, centro, modalidad o procedimiento...',
  };
?>

<div class="card mb-3">
  <div class="card-header bg-primary-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <h5 class="mb-0 text-primary fw-semibold">Liquidación Mensual</h5>
      <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($scope['label']) ?></span>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <a href="<?= esc($excelUrl) ?>" class="btn btn-sm btn-primary" title="Exportar Excel (.xlsx)">
        <i class="ti ti-file-spreadsheet fs-4"></i> <span class="d-none d-md-inline ms-1">Excel (.xlsx)</span>
      </a>
    </div>
  </div>

  <div class="card-body">
    <!-- Filtros automáticos -->
    <form id="billingFilterForm" method="get" action="<?= base_url('billing') ?>" class="row g-3 align-items-end mb-4">
      <div class="col-12 col-sm-6 col-lg-4">
        <label for="filterMonth" class="form-label fw-semibold">Mes</label>
        <div class="input-group">
          <span class="input-group-text"><i class="ti ti-calendar"></i></span>
          <input type="text" class="form-control monthpicker-input" id="filterMonth" name="month" value="<?= esc($monthDisplay) ?>" placeholder="mm/aaaa" autocomplete="off">
        </div>
      </div>

      <div class="col-12 col-sm-6 col-lg-4">
        <label for="filterDateFrom" class="form-label fw-semibold">Desde</label>
        <div class="input-group">
          <span class="input-group-text"><i class="ti ti-calendar"></i></span>
          <input type="text" class="form-control datepicker-input" id="filterDateFrom" name="date_from" value="<?= esc($dateFromDisp) ?>" placeholder="dd/mm/aaaa" autocomplete="off">
        </div>
      </div>

      <div class="col-12 col-sm-6 col-lg-4">
        <label for="filterDateTo" class="form-label fw-semibold">Hasta</label>
        <div class="input-group">
          <span class="input-group-text"><i class="ti ti-calendar-event"></i></span>
          <input type="text" class="form-control datepicker-input" id="filterDateTo" name="date_to" value="<?= esc($dateToDisp) ?>" placeholder="dd/mm/aaaa" autocomplete="off">
        </div>
      </div>

      <?php if ($scope['mode'] !== 'center'): ?>
        <div class="col-12 col-sm-6 col-lg-3">
          <label for="filterCenter" class="form-label fw-semibold">Centro remitente</label>
          <div class="input-group flex-nowrap">
            <span class="input-group-text"><i class="ti ti-building-hospital"></i></span>
            <div class="flex-grow-1 min-w-0">
              <select class="form-select" id="filterCenter" name="center_id">
                <option value="">Todos los centros</option>
                <option value="0" <?= $filters['center_id'] === 0 ? 'selected' : '' ?>>Sin centro asignado</option>
                <?php foreach ($centers as $c): ?>
                  <option value="<?= (int) $c['id'] ?>" <?= $filters['center_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                    <?= esc($c['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($scope['mode'] !== 'own'): ?>
        <div class="col-12 col-sm-6 col-lg-3">
          <label for="filterDoctor" class="form-label fw-semibold">Médico informante</label>
          <div class="input-group flex-nowrap">
            <span class="input-group-text"><i class="ti ti-stethoscope"></i></span>
            <div class="flex-grow-1 min-w-0">
              <select class="form-select" id="filterDoctor" name="doctor_id">
                <option value="">Todos los médicos</option>
                <?php foreach ($doctors as $d): ?>
                  <option value="<?= (int) $d['id'] ?>" <?= $filters['doctor_id'] === (int) $d['id'] ? 'selected' : '' ?>>
                    <?= esc($d['label']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
        </div>
      <?php endif; ?>

      <div class="col-12 col-sm-6 col-lg-3">
        <label for="filterModality" class="form-label fw-semibold">Modalidad</label>
        <div class="input-group flex-nowrap">
          <span class="input-group-text"><i class="ti ti-scan"></i></span>
          <div class="flex-grow-1 min-w-0">
            <select class="form-select" id="filterModality" name="modality">
              <option value="">Todas las modalidades</option>
              <?php foreach ($modalities as $code => $label): ?>
                <?php if ($code === '*') continue; ?>
                <option value="<?= esc($code) ?>" <?= $filters['modality'] === $code ? 'selected' : '' ?>><?= esc($code) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <div class="col-12 col-sm-6 col-lg-3">
        <label for="filterPriority" class="form-label fw-semibold">Prioridad</label>
        <div class="input-group flex-nowrap">
          <span class="input-group-text"><i class="ti ti-urgent"></i></span>
          <div class="flex-grow-1 min-w-0">
            <select class="form-select billing-auto-filter" id="filterPriority" name="priority">
              <option value="">Todas</option>
              <option value="normal" <?= $filters['priority'] === 'normal' ? 'selected' : '' ?>>Normal</option>
              <option value="urgent" <?= $filters['priority'] === 'urgent' ? 'selected' : '' ?>>Urgente</option>
            </select>
          </div>
        </div>
      </div>
    </form>

    <!-- Tarjetas KPI (estilo Dashboard Modernize) -->
    <div class="row g-3 mb-4">
      <div class="col-12 col-md-4">
        <div class="card border shadow-sm h-100 mb-0">
          <div class="card-body d-flex align-items-center gap-3 p-3">
            <span class="rounded-3 bg-primary-subtle text-primary p-3 flex-shrink-0">
              <i class="ti ti-file-check fs-7"></i>
            </span>
            <div class="min-w-0">
              <span class="text-muted fs-2 d-block">Estudios Informados</span>
              <h4 class="fw-bold mb-0"><?= number_format((int) $kpis['total_studies'], 0, ',', '.') ?></h4>
              <span class="text-muted fs-2"><?= esc($dateFromDisp) ?> – <?= esc($dateToDisp) ?></span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="card border shadow-sm h-100 mb-0">
          <div class="card-body d-flex align-items-center gap-3 p-3">
            <span class="rounded-3 bg-danger-subtle text-danger p-3 flex-shrink-0">
              <i class="ti ti-urgent fs-7"></i>
            </span>
            <div class="min-w-0">
              <span class="text-muted fs-2 d-block">Urgentes / Normales</span>
              <h4 class="fw-bold mb-0">
                <span class="<?= (int) $kpis['urgent_studies'] > 0 ? 'text-danger' : '' ?>"><?= (int) $kpis['urgent_studies'] ?></span>
                <span class="text-muted fw-normal fs-4">/ <?= (int) $kpis['normal_studies'] ?></span>
              </h4>
              <span class="text-muted fs-2">Prioridad de los estudios informados</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-12 col-md-4">
        <div class="card border shadow-sm h-100 mb-0">
          <div class="card-body d-flex align-items-center gap-3 p-3">
            <span class="rounded-3 bg-info-subtle text-info p-3 flex-shrink-0">
              <i class="ti <?= $scope['mode'] === 'center' ? 'ti-stethoscope' : 'ti-building-hospital' ?> fs-7"></i>
            </span>
            <div class="min-w-0">
              <span class="text-muted fs-2 d-block">
                <?= $scope['mode'] === 'own' ? 'Centros Informados' : ($scope['mode'] === 'center' ? 'Médicos Informantes' : 'Centros / Médicos') ?>
              </span>
              <h4 class="fw-bold mb-0">
                <?php if ($scope['mode'] === 'own'): ?>
                  <?= (int) $kpis['active_centers'] ?>
                <?php elseif ($scope['mode'] === 'center'): ?>
                  <?= (int) $kpis['active_doctors'] ?>
                <?php else: ?>
                  <?= (int) $kpis['active_centers'] ?> / <?= (int) $kpis['active_doctors'] ?>
                <?php endif; ?>
              </h4>
              <span class="text-muted fs-2">Con actividad en el período</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Pestañas de Desglose (en móvil: rejilla de botones iguales sin scroll; en escritorio: pestañas) -->
    <style>
      #billingTabs .nav-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
      }
      @media (max-width: 767.98px) {
        #billingTabs {
          display: grid !important;
          grid-template-columns: repeat(<?= (int) $mobileTabCols ?>, minmax(0, 1fr));
          gap: 0.5rem;
          border-bottom: 0;
        }
        #billingTabs .nav-item {
          width: 100%;
        }
        #billingTabs .nav-link {
          width: 100%;
          min-height: 42px;
          padding: 0.5rem 0.65rem;
          border: 1px solid var(--bs-border-color);
          border-radius: 8px;
          font-size: 0.875rem;
        }
        #billingTabs .nav-link.active {
          border-color: var(--bs-primary);
        }
      }
    </style>
    <ul class="nav nav-tabs mb-3" id="billingTabs" role="tablist" aria-label="Desglose de liquidación">
      <?php if ($showByDoctor): ?>
        <li class="nav-item" role="presentation">
          <button class="nav-link text-nowrap <?= $defaultTab === 'doctors' ? 'active' : '' ?>" id="tab-doctors" data-bs-toggle="tab" data-bs-target="#pane-doctors" type="button" role="tab" aria-selected="<?= $defaultTab === 'doctors' ? 'true' : 'false' ?>">
            <i class="ti ti-stethoscope"></i>
            <span>Por Médico</span>
          </button>
        </li>
      <?php endif; ?>

      <?php if ($showByCenter): ?>
        <li class="nav-item" role="presentation">
          <button class="nav-link text-nowrap <?= $defaultTab === 'centers' ? 'active' : '' ?>" id="tab-centers" data-bs-toggle="tab" data-bs-target="#pane-centers" type="button" role="tab" aria-selected="<?= $defaultTab === 'centers' ? 'true' : 'false' ?>">
            <i class="ti ti-building-hospital"></i>
            <span>Por Centro</span>
          </button>
        </li>
      <?php endif; ?>

      <li class="nav-item" role="presentation">
        <button class="nav-link text-nowrap <?= $defaultTab === 'modalities' ? 'active' : '' ?>" id="tab-modalities" data-bs-toggle="tab" data-bs-target="#pane-modalities" type="button" role="tab" aria-selected="<?= $defaultTab === 'modalities' ? 'true' : 'false' ?>">
          <i class="ti ti-category"></i>
          <span>Modalidad</span>
        </button>
      </li>

      <li class="nav-item" role="presentation">
        <button class="nav-link text-nowrap" id="tab-details" data-bs-toggle="tab" data-bs-target="#pane-details" type="button" role="tab" aria-selected="false">
          <i class="ti ti-list-details"></i>
          <span>Detalle</span>
        </button>
      </li>
    </ul>

    <div class="tab-content" id="billingTabsContent">
      <!-- Tab 1: Por Médico -->
      <?php if ($showByDoctor): ?>
        <div class="tab-pane fade <?= $defaultTab === 'doctors' ? 'show active' : '' ?>" id="pane-doctors" role="tabpanel">
          <!-- Vista Escritorio -->
          <div class="mb-4 border rounded-1 table-responsive d-none d-md-block" tabindex="0" role="region" aria-label="Liquidación agrupada por médico">
            <table class="table text-nowrap mb-0 align-middle table-hover">
              <thead>
                <tr>
                  <th>Médico Informante</th>
                  <th>Especialidad</th>
                  <?php if ($showByCenter): ?>
                    <th class="text-center">Centros</th>
                  <?php endif; ?>
                  <th class="text-center">Normales</th>
                  <th class="text-center">Urgentes</th>
                  <th class="text-center pe-3">Total Estudios</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($report['byDoctor'])): ?>
                  <tr>
                    <td colspan="<?= $showByCenter ? 6 : 5 ?>" class="text-center py-4 text-muted">No hay estudios informados en el período seleccionado.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($report['byDoctor'] as $row):
                    $normalCnt = max(0, (int) $row['studies_count'] - (int) $row['urgent_count']);
                  ?>
                    <tr>
                      <td><strong class="fw-semibold text-body"><?= esc($row['doctor_name']) ?></strong></td>
                      <td class="text-muted"><?= esc($row['specialty'] ?: '-') ?></td>
                      <?php if ($showByCenter): ?>
                        <td class="text-center"><?= count($row['centers']) ?></td>
                      <?php endif; ?>
                      <td class="text-center"><?= $normalCnt ?></td>
                      <td class="text-center">
                        <?php if ((int) $row['urgent_count'] > 0): ?>
                          <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-2 fw-semibold"><?= (int) $row['urgent_count'] ?></span>
                        <?php else: ?>
                          <span class="text-muted">0</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-center pe-3 fw-bold text-primary"><?= (int) $row['studies_count'] ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <tr class="table-light fw-bold">
                    <td colspan="<?= $showByCenter ? 3 : 2 ?>">TOTAL</td>
                    <td class="text-center"><?= (int) $kpis['normal_studies'] ?></td>
                    <td class="text-center"><?= (int) $kpis['urgent_studies'] ?></td>
                    <td class="text-center pe-3 text-primary"><?= (int) $kpis['total_studies'] ?></td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <!-- Vista Móvil (Cards) -->
          <div class="d-block d-md-none">
            <?php if (empty($report['byDoctor'])): ?>
              <div class="text-center py-4 text-muted">No hay estudios informados en el período seleccionado.</div>
            <?php else: ?>
              <?php foreach ($report['byDoctor'] as $row): ?>
                <div class="card border shadow-sm mb-3 mobile-card-item">
                  <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                      <div>
                        <strong class="d-block fw-semibold text-body"><?= esc($row['doctor_name']) ?></strong>
                        <span class="text-muted small"><?= esc($row['specialty'] ?: 'Médico informante') ?></span>
                      </div>
                      <span class="fw-bold text-primary"><?= (int) $row['studies_count'] ?> est.</span>
                    </div>
                    <?php if ($showByCenter || (int) $row['urgent_count'] > 0): ?>
                      <div class="d-flex flex-wrap gap-2 small">
                        <?php if ($showByCenter): ?>
                          <span class="badge bg-info-subtle text-info border border-info-subtle fs-2"><?= count($row['centers']) ?> centros</span>
                        <?php endif; ?>
                        <?php if ((int) $row['urgent_count'] > 0): ?>
                          <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-2"><?= (int) $row['urgent_count'] ?> urgentes</span>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Tab 2: Por Centro Remitente -->
      <?php if ($showByCenter): ?>
        <div class="tab-pane fade <?= $defaultTab === 'centers' ? 'show active' : '' ?>" id="pane-centers" role="tabpanel">
          <!-- Vista Escritorio -->
          <div class="mb-4 border rounded-1 table-responsive d-none d-md-block" tabindex="0" role="region" aria-label="Liquidación agrupada por centro remitente">
            <table class="table text-nowrap mb-0 align-middle table-hover">
              <thead>
                <tr>
                  <th>Centro Remitente</th>
                  <?php if ($showByDoctor): ?>
                    <th class="text-center">Médicos</th>
                  <?php endif; ?>
                  <th class="text-center">Normales</th>
                  <th class="text-center">Urgentes</th>
                  <th class="text-center pe-3">Total Estudios</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($report['byCenter'])): ?>
                  <tr>
                    <td colspan="<?= $showByDoctor ? 5 : 4 ?>" class="text-center py-4 text-muted">No hay estudios informados en el período seleccionado.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($report['byCenter'] as $row):
                    $normalCnt = max(0, (int) $row['studies_count'] - (int) $row['urgent_count']);
                  ?>
                    <tr>
                      <td><strong class="fw-semibold text-body"><?= esc($row['center_name']) ?></strong></td>
                      <?php if ($showByDoctor): ?>
                        <td class="text-center"><?= count($row['doctors']) ?></td>
                      <?php endif; ?>
                      <td class="text-center"><?= $normalCnt ?></td>
                      <td class="text-center">
                        <?php if ((int) $row['urgent_count'] > 0): ?>
                          <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-2 fw-semibold"><?= (int) $row['urgent_count'] ?></span>
                        <?php else: ?>
                          <span class="text-muted">0</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-center pe-3 fw-bold text-primary"><?= (int) $row['studies_count'] ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <tr class="table-light fw-bold">
                    <td colspan="<?= $showByDoctor ? 2 : 1 ?>">TOTAL</td>
                    <td class="text-center"><?= (int) $kpis['normal_studies'] ?></td>
                    <td class="text-center"><?= (int) $kpis['urgent_studies'] ?></td>
                    <td class="text-center pe-3 text-primary"><?= (int) $kpis['total_studies'] ?></td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

          <!-- Vista Móvil (Cards) -->
          <div class="d-block d-md-none">
            <?php if (empty($report['byCenter'])): ?>
              <div class="text-center py-4 text-muted">No hay estudios informados en el período seleccionado.</div>
            <?php else: ?>
              <?php foreach ($report['byCenter'] as $row): ?>
                <div class="card border shadow-sm mb-3 mobile-card-item">
                  <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                      <strong class="fw-semibold text-body"><?= esc($row['center_name']) ?></strong>
                      <span class="fw-bold text-primary"><?= (int) $row['studies_count'] ?> est.</span>
                    </div>
                    <?php if ($showByDoctor || (int) $row['urgent_count'] > 0): ?>
                      <div class="d-flex flex-wrap gap-2 small">
                        <?php if ($showByDoctor): ?>
                          <span class="badge bg-info-subtle text-info border border-info-subtle fs-2"><?= count($row['doctors']) ?> médicos</span>
                        <?php endif; ?>
                        <?php if ((int) $row['urgent_count'] > 0): ?>
                          <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-2"><?= (int) $row['urgent_count'] ?> urgentes</span>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- Tab 3: Por Modalidad y Procedimiento -->
      <div class="tab-pane fade <?= $defaultTab === 'modalities' ? 'show active' : '' ?>" id="pane-modalities" role="tabpanel">
        <!-- Vista Escritorio -->
        <div class="mb-4 border rounded-1 table-responsive d-none d-md-block" tabindex="0" role="region" aria-label="Liquidación agrupada por modalidad y procedimiento">
          <table class="table text-nowrap mb-0 align-middle table-hover">
            <thead>
              <tr>
                <th class="text-center">Modalidad</th>
                <th>Procedimiento / Descripción</th>
                <th class="text-center">Normales</th>
                <th class="text-center">Urgentes</th>
                <th class="text-center pe-3">Total Estudios</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($report['byModalityProcedure'])): ?>
                <tr>
                  <td colspan="5" class="text-center py-4 text-muted">No hay estudios informados en el período seleccionado.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($report['byModalityProcedure'] as $row):
                  $normalCnt = max(0, (int) $row['studies_count'] - (int) $row['urgent_count']);
                ?>
                  <tr>
                    <td class="text-center">
                      <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($row['modality']) ?></span>
                    </td>
                    <td class="fw-semibold text-body"><?= esc($row['procedure']) ?></td>
                    <td class="text-center"><?= $normalCnt ?></td>
                    <td class="text-center">
                      <?php if ((int) $row['urgent_count'] > 0): ?>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-2 fw-semibold"><?= (int) $row['urgent_count'] ?></span>
                      <?php else: ?>
                        <span class="text-muted">0</span>
                      <?php endif; ?>
                    </td>
                    <td class="text-center pe-3 fw-bold text-primary"><?= (int) $row['studies_count'] ?></td>
                  </tr>
                <?php endforeach; ?>
                <tr class="table-light fw-bold">
                  <td colspan="2">TOTAL</td>
                  <td class="text-center"><?= (int) $kpis['normal_studies'] ?></td>
                  <td class="text-center"><?= (int) $kpis['urgent_studies'] ?></td>
                  <td class="text-center pe-3 text-primary"><?= (int) $kpis['total_studies'] ?></td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Vista Móvil (Cards) -->
        <div class="d-block d-md-none">
          <?php if (empty($report['byModalityProcedure'])): ?>
            <div class="text-center py-4 text-muted">No hay estudios informados en el período seleccionado.</div>
          <?php else: ?>
            <?php foreach ($report['byModalityProcedure'] as $row): ?>
              <div class="card border shadow-sm mb-3 mobile-card-item">
                <div class="card-body p-3">
                  <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div>
                      <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold mb-1"><?= esc($row['modality']) ?></span>
                      <strong class="d-block fw-semibold text-body"><?= esc($row['procedure']) ?></strong>
                    </div>
                    <span class="fw-bold text-primary"><?= (int) $row['studies_count'] ?> est.</span>
                  </div>
                  <?php if ((int) $row['urgent_count'] > 0): ?>
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-2"><?= (int) $row['urgent_count'] ?> urgentes</span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Tab 4: Detalle Estudio por Estudio -->
      <?php $detailColCount = 5 + ($showByCenter ? 1 : 0) + ($showByDoctor ? 1 : 0); ?>
      <div class="tab-pane fade" id="pane-details" role="tabpanel">
        <div class="input-group mb-3">
          <span class="input-group-text"><i class="ti ti-search"></i></span>
          <input type="text" class="form-control table-search-input" data-target="#billingDetailsTable" data-cards-target="#billingDetailsCards" placeholder="<?= esc($detailSearchPlaceholder, 'attr') ?>">
        </div>

        <!-- Vista Escritorio -->
        <div class="mb-4 border rounded-1 table-responsive d-none d-md-block" tabindex="0" role="region" aria-label="Detalle de estudios informados">
          <table class="table text-nowrap mb-0 align-middle table-hover" id="billingDetailsTable">
            <thead>
              <tr>
                <th>Fecha</th>
                <th>Paciente</th>
                <?php if ($showByCenter): ?>
                  <th>Centro</th>
                <?php endif; ?>
                <?php if ($showByDoctor): ?>
                  <th>Médico</th>
                <?php endif; ?>
                <th class="text-center">Modalidad</th>
                <th>Procedimiento</th>
                <th class="text-center pe-3">Prioridad</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($report['details'])): ?>
                <tr>
                  <td colspan="<?= $detailColCount ?>" class="text-center py-4 text-muted">No hay estudios informados en el período seleccionado.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($report['details'] as $row):
                  $caseUrl = base_url('studies/case/' . urlencode((string) $row['study_instance_uid']));
                ?>
                  <tr style="cursor: pointer;" onclick="window.location.href='<?= esc($caseUrl, 'attr') ?>'">
                    <td class="text-muted small"><?= esc(format_date($row['reported_at'])) ?></td>
                    <td class="fw-semibold text-body"><?= esc($row['patient_name']) ?></td>
                    <?php if ($showByCenter): ?>
                      <td><?= esc($row['center_name']) ?></td>
                    <?php endif; ?>
                    <?php if ($showByDoctor): ?>
                      <td><?= esc($row['doctor_name']) ?></td>
                    <?php endif; ?>
                    <td class="text-center">
                      <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($row['modality']) ?></span>
                    </td>
                    <td class="text-truncate" style="max-width: 260px;" title="<?= esc($row['procedure']) ?>"><?= esc($row['procedure']) ?></td>
                    <td class="text-center pe-3">
                      <?php if ($row['priority'] === 'urgent'): ?>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-2 fw-semibold">Urgente</span>
                      <?php else: ?>
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle fs-2 fw-semibold">Normal</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Vista Móvil (Cards) -->
        <div class="d-block d-md-none" id="billingDetailsCards">
          <?php if (empty($report['details'])): ?>
            <div class="text-center py-4 text-muted">No hay estudios informados en el período seleccionado.</div>
          <?php else: ?>
            <?php foreach ($report['details'] as $row):
              $caseUrl   = base_url('studies/case/' . urlencode((string) $row['study_instance_uid']));
              $metaLine1 = array_filter([
                  format_date($row['reported_at']),
                  $showByCenter ? $row['center_name'] : null,
              ]);
              $metaLine2 = array_filter([
                  $showByDoctor ? $row['doctor_name'] : null,
                  $row['procedure'],
              ]);
            ?>
              <div class="card border shadow-sm mb-3 mobile-card-item" style="cursor: pointer;" onclick="window.location.href='<?= esc($caseUrl, 'attr') ?>'">
                <div class="card-body p-3">
                  <strong class="d-block fw-semibold text-body"><?= esc($row['patient_name']) ?></strong>
                  <span class="text-muted small d-block"><?= esc(implode(' · ', $metaLine1)) ?></span>
                  <span class="text-muted small d-block"><?= esc(implode(' · ', $metaLine2)) ?></span>
                  <div class="d-flex flex-wrap gap-2 mt-2">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($row['modality']) ?></span>
                    <?php if ($row['priority'] === 'urgent'): ?>
                      <span class="badge bg-danger-subtle text-danger border border-danger-subtle fs-2 fw-semibold">Urgente</span>
                    <?php else: ?>
                      <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle fs-2 fw-semibold">Normal</span>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?= $this->section('scripts') ?>
<script {csp-script-nonce}>
  document.addEventListener('DOMContentLoaded', function() {
    const form       = document.getElementById('billingFilterForm');
    const monthInput = document.getElementById('filterMonth');
    const fromInput  = document.getElementById('filterDateFrom');
    const toInput    = document.getElementById('filterDateTo');
    if (!form) return;

    function submitFilters() {
      form.submit();
    }

    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.datepicker !== 'undefined' && monthInput) {
      jQuery(monthInput).datepicker({
        format: 'mm/yyyy',
        startView: 'months',
        minViewMode: 'months',
        language: 'es',
        autoclose: true,
        clearBtn: true,
        orientation: 'bottom auto'
      }).on('changeDate clearDate', function() {
        this.dispatchEvent(new Event('change', { bubbles: true }));
      });
    }

    // Auto-envío al cambiar cualquier selector (centro, médico, modalidad, prioridad)
    form.querySelectorAll('select.form-select').forEach(function(selectEl) {
      selectEl.addEventListener('change', submitFilters);
    });

    if (monthInput && fromInput && toInput) {
      let syncing = false;

      monthInput.addEventListener('change', function() {
        if (syncing) return;
        const val = monthInput.value.trim();
        const m = val.match(/^(\d{2})\/(\d{4})$/);
        if (!m) {
          if (val === '') {
            fromInput.value = '';
            toInput.value   = '';
            submitFilters();
          }
          return;
        }
        const monthNum = parseInt(m[1], 10);
        const yearNum  = parseInt(m[2], 10);
        const lastDay  = new Date(yearNum, monthNum, 0).getDate();
        const fromStr  = `01/${m[1]}/${m[2]}`;
        const toStr    = `${String(lastDay).padStart(2, '0')}/${m[1]}/${m[2]}`;

        syncing = true;
        fromInput.value = fromStr;
        toInput.value   = toStr;
        syncing = false;
        submitFilters();
      });

      [fromInput, toInput].forEach(function(el) {
        el.addEventListener('change', function() {
          if (syncing) return;
          const dateRe = /^\d{2}\/\d{2}\/\d{4}$/;
          const fVal   = fromInput.value.trim();
          const tVal   = toInput.value.trim();
          if (dateRe.test(fVal) && dateRe.test(tVal)) {
            syncing = true;
            monthInput.value = '';
            syncing = false;
            submitFilters();
          }
        });
      });
    }
  });
</script>
<?= $this->endSection() ?>

<?= view('template/footer') ?>

<?php
/**
 * Tarjeta reutilizable de estudios previos (Priors) del mismo PatientID.
 *
 * Variables esperadas:
 * - string $studyUid
 * - array  $priorStudies
 */
$priors      = $priorStudies ?? [];
$priorsCount = count($priors);
?>

<div class="card mb-4">
  <div class="card-header bg-primary-subtle d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h5 class="mb-0 text-primary fw-semibold">
      <i class="ti ti-history me-1"></i> Estudios previos del paciente
    </h5>
    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2">
      <?= $priorsCount ?> <?= $priorsCount === 1 ? 'estudio' : 'estudios' ?>
    </span>
  </div>

  <div class="card-body">
    <!-- Vista Escritorio -->
    <div class="border rounded-1 table-responsive d-none d-md-block" style="min-height: auto;">
      <table class="table text-nowrap mb-0 align-middle table-hover">
        <thead>
          <tr>
            <th>Fecha</th>
            <th class="text-center">Modalidad</th>
            <th>Descripción</th>
            <th class="text-center">Informe</th>
            <th class="text-end pe-3">Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($priors === []): ?>
            <tr>
              <td colspan="5" class="text-center py-4 text-muted">
                <div class="py-3">
                  <i class="ti ti-history-off d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
                  <span>No se encontraron otros estudios previos para este ID de paciente.</span>
                </div>
              </td>
            </tr>
          <?php else: ?>
            <?php foreach ($priors as $prior):
              $priorUid      = (string) ($prior['uid'] ?? '');
              $priorDate     = format_date($prior['study_date'] ?? null);
              $priorModality = (string) ($prior['modality'] ?? 'DICOM');
              $priorDesc     = format_study_description($prior['description'] ?? null);
              $reportStatus  = (string) ($prior['report_status'] ?? 'pending');
              $canViewReport = ! empty($prior['can_view_report']);
              $compareUrl    = ohif_compare_url([$studyUid, $priorUid]);
              $singleOhifUrl = ohif_url($priorUid);
              $caseUrl       = base_url('studies/case/' . urlencode($priorUid));
              $pdfUrl        = base_url('reports/pdf/' . urlencode($priorUid));

              if ($reportStatus === 'reported') {
                  $statusBadgeClass = 'bg-success-subtle text-success border border-success-subtle';
                  $statusLabel      = 'Informado';
              } elseif ($reportStatus === 'in_review') {
                  $statusBadgeClass = 'bg-warning-subtle text-warning border border-warning-subtle';
                  $statusLabel      = 'En revisión';
              } else {
                  $statusBadgeClass = 'bg-secondary-subtle text-secondary border border-secondary-subtle';
                  $statusLabel      = 'Pendiente';
              }
            ?>
            <tr>
              <td class="text-muted small"><?= esc($priorDate) ?></td>
              <td class="text-center">
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($priorModality) ?></span>
              </td>
              <td class="fw-semibold text-body" style="max-width: 340px;">
                <a href="<?= $caseUrl ?>" class="text-body text-decoration-none d-block text-truncate" title="<?= esc($priorDesc, 'attr') ?>">
                  <?= esc($priorDesc) ?>
                </a>
              </td>
              <td class="text-center">
                <span class="badge <?= $statusBadgeClass ?> fs-2 fw-semibold"><?= esc($statusLabel) ?></span>
              </td>
              <td class="text-end pe-3">
                <div class="dropdown dropstart d-inline-block">
                  <button type="button" class="btn btn-link text-muted p-1 d-inline-block border-0 shadow-none text-decoration-none" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" title="Más acciones" aria-label="Más acciones">
                    <i class="ti ti-dots-vertical fs-6"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                    <?php if ($canViewReport): ?>
                      <li>
                        <a class="dropdown-item d-flex align-items-center gap-2" href="<?= $pdfUrl ?>" target="_blank">
                          <i class="ti ti-file-text fs-5"></i> Ver informe
                        </a>
                      </li>
                      <li><hr class="dropdown-divider"></li>
                    <?php endif; ?>
                    <li>
                      <a class="dropdown-item d-flex align-items-center gap-2" href="<?= $compareUrl ?>" target="_blank">
                        <i class="ti ti-layout-columns fs-5"></i> Comparar en OHIF
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item d-flex align-items-center gap-2" href="<?= $singleOhifUrl ?>" target="_blank">
                        <i class="ti ti-eye fs-5"></i> Abrir solo en OHIF
                      </a>
                    </li>
                    <li>
                      <a class="dropdown-item d-flex align-items-center gap-2" href="<?= $caseUrl ?>">
                        <i class="ti ti-folder fs-5"></i> Abrir ficha del caso
                      </a>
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
    <div class="d-block d-md-none" id="priorStudiesCards">
      <?php if ($priors === []): ?>
        <div class="text-center py-4 text-muted">
          <i class="ti ti-history-off d-block mb-2 text-muted opacity-75 fs-2-5rem"></i>
          <span>No se encontraron otros estudios previos para este ID de paciente.</span>
        </div>
      <?php else: ?>
        <?php foreach ($priors as $prior):
          $priorUid      = (string) ($prior['uid'] ?? '');
          $priorDate     = format_date($prior['study_date'] ?? null);
          $priorModality = (string) ($prior['modality'] ?? 'DICOM');
          $priorDesc     = format_study_description($prior['description'] ?? null);
          $reportStatus  = (string) ($prior['report_status'] ?? 'pending');
          $canViewReport = ! empty($prior['can_view_report']);
          $compareUrl    = ohif_compare_url([$studyUid, $priorUid]);
          $singleOhifUrl = ohif_url($priorUid);
          $caseUrl       = base_url('studies/case/' . urlencode($priorUid));
          $pdfUrl        = base_url('reports/pdf/' . urlencode($priorUid));

          if ($reportStatus === 'reported') {
              $statusBadgeClass = 'bg-success-subtle text-success border border-success-subtle';
              $statusLabel      = 'Informado';
          } elseif ($reportStatus === 'in_review') {
              $statusBadgeClass = 'bg-warning-subtle text-warning border border-warning-subtle';
              $statusLabel      = 'En revisión';
          } else {
              $statusBadgeClass = 'bg-secondary-subtle text-secondary border border-secondary-subtle';
              $statusLabel      = 'Pendiente';
          }
        ?>
        <div class="card border shadow-sm mb-3 mobile-card-item cursor-pointer" onclick="window.location.href='<?= $caseUrl ?>'">
          <div class="card-body p-3">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
              <div class="min-w-0">
                <strong class="d-block fw-semibold text-body text-break"><?= esc($priorDesc) ?></strong>
                <span class="text-muted small"><?= esc($priorDate) ?></span>
              </div>
              <div class="dropdown dropstart" onclick="event.stopPropagation();">
                <button type="button" class="btn btn-link text-muted p-1 d-inline-block border-0 shadow-none text-decoration-none" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="Más acciones">
                  <i class="ti ti-dots-vertical fs-6"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                  <?php if ($canViewReport): ?>
                    <li>
                      <a class="dropdown-item d-flex align-items-center gap-2" href="<?= $pdfUrl ?>" target="_blank">
                        <i class="ti ti-file-text fs-5"></i> Ver informe
                      </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                  <?php endif; ?>
                  <li>
                    <a class="dropdown-item d-flex align-items-center gap-2" href="<?= $compareUrl ?>" target="_blank">
                      <i class="ti ti-layout-columns fs-5"></i> Comparar en OHIF
                    </a>
                  </li>
                  <li>
                    <a class="dropdown-item d-flex align-items-center gap-2" href="<?= $singleOhifUrl ?>" target="_blank">
                      <i class="ti ti-eye fs-5"></i> Abrir solo en OHIF
                    </a>
                  </li>
                  <li>
                    <a class="dropdown-item d-flex align-items-center gap-2" href="<?= $caseUrl ?>">
                      <i class="ti ti-folder fs-5"></i> Abrir ficha del caso
                    </a>
                  </li>
                </ul>
              </div>
            </div>

            <div class="d-flex flex-wrap gap-1">
              <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-2 fw-semibold"><?= esc($priorModality) ?></span>
              <span class="badge <?= $statusBadgeClass ?> fs-2 fw-semibold"><?= esc($statusLabel) ?></span>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

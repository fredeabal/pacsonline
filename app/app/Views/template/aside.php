    <aside class="left-sidebar with-vertical">
      <div>
        <div class="brand-logo d-flex align-items-center justify-content-between">
          <a href="<?= base_url() ?>" class="text-nowrap logo-img text-decoration-none">
            <img src="<?= base_url('assets/images/logos/pacs_line_logo_light.svg') ?>?v=<?= filemtime(FCPATH . 'assets/images/logos/pacs_line_logo_light.svg') ?>" class="light-logo" alt="PACSLine" />
            <img src="<?= base_url('assets/images/logos/pacs_line_logo_dark.svg') ?>?v=<?= filemtime(FCPATH . 'assets/images/logos/pacs_line_logo_dark.svg') ?>" class="dark-logo" alt="PACSLine" />
          </a>
          <button type="button" class="sidebartoggler ms-auto btn border-0 bg-transparent text-body fs-5 d-block d-xl-none p-1 shadow-none" aria-label="Cerrar menú lateral">
            <i class="ti ti-x"></i>
          </button>
        </div>

        <?php
          $user         = auth()->user();
          $isSupervisor = $user?->can('users.manage') ?? false;
          $canReview    = $user?->can('reports.review') ?? false;
          $canUpload    = $user?->can('studies.upload') ?? false;
          $canBilling   = ($user?->can('billing.view_all') ?? false)
              || ($user?->can('billing.view_center') ?? false)
              || ($user?->can('billing.view_own') ?? false);
          $canSecondOpinion = ($user?->can('second_opinion.view') ?? false)
              || ($user?->can('second_opinion.manage') ?? false);
          $isMedicoOnly = $canReview && ! $isSupervisor;
        ?>

        <nav class="sidebar-nav scroll-sidebar" data-simplebar>
          <ul id="sidebarnav">
            <li class="nav-small-cap">
              <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
              <span class="hide-menu">Menú</span>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="<?= base_url() ?>" aria-expanded="false">
                <span><i class="ti ti-layout-dashboard"></i></span>
                <span class="hide-menu">Dashboard</span>
              </a>
            </li>

            <?php if (! $isMedicoOnly): ?>
              <li class="sidebar-item">
                <a class="sidebar-link" href="<?= base_url('studies') ?>" aria-expanded="false">
                  <span><i class="ti ti-report-medical"></i></span>
                  <span class="hide-menu">Estudios DICOM</span>
                </a>
              </li>
            <?php else: ?>
              <li class="sidebar-item">
                <a class="sidebar-link" href="<?= base_url('reports') ?>" aria-expanded="false">
                  <span><i class="ti ti-stethoscope"></i></span>
                  <span class="hide-menu">Informar Estudios</span>
                </a>
              </li>
            <?php endif; ?>

            <?php if ($canReview || $isSupervisor): ?>
              <?php
                $hasDraftReports = false;
                try {
                    $draftQuery = model(\App\Models\MedicalReportModel::class)
                        ->select('medical_reports.id')
                        ->join('studies', 'studies.study_instance_uid = medical_reports.study_instance_uid', 'left')
                        ->whereIn('medical_reports.status', ['in_review', 'draft']);
                    $scopedCenterIds = user_center_ids($user);
                    if ($scopedCenterIds !== null) {
                        $draftQuery->whereIn('studies.center_id', $scopedCenterIds);
                    }
                    if (! $isSupervisor && $user !== null) {
                        $draftQuery->groupStart()
                            ->where('medical_reports.doctor_user_id', (int) $user->id)
                            ->orWhere('medical_reports.created_by_user_id', (int) $user->id)
                            ->orWhere('medical_reports.updated_by_user_id', (int) $user->id)
                            ->orWhere('studies.assigned_doctor_id', (int) $user->id)
                            ->groupEnd();
                    }
                    $hasDraftReports = $draftQuery->first() !== null;
                } catch (\Throwable $e) {
                    $hasDraftReports = false;
                }
              ?>
              <li class="sidebar-item">
                <a class="sidebar-link d-flex align-items-center" href="<?= base_url('reports?status=in_review') ?>" aria-expanded="false">
                  <span><i class="ti ti-file-pencil"></i></span>
                  <span class="hide-menu">Borradores</span>
                  <?php if ($hasDraftReports): ?>
                    <span class="rounded-circle bg-warning ms-auto flex-shrink-0 hide-menu" style="width: 8px; height: 8px;" title="Hay borradores pendientes" aria-label="Hay borradores pendientes"></span>
                  <?php endif; ?>
                </a>
              </li>
            <?php endif; ?>

            <?php if ($canUpload): ?>
              <li class="sidebar-item">
                <a class="sidebar-link" href="<?= base_url('studies/upload') ?>" aria-expanded="false">
                  <span><i class="ti ti-cloud-upload"></i></span>
                  <span class="hide-menu">Subir Estudio</span>
                </a>
              </li>
            <?php endif; ?>

            <?php if ($isMedicoOnly): ?>
              <li class="sidebar-item">
                <a class="sidebar-link" href="<?= base_url('templates') ?>" aria-expanded="false">
                  <span><i class="ti ti-template"></i></span>
                  <span class="hide-menu">Mis Plantillas</span>
                </a>
              </li>
            <?php endif; ?>

            <?php if ($canSecondOpinion): ?>
              <?php
                $hasPendingOnline = false;
                try {
                    $hasPendingOnline = model(\App\Models\SecondOpinionRequestModel::class)
                        ->select('id')
                        ->whereNotIn('status', [
                            \App\Models\SecondOpinionRequestModel::STATUS_COMPLETED,
                            \App\Models\SecondOpinionRequestModel::STATUS_CANCELLED,
                            \App\Models\SecondOpinionRequestModel::STATUS_REFUNDED,
                        ])
                        ->first() !== null;
                } catch (\Throwable $e) {
                    $hasPendingOnline = false;
                }
              ?>
              <li class="sidebar-item">
                <a class="sidebar-link d-flex align-items-center" href="<?= base_url('second-opinion') ?>" aria-expanded="false">
                  <span><i class="ti ti-world-upload"></i></span>
                  <span class="hide-menu">Solicitudes Online</span>
                  <?php if ($hasPendingOnline): ?>
                    <span class="rounded-circle bg-warning ms-auto flex-shrink-0 hide-menu" style="width: 8px; height: 8px;" title="Hay solicitudes online pendientes" aria-label="Hay solicitudes online pendientes"></span>
                  <?php endif; ?>
                </a>
              </li>
            <?php endif; ?>

            <?php if ($canBilling): ?>
              <li class="sidebar-item">
                <a class="sidebar-link" href="<?= base_url('billing') ?>" aria-expanded="false">
                  <span><i class="ti ti-file-invoice"></i></span>
                  <span class="hide-menu">Liquidación</span>
                </a>
              </li>
            <?php endif; ?>

            <?php if ($isSupervisor): ?>
              <li class="nav-small-cap mt-4">
                <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
                <span class="hide-menu">Administración</span>
              </li>
              <li class="sidebar-item">
                <a class="sidebar-link" href="<?= base_url('users') ?>" aria-expanded="false">
                  <span><i class="ti ti-users"></i></span>
                  <span class="hide-menu">Usuarios</span>
                </a>
              </li>
              <li class="sidebar-item">
                <a class="sidebar-link" href="<?= base_url('centers') ?>" aria-expanded="false">
                  <span><i class="ti ti-building-hospital"></i></span>
                  <span class="hide-menu">Centros Médicos</span>
                </a>
              </li>
              <li class="sidebar-item">
                <a class="sidebar-link" href="<?= base_url('settings') ?>" aria-expanded="false">
                  <span><i class="ti ti-settings"></i></span>
                  <span class="hide-menu">Configuración</span>
                </a>
              </li>
            <?php endif; ?>
          </ul>
        </nav>
      </div>
    </aside>
    <div class="page-wrapper">

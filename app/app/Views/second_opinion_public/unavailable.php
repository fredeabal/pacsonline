<!DOCTYPE html>
<html lang="es" dir="ltr" data-bs-theme="light" data-color-theme="Blue_Theme">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= esc($title ?? 'Solicitud de Informe | PACSLine') ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/logos/favicon.svg') ?>" />
  <link rel="stylesheet" href="<?= base_url('assets/css/styles.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/styles.css') ?>" />
</head>
<body class="bg-body-tertiary d-flex align-items-center min-vh-100">
  <div class="container" style="max-width: 560px;">
    <div class="card border-0 shadow-sm text-center p-4">
      <div class="card-body">
        <i class="ti ti-stethoscope fs-9 text-primary d-block mb-3"></i>
        <h4 class="fw-bold mb-2">Solicitud de Informe Radiológico</h4>
        <p class="text-muted mb-0">
          <?= esc($message ?? 'El portal de solicitud de informes online no se encuentra habilitado temporalmente. Por favor, contacta con nuestro centro médico.') ?>
        </p>
      </div>
    </div>
  </div>
</body>
</html>

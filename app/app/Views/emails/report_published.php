<?php ob_start(); ?>
<h2 style="color: #5d87ff; margin: 0 0 14px 0; font-size: 20px;">Informe Médico Disponible</h2>
<p style="margin: 0 0 12px 0; color: #1e293b;">Hola <strong><?= esc($patientName) ?></strong>,</p>
<p style="margin: 0 0 12px 0; color: #1e293b;">Tu informe médico para el estudio <strong><?= esc($studyDescription) ?></strong> ha sido publicado el <?= esc($reportedAt) ?>.</p>
<p style="margin: 0 0 16px 0; color: #1e293b;">Ya puedes acceder al portal para visualizar tus imágenes médicas y descargar tu informe en PDF:</p>
<p style="margin: 24px 0 8px 0; text-align: center;">
  <a href="<?= esc($portalUrl, 'attr') ?>" style="display: inline-block; background-color: #5d87ff; color: #ffffff; text-decoration: none; padding: 12px 22px; border-radius: 6px; font-weight: bold;">
    Acceder a Mis Estudios
  </a>
</p>
<?php $content = ob_get_clean(); ?>
<?= view('emails/_layout', ['logoCid' => $logoCid ?? '', 'content' => $content]) ?>

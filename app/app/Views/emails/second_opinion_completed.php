<?php ob_start(); ?>
<h2 style="color: #5d87ff; margin: 0 0 14px 0; font-size: 20px;">Tu Informe Radiológico Está Disponible</h2>
<p style="margin: 0 0 12px 0; color: #1e293b;">Hola <strong><?= esc((string) $soRequest['requester_name']) ?></strong>,</p>
<p style="margin: 0 0 14px 0; color: #1e293b;">El médico radiólogo ha finalizado y firmado el informe correspondiente a la solicitud <strong><?= esc((string) $soRequest['tracking_code']) ?></strong> para el paciente <strong><?= esc((string) $soRequest['patient_name']) ?></strong>.</p>
<p style="margin: 0 0 16px 0; color: #1e293b;">Puedes visualizar las imágenes y descargar el informe en PDF mediante el siguiente enlace seguro (te pedirá el documento y la fecha de nacimiento del paciente):</p>
<p style="margin: 24px 0; text-align: center;">
  <a href="<?= esc($magicLinkUrl, 'attr') ?>" style="display: inline-block; background-color: #5d87ff; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 6px; font-weight: bold;">
    Acceder al Informe y Estudio
  </a>
</p>
<p style="font-size: 13px; color: #475569; margin: 0;">Este enlace es personal e intransferible y permanecerá activo durante 30 días.</p>
<?php $content = ob_get_clean(); ?>
<?= view('emails/_layout', ['logoCid' => $logoCid ?? '', 'content' => $content]) ?>

<?php ob_start(); ?>
<h2 style="color: #5d87ff; margin: 0 0 14px 0; font-size: 20px;">Acceso a tu Estudio Médico</h2>
<p style="margin: 0 0 12px 0; color: #1e293b;">Hola <strong><?= esc($patientName) ?></strong>,</p>
<p style="margin: 0 0 12px 0; color: #1e293b;">Tu estudio médico (<strong><?= esc($studyDescription) ?></strong>) ya está disponible para consulta y descarga de forma segura.</p>
<p style="margin: 0 0 16px 0; color: #1e293b;">Para acceder a las imágenes y a tu informe médico, pulsa el siguiente botón e introduce tu <strong>número de identificación</strong> y tu <strong>fecha de nacimiento</strong>:</p>
<p style="margin: 24px 0; text-align: center;">
  <a href="<?= esc($magicUrl, 'attr') ?>" style="display: inline-block; background-color: #5d87ff; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 6px; font-weight: bold;">
    Acceder a Mi Estudio
  </a>
</p>
<p style="font-size: 13px; color: #475569; margin: 0;">
  Por motivos de protección de datos, este enlace es personal e intransferible y caducará el <strong><?= esc($expiresAt) ?></strong>. Te recomendamos descargar tus resultados antes de esa fecha.
</p>
<?php $content = ob_get_clean(); ?>
<?= view('emails/_layout', [
    'logoCid'    => $logoCid ?? '',
    'content'    => $content,
    'footerNote' => 'Si no esperabas este mensaje, por favor ignóralo. Mensaje automático de PACSLine.',
]) ?>

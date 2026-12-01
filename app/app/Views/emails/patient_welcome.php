<?php ob_start(); ?>
<h2 style="color: #5d87ff; margin: 0 0 14px 0; font-size: 20px;">Bienvenido a PACSLine</h2>
<p style="margin: 0 0 12px 0; color: #1e293b;">Hola <strong><?= esc($patientName) ?></strong>,</p>
<p style="margin: 0 0 14px 0; color: #1e293b;">Se ha creado tu cuenta en el portal <strong>PACSLine</strong> para que puedas consultar tus estudios médicos, visualizar imágenes DICOM y descargar tus informes.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f1f5f9" class="email-box" style="background-color: #f1f5f9; border-radius: 8px; margin: 16px 0;">
  <tr>
    <td style="padding: 14px 18px; color: #1e293b; font-size: 14px;">
      <p style="margin: 0 0 6px 0;"><strong>Usuario / Email:</strong> <?= esc($email) ?></p>
      <p style="margin: 0;"><strong>Contraseña temporal:</strong> <code><?= esc($tempPassword) ?></code></p>
    </td>
  </tr>
</table>
<p style="font-size: 13px; color: #475569; margin: 0 0 16px 0;">Por seguridad, te recomendamos cambiar esta contraseña temporal desde tu perfil nada más iniciar sesión.</p>
<p style="margin: 24px 0 8px 0; text-align: center;">
  <a href="<?= esc($loginUrl, 'attr') ?>" style="display: inline-block; background-color: #5d87ff; color: #ffffff; text-decoration: none; padding: 12px 22px; border-radius: 6px; font-weight: bold;">
    Acceder al Portal
  </a>
</p>
<?php $content = ob_get_clean(); ?>
<?= view('emails/_layout', ['logoCid' => $logoCid ?? '', 'content' => $content]) ?>

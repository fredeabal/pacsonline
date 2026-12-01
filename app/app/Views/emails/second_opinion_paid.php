<?php ob_start(); ?>
<h2 style="color: #5d87ff; margin: 0 0 14px 0; font-size: 20px;">Pago Confirmado · Sube tu Estudio</h2>
<p style="margin: 0 0 12px 0; color: #1e293b;">Hola <strong><?= esc((string) $soRequest['requester_name']) ?></strong>,</p>
<p style="margin: 0 0 14px 0; color: #1e293b;">Hemos recibido correctamente tu pago para la solicitud de informe radiológico:</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f1f5f9" class="email-box" style="background-color: #f1f5f9; border-radius: 8px; margin: 16px 0;">
  <tr>
    <td style="padding: 14px 18px; color: #1e293b; font-size: 14px;">
      <p style="margin: 0 0 6px 0;"><strong>Código de solicitud:</strong> <?= esc((string) $soRequest['tracking_code']) ?></p>
      <p style="margin: 0 0 6px 0;"><strong>Paciente:</strong> <?= esc((string) $soRequest['patient_name']) ?></p>
      <p style="margin: 0;"><strong>Importe abonado:</strong> <?= esc($priceFormatted) ?></p>
    </td>
  </tr>
</table>
<p style="margin: 0 0 16px 0; color: #1e293b;">El siguiente paso es subir las imágenes DICOM desde tu CD, USB o archivo ZIP a través de tu enlace personal seguro (puedes abrirlo desde cualquier ordenador):</p>
<p style="margin: 24px 0; text-align: center;">
  <a href="<?= esc($uploadUrl, 'attr') ?>" style="display: inline-block; background-color: #5d87ff; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 6px; font-weight: bold;">
    Subir Estudio DICOM (CD / ZIP)
  </a>
</p>
<?php if (! empty($soRequest['stripe_receipt_url'])): ?>
  <p style="font-size: 13px; color: #475569; margin: 0; text-align: center;">
    Puedes consultar tu recibo oficial de Stripe aquí: <a href="<?= esc((string) $soRequest['stripe_receipt_url'], 'attr') ?>" style="color: #5d87ff;">Ver recibo Stripe</a>.
  </p>
<?php endif; ?>
<?php $content = ob_get_clean(); ?>
<?= view('emails/_layout', [
    'logoCid'    => $logoCid ?? '',
    'content'    => $content,
    'footerNote' => 'Conserva el código ' . (string) $soRequest['tracking_code'] . ' para cualquier consulta. Mensaje automático de PACSLine.',
]) ?>

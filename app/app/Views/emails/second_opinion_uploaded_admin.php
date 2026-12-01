<?php ob_start(); ?>
<h2 style="color: #5d87ff; margin: 0 0 14px 0; font-size: 20px;">Nuevo Estudio Online Recibido</h2>
<p style="margin: 0 0 12px 0; color: #1e293b;">El solicitante <strong><?= esc((string) $soRequest['requester_name']) ?></strong> (<?= esc((string) $soRequest['requester_email']) ?>) ha completado la subida de su estudio DICOM:</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f1f5f9" class="email-box" style="background-color: #f1f5f9; border-radius: 8px; margin: 16px 0;">
  <tr>
    <td style="padding: 14px 18px; color: #1e293b; font-size: 14px;">
      <p style="margin: 0 0 6px 0;"><strong>Código:</strong> <?= esc((string) $soRequest['tracking_code']) ?></p>
      <p style="margin: 0 0 6px 0;"><strong>Paciente:</strong> <?= esc((string) $soRequest['patient_name']) ?></p>
      <p style="margin: 0 0 6px 0;"><strong>Contratado:</strong> <?= esc((string) $soRequest['declared_modality']) ?><?= ! empty($soRequest['declared_contrast']) ? ' con contraste' : ' sin contraste' ?> (<?= esc($priceFormatted) ?>)</p>
      <p style="margin: 0;"><strong>Detectado en Orthanc:</strong> <?= esc((string) ($soRequest['detected_modality'] ?: 'N/D')) ?> (<?= (int) ($soRequest['uploaded_files_count'] ?? 0) ?> archivos, <?= (int) ($soRequest['detected_studies_count'] ?? 1) ?> estudio/s)</p>
    </td>
  </tr>
</table>
<?php if (! empty($soRequest['modality_mismatch']) || ((int) ($soRequest['detected_studies_count'] ?? 0) > 1)): ?>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#fff3cd" style="background-color: #fff3cd; border: 1px solid #ffeeba; border-radius: 8px; margin: 16px 0;">
    <tr>
      <td style="padding: 12px 16px; color: #856404; font-size: 13px;">
        <strong>Atención:</strong> Se detectó una posible discrepancia entre la modalidad/cantidad contratada y lo subido en el CD/ZIP. Revisa la solicitud antes de asignar médico.
      </td>
    </tr>
  </table>
<?php endif; ?>
<p style="margin: 24px 0 8px 0; text-align: center;">
  <a href="<?= esc($adminUrl, 'attr') ?>" style="display: inline-block; background-color: #5d87ff; color: #ffffff; text-decoration: none; padding: 12px 22px; border-radius: 6px; font-weight: bold;">
    Revisar Solicitud en PACSLine
  </a>
</p>
<?php $content = ob_get_clean(); ?>
<?= view('emails/_layout', ['logoCid' => $logoCid ?? '', 'content' => $content]) ?>

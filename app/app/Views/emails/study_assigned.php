<?php ob_start(); ?>
<h2 style="color: #5d87ff; margin: 0 0 14px 0; font-size: 20px;">Nuevo Estudio Asignado</h2>
<p style="margin: 0 0 12px 0; color: #1e293b;">Hola <strong>Dr./Dra. <?= esc($doctorName) ?></strong>,</p>
<p style="margin: 0 0 14px 0; color: #1e293b;">Se te ha asignado un nuevo caso para revisión e informe médico:</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#f1f5f9" class="email-box" style="background-color: #f1f5f9; border-radius: 8px; margin: 16px 0;">
  <tr>
    <td style="padding: 14px 18px; color: #1e293b; font-size: 14px;">
      <p style="margin: 0 0 6px 0;"><strong>Paciente:</strong> <?= esc($patientName) ?></p>
      <p style="margin: 0 0 6px 0;"><strong>Estudio:</strong> <?= esc($studyDescription) ?></p>
      <p style="margin: 0;"><strong>Prioridad:</strong>
        <?php if ($isUrgent): ?>
          <span style="color: #dc2626; font-weight: bold;">URGENTE</span>
        <?php else: ?>
          Normal
        <?php endif; ?>
      </p>
    </td>
  </tr>
</table>
<?php if (! empty($clinicalNotes)): ?>
  <p style="font-size: 13px; color: #334155; margin: 0 0 14px 0;"><strong>Motivo de consulta:</strong><br><?= nl2br(esc($clinicalNotes)) ?></p>
<?php endif; ?>
<p style="margin: 24px 0 8px 0; text-align: center;">
  <a href="<?= esc($reportUrl, 'attr') ?>" style="display: inline-block; background-color: #5d87ff; color: #ffffff; text-decoration: none; padding: 12px 22px; border-radius: 6px; font-weight: bold;">
    Abrir en Worklist / Informar
  </a>
</p>
<?php $content = ob_get_clean(); ?>
<?= view('emails/_layout', ['logoCid' => $logoCid ?? '', 'content' => $content]) ?>

<?php
$logoSrc = ! empty($logoCid)
    ? 'cid:' . esc((string) $logoCid, 'attr')
    : esc(base_url('assets/images/logos/pacs_line_logo_pdf.png'), 'attr');

$emailSettings = service('settings');
$senderName    = trim((string) ($emailSettings->get('Smtp.fromName') ?? '')) ?: 'PACSLine';
$contactEmail  = trim((string) ($emailSettings->get('Smtp.fromEmail') ?? ''));
?>
<!DOCTYPE html>
<html lang="es" xmlns="http://www.w3.org/1999/xhtml">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="color-scheme" content="light only">
  <meta name="supported-color-schemes" content="light only">
  <style>
    :root {
      color-scheme: light only;
      supported-color-schemes: light only;
    }
    html, body {
      margin: 0 !important;
      padding: 0 !important;
      width: 100% !important;
      height: 100% !important;
      min-height: 100vh !important;
      background-color: #ffffff !important;
      color: #1e293b !important;
      font-family: Arial, Helvetica, sans-serif !important;
    }
    @media (prefers-color-scheme: dark) {
      html, body, .email-bg {
        background-color: #ffffff !important;
        color: #1e293b !important;
      }
      .email-card {
        background-color: #ffffff !important;
        color: #1e293b !important;
      }
      .email-box {
        background-color: #f1f5f9 !important;
        color: #1e293b !important;
      }
      .email-muted {
        color: #64748b !important;
      }
    }
  </style>
</head>
<body bgcolor="#ffffff" class="email-bg" style="margin: 0; padding: 0; width: 100%; height: 100%; min-height: 100vh; background-color: #ffffff; color: #1e293b; font-family: Arial, Helvetica, sans-serif;">
  <table role="presentation" width="100%" height="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#ffffff" class="email-bg" style="width: 100%; height: 100%; min-height: 100vh; background-color: #ffffff;">
    <tr>
      <td align="center" valign="top" style="padding: 28px 16px; background-color: #ffffff;">
        <table role="presentation" width="560" cellpadding="0" cellspacing="0" border="0" style="width: 100%; max-width: 560px;">
          <tr>
            <td align="center" style="padding-bottom: 20px;">
              <img src="<?= $logoSrc ?>" alt="PACSLine" height="36" style="height: 36px; width: auto; display: block; border: 0;">
            </td>
          </tr>
          <tr>
            <td bgcolor="#ffffff" class="email-card" style="background-color: #ffffff; border-radius: 12px; padding: 28px; border: 1px solid #e2e8f0; color: #1e293b; font-size: 15px; line-height: 1.55;">
              <?= $content ?? '' ?>
              <p class="email-muted" style="font-size: 12px; color: #64748b; margin: 24px 0 0 0; text-align: center;">
                <?= esc($footerNote ?? 'Mensaje automático de PACSLine.') ?>
              </p>
            </td>
          </tr>
          <tr>
            <td style="padding: 18px 8px 0 8px; font-size: 11px; line-height: 1.5; color: #64748b; text-align: justify;" class="email-muted">
              <p style="margin: 0 0 8px 0;">
                <strong>Aviso de confidencialidad:</strong> Este correo electrónico y, en su caso, los enlaces o archivos adjuntos van dirigidos exclusivamente a su destinatario y pueden contener información confidencial y datos relativos a la salud legalmente protegidos. Si usted no es el destinatario indicado o ha recibido este mensaje por error, le rogamos que nos lo comunique inmediatamente<?= $contactEmail !== '' ? ' a <a href="mailto:' . esc($contactEmail, 'attr') . '" style="color: #64748b; text-decoration: underline;">' . esc($contactEmail) . '</a>' : '' ?> y proceda a su eliminación definitiva, quedando expresamente prohibida cualquier divulgación, copia, distribución o uso no autorizado de su contenido.
              </p>
              <p style="margin: 0;">
                <strong>Protección de Datos (RGPD / LOPDGDD):</strong> De conformidad con el Reglamento (UE) 2016/679 (RGPD) y la Ley Orgánica 3/2018 (LOPDGDD), le informamos de que sus datos personales y de salud son tratados por <strong><?= esc($senderName) ?></strong> con la única finalidad de gestionar el servicio radiológico, la emisión de informes médicos y las comunicaciones relacionadas con su solicitud. Puede ejercer sus derechos de acceso, rectificación, supresión, oposición, limitación del tratamiento y portabilidad<?= $contactEmail !== '' ? ' escribiendo a <a href="mailto:' . esc($contactEmail, 'attr') . '" style="color: #64748b; text-decoration: underline;">' . esc($contactEmail) . '</a>' : '' ?>, así como presentar una reclamación ante la Agencia Española de Protección de Datos (<a href="https://www.aepd.es" style="color: #64748b; text-decoration: underline;">www.aepd.es</a>).
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>

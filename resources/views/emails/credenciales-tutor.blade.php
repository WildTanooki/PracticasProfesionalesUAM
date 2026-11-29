<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Credenciales de acceso</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 0;">
    <tr>
        <td align="center">
            <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e2e8f0;">
                <tr>
                    <td style="background:#5b9eaa;padding:20px 28px;color:#ffffff;">
                        <p style="margin:0;font-size:12px;letter-spacing:1px;text-transform:uppercase;">Universidad Americana (UAM)</p>
                        <p style="margin:4px 0 0;font-size:18px;font-weight:bold;">Sistema de Prácticas Profesionales</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px;">
                        <p style="margin:0 0 16px;font-size:15px;">Hola, {{ $nombre }}:</p>

                        <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
                            Coordinación Académica te registró como <strong>tutor empresarial</strong>
                            en el Sistema de Prácticas Profesionales. Estos son tus datos de acceso:
                        </p>

                        <table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 20px;border:1px solid #e2e8f0;border-radius:8px;background:#f8fafc;">
                            <tr>
                                <td style="padding:14px 18px;font-size:13px;color:#64748b;width:40%;">Usuario (credencial)</td>
                                <td style="padding:14px 18px;font-size:15px;font-weight:bold;font-family:'Courier New',monospace;">{{ $credencial }}</td>
                            </tr>
                            <tr>
                                <td style="padding:14px 18px;font-size:13px;color:#64748b;border-top:1px solid #e2e8f0;">Contraseña temporal</td>
                                <td style="padding:14px 18px;font-size:15px;font-weight:bold;font-family:'Courier New',monospace;border-top:1px solid #e2e8f0;">{{ $contrasena }}</td>
                            </tr>
                        </table>

                        <p style="margin:0 0 20px;text-align:center;">
                            <a href="{{ $urlLogin }}" style="display:inline-block;background:#4f959d;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:12px 24px;border-radius:8px;">
                                Iniciar sesión
                            </a>
                        </p>

                        <p style="margin:0 0 12px;font-size:13px;line-height:1.6;">
                            Al ingresar por primera vez, el sistema te pedirá crear una contraseña nueva
                            antes de acceder a los módulos. La contraseña temporal deja de funcionar
                            en cuanto la cambies.
                        </p>

                        <p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;">
                            No compartas este correo. Si no esperabas este mensaje, comunícate con
                            Coordinación Académica.
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:16px 28px;border-top:1px solid #e2e8f0;font-size:11px;color:#94a3b8;text-align:center;">
                        Este es un mensaje automático, por favor no lo respondas.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>

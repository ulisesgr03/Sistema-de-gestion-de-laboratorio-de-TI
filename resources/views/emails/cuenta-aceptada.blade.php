<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cuenta Aceptada - Sistema de Gestión de Laboratorios de TI</title>
</head>
<body style="margin: 0; padding: 0; background-color: #F2F8F6; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #0C3B32;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #F2F8F6; padding: 32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 580px; background-color: #FFFFFF; border: 1px solid #DCEAE5; border-radius: 16px; overflow: hidden;">
                    <!-- Encabezado Institucional -->
                    <tr>
                        <td style="background-color: #0D4A3E; padding: 26px 32px; border-bottom: 3px solid #10B981;">
                            <p style="margin: 0; font-size: 11px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: #A7F3D0;">
                                Notificación Oficial de Acceso
                            </p>
                            <h1 style="margin: 6px 0 0 0; font-size: 20px; font-weight: 800; color: #FFFFFF; line-height: 1.3;">
                                Sistema de Gestión de Laboratorios de TI
                            </h1>
                        </td>
                    </tr>

                    <!-- Cuerpo Principal -->
                    <tr>
                        <td style="padding: 32px;">
                            <p style="margin: 0 0 16px 0; font-size: 16px; font-weight: 700; color: #0C3B32;">
                                Estimado(a) {{ $user->name }},
                            </p>

                            <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #334E48;">
                                Le informamos que su solicitud de registro en el <strong>Sistema de Gestión de Laboratorios de TI</strong> ha sido revisada por la Administración y su cuenta fue <strong>aceptada</strong> satisfactoriamente.
                            </p>

                            <!-- Resumen de Datos de la Cuenta -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #F8FBFA; border: 1px solid #DCEAE5; border-radius: 12px; margin-bottom: 26px;">
                                <tr>
                                    <td style="padding: 18px 20px;">
                                        <p style="margin: 0 0 12px 0; font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px; color: #047857;">
                                            Datos de su Cuenta Institucional
                                        </p>

                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size: 13px; color: #0C3B32;">
                                            <tr>
                                                <td style="padding: 6px 0; color: #526E68; font-weight: 600; width: 42%;">Estado de la cuenta:</td>
                                                <td style="padding: 6px 0; font-weight: 800; color: #047857;">Aceptada y Activa</td>
                                            </tr>
                                            <tr>
                                                <td style="padding: 6px 0; color: #526E68; font-weight: 600; border-top: 1px solid #E5F2ED;">Correo registrado:</td>
                                                <td style="padding: 6px 0; font-weight: 700; color: #0C3B32; border-top: 1px solid #E5F2ED;">{{ $user->email }}</td>
                                            </tr>
                                            @if(!empty($user->matricula))
                                            <tr>
                                                <td style="padding: 6px 0; color: #526E68; font-weight: 600; border-top: 1px solid #E5F2ED;">Matrícula / Clave:</td>
                                                <td style="padding: 6px 0; font-family: Consolas, Monaco, monospace; font-weight: 700; color: #0C3B32; border-top: 1px solid #E5F2ED;">{{ $user->matricula }}</td>
                                            </tr>
                                            @endif
                                            <tr>
                                                <td style="padding: 6px 0; color: #526E68; font-weight: 600; border-top: 1px solid #E5F2ED;">Rol asignado:</td>
                                                <td style="padding: 6px 0; font-weight: 800; color: #0D4A3E; border-top: 1px solid #E5F2ED;">{{ $rolAsignado }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0 0 22px 0; font-size: 14px; line-height: 1.6; color: #334E48;">
                                Ya puede ingresar a su panel correspondiente utilizando su correo registrado o matrícula y la contraseña definida durante su registro:
                            </p>

                            <!-- Botón Directo al Login -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin: 0 auto 24px auto;">
                                <tr>
                                    <td align="center" style="border-radius: 10px; background-color: #0D4A3E;">
                                        <a href="{{ $loginUrl ?? url('/login') }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           style="display: inline-block; padding: 13px 28px; font-size: 14px; font-weight: 700; color: #FFFFFF; text-decoration: none; border-radius: 10px;">
                                            Iniciar Sesión en el Sistema
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 0; font-size: 12px; line-height: 1.5; color: #526E68;">
                                Si el botón anterior no funciona en su cliente de correo, copie y pegue el siguiente enlace en su navegador:<br>
                                <a href="{{ $loginUrl ?? url('/login') }}" style="color: #047857; text-decoration: underline; word-break: break-all;">{{ $loginUrl ?? url('/login') }}</a>
                            </p>
                        </td>
                    </tr>

                    <!-- Pie Institucional -->
                    <tr>
                        <td style="background-color: #F8FBFA; border-top: 1px solid #DCEAE5; padding: 18px 32px; text-align: center;">
                            <p style="margin: 0; font-size: 11px; color: #526E68; line-height: 1.5;">
                                Mensaje automático generado por el Sistema de Gestión de Laboratorios de TI.<br>
                                Por favor, no responda directamente a este correo.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

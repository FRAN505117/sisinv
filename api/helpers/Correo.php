<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Config;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

class Correo
{
    public static function enviar(string $destinatario, string $nombreDestinatario, string $asunto, string $html, string $textoPlano): void
    {
        $usuarioSmtp = (string) Config::get('MAIL_USER', '');
        $claveSmtp = (string) Config::get('MAIL_PASS', '');

        if ($usuarioSmtp === '' || $claveSmtp === '') {
            throw new Exception('Credenciales SMTP de Brevo no configuradas en api/.env');
        }

        $mail = new PHPMailer(true);
        $mail->CharSet = 'UTF-8';
        $mail->isSMTP();
        $mail->Host = (string) Config::get('MAIL_HOST', 'smtp-relay.brevo.com');
        $mail->SMTPAuth = true;
        $mail->Username = $usuarioSmtp;
        $mail->Password = $claveSmtp;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int) Config::get('MAIL_PORT', 587);

        $remitente = (string) Config::get('MAIL_FROM', 'admin@sisinv.local');
        $nombreRemitente = (string) Config::get('MAIL_FROM_NAME', 'SisInv Inventario');

        $mail->setFrom($remitente, $nombreRemitente);
        $mail->addAddress($destinatario, $nombreDestinatario);

        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body = $html;
        $mail->AltBody = $textoPlano;

        $mail->send();
    }

    public static function enviarRecuperacion(string $correo, string $nombre, string $enlace): void
    {
        $nombreSeguro = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8');
        $enlaceSeguro = htmlspecialchars($enlace, ENT_QUOTES, 'UTF-8');

        $html = <<<HTML
        <div style="font-family: sans-serif; color: #1f2630; max-width: 520px;">
          <h2 style="color: #b4532a; margin-bottom: 8px;">SisInv — Recuperación de contraseña</h2>
          <p>Hola <strong>{$nombreSeguro}</strong>,</p>
          <p>Recibimos una solicitud para restablecer tu contraseña. Este enlace es válido por <strong>30 minutos</strong> y solo puede usarse una vez:</p>
          <p style="margin: 20px 0;">
            <a href="{$enlaceSeguro}" style="background-color: #b4532a; color: #ffffff; padding: 10px 18px; text-decoration: none; border-radius: 4px; display: inline-block;">
              Restablecer contraseña
            </a>
          </p>
          <p style="font-size: 13px; color: #555;">Si el botón no funciona, copia y pega esta dirección en tu navegador:<br>{$enlaceSeguro}</p>
          <p style="font-size: 12px; color: #777;">Si no solicitaste este cambio, ignora este mensaje.</p>
        </div>
        HTML;

        $texto = "Hola {$nombre},\n\n"
            . "Usa el siguiente enlace para restablecer tu contraseña en SisInv (expira en 30 minutos y es de un solo uso):\n"
            . "{$enlace}\n\n"
            . "Si no solicitaste este cambio, ignora este correo.";

        self::enviar($correo, $nombre, 'SisInv — Restablecer contraseña', $html, $texto);
    }
}
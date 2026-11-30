<?php

namespace App\Core;

use PHPMailer\PHPMailer\PHPMailer;

/** Odosielanie e-mailov cez SMTP. S ovládačom 'log' sa správy len zapisujú do súboru (vývoj). */
final class Mailer
{
    public static function send(string $to, string $subject, string $text): bool
    {
        $config = config('mail');
        if ($config['driver'] === 'log') {
            $entry = sprintf("[%s] To: %s\nSubject: %s\n%s\n\n", now(), $to, $subject, $text);
            file_put_contents(App::$root . '/storage/logs/mail.log', $entry, FILE_APPEND | LOCK_EX);
            return true;
        }

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $config['host'];
            $mail->Port = (int) $config['port'];
            $mail->SMTPAuth = $config['user'] !== '';
            $mail->Username = $config['user'];
            $mail->Password = $config['password'];
            $mail->SMTPSecure = $config['encryption'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS
                : ($config['encryption'] === 'tls' ? PHPMailer::ENCRYPTION_STARTTLS : '');
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->Timeout = 15;
            $mail->setFrom($config['from_email'], $config['from_name']);
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = $text;
            $mail->send();
            return true;
        } catch (\Throwable $error) {
            error_log('Mail to ' . $to . ' failed: ' . $error->getMessage());
            return false;
        }
    }
}

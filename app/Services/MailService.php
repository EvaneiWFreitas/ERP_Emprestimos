<?php

declare(strict_types=1);

namespace App\Services;

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

final class MailService
{
    public static function send(string $to, string $subject, string $html, string $altText = ''): bool
    {
        $mail = new PHPMailer(true);
        try {
            $host = trim((string) config('mail_host', ''));
            if ($host !== '') {
                $mail->isSMTP();
                $mail->Host = $host;
                $mail->SMTPAuth = (string) config('mail_user', '') !== '';
                $mail->Username = (string) config('mail_user', '');
                $mail->Password = (string) config('mail_pass', '');
                $mail->SMTPSecure = (int) config('mail_port', '587') === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = (int) config('mail_port', '587');
            }
            $from = trim((string) config('mail_from', ''));
            if ($from !== '') {
                $mail->setFrom($from, (string) config('mail_from_name', 'ERP Empréstimos'));
            } else {
                $mail->setFrom('nao-responder@erp.local', (string) config('mail_from_name', 'ERP Empréstimos'));
            }
            $mail->addAddress($to);
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $altText !== '' ? $altText : strip_tags($html);
            $mail->send();
            return true;
        } catch (Exception | \Throwable $e) {
            error_log('Falha no envio de e-mail: ' . $e->getMessage());
            return false;
        }
    }
}

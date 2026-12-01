<?php

/**
 * core/mailer.php - send one email through SMTP with PHPMailer.
 *
 * Settings live in core/mail_config.php (copy of mail_config.example.php).
 */

require_once __DIR__ . '/../lib/PHPMailer/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

$mailConfig = __DIR__ . '/mail_config.php';

if (!is_file($mailConfig)) {
    $mailConfig = __DIR__ . '/mail_config.example.php';
}

/* A missing config must not crash checkout. shop_send_mail() then
   returns false and the order is still saved. */
if (is_file($mailConfig)) {
    require_once $mailConfig;
}

/**
 * Full URL for a path inside this app, for links inside an email.
 */
function shop_public_url($path)
{
    $path = ltrim((string) $path, '/');

    /* Set MAIL_PUBLIC_URL in mail_config.php to the live shop, so a receipt
       sent from this Mac still links to the server instead of localhost. */
    if (defined('MAIL_PUBLIC_URL') && trim((string) MAIL_PUBLIC_URL) !== '') {
        return rtrim((string) MAIL_PUBLIC_URL, '/') . '/' . $path;
    }

    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
    $scheme = $https ? 'https' : 'http';
    $base   = defined('BASE_URL') ? BASE_URL : '/';

    return $scheme . '://' . $host . $base . $path;
}

/**
 * Send one email. Returns true when the mail server accepts it.
 * Failures are written to the PHP error log and never thrown.
 */
function shop_send_mail($toEmail, $toName, $subject, $html, $text)
{
    $toEmail = trim((string) $toEmail);
    $toName  = trim((string) $toName);

    if (defined('MAIL_DEV_LOG') && MAIL_DEV_LOG !== '') {
        $dir = dirname(MAIL_DEV_LOG);

        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents(
            MAIL_DEV_LOG,
            'To: ' . $toName . ' <' . $toEmail . ">\n"
            . 'Subject: ' . $subject . "\n\n"
            . $text . "\n\n"
            . str_repeat('-', 60) . "\n",
            FILE_APPEND
        );

        return true;
    }

    if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        error_log('Shoppn mail not sent: the recipient address is missing or invalid.');
        return false;
    }

    $password = defined('SMTP_PASS') ? str_replace(' ', '', (string) SMTP_PASS) : '';
    $user     = defined('SMTP_USER') ? trim((string) SMTP_USER) : '';
    $from     = defined('MAIL_FROM') ? trim((string) MAIL_FROM) : '';

    if (!defined('MAIL_ENABLED') || !MAIL_ENABLED || $password === '' || $user === '' || $from === '') {
        error_log('Shoppn mail not sent: set SMTP_USER, SMTP_PASS, and MAIL_FROM in core/mail_config.php.');
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->Port       = (int) SMTP_PORT;
        $mail->SMTPAuth   = true;
        $mail->Username   = $user;
        $mail->Password   = $password;
        $mail->SMTPSecure = (int) SMTP_PORT === 465
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Timeout    = 15;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($from, defined('MAIL_FROM_NAME') ? MAIL_FROM_NAME : 'Shoppn');

        $replyTo = defined('MAIL_REPLY_TO') ? trim((string) MAIL_REPLY_TO) : '';

        if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $mail->addReplyTo($replyTo, 'Shoppn');
        }

        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $text;

        return $mail->send();
    } catch (MailException $e) {
        error_log('Shoppn mail error: ' . $mail->ErrorInfo);
        return false;
    }
}

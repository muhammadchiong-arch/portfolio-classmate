<?php
declare(strict_types=1);

/**
 * Sends a plain text email. Returns false when it could not be sent; the reason goes to the log.
 * With MAIL_MODE 'file', the email is saved in storage/mail instead, for testing.
 */
function send_mail(string $to, string $subject, string $body): bool
{
    if (config('MAIL_MODE') === 'file') {
        $file = APP_ROOT . '/storage/mail/' . gmdate('Y-m-d-His') . '-' . bin2hex(random_bytes(4)) . '.txt';
        $saved = @file_put_contents($file, "To: $to\nSubject: $subject\n\n$body\n");
        if ($saved === false) {
            write_log('Email could not be saved in storage/mail.');
        }
        return $saved !== false;
    }

    foreach (['Exception', 'PHPMailer', 'SMTP'] as $class) {
        require_once APP_ROOT . "/app/vendor/phpmailer/$class.php";
    }
    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = (string) config('SMTP_HOST');
        $mail->Port = (int) config('SMTP_PORT');
        $mail->SMTPSecure = (string) config('SMTP_SECURE');
        $mail->SMTPAuth = config('SMTP_USER') !== '';
        $mail->Username = (string) config('SMTP_USER');
        $mail->Password = (string) config('SMTP_PASS');
        $mail->Timeout = 15;
        $mail->CharSet = 'UTF-8';
        $mail->XMailer = ' ';
        $mail->setFrom((string) config('MAIL_FROM'), (string) config('APP_NAME'));
        $mail->addAddress($to);
        $mail->Subject = $subject;
        $mail->Body = $body;
        return $mail->send();
    } catch (Throwable $error) {
        write_log('Email could not be sent: ' . $error->getMessage());
        return false;
    }
}

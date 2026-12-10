<?php

declare(strict_types=1);

namespace App\Service;

use PHPMailer\PHPMailer\PHPMailer;

final class MailService
{
    private const DEFAULT_HOST = 'mailpit';

    private const DEFAULT_PORT = 1025;

    private const DEFAULT_FROM_ADDRESS = 'no-reply@streamrip.local';

    private const DEFAULT_FROM_NAME = 'StreamRip';

    private const TIMEOUT_SECONDS = 10;

    private string $host;

    private int $port;

    private string $username;

    private string $password;

    private string $encryption;

    private string $fromAddress;

    private string $fromName;

    public function __construct()
    {
        $this->host = $this->env('MAIL_HOST', self::DEFAULT_HOST);
        $this->port = (int) $this->env('MAIL_PORT', (string) self::DEFAULT_PORT);
        $this->username = $this->env('MAIL_USERNAME', '');
        $this->password = $this->env('MAIL_PASSWORD', '');
        $this->encryption = strtolower($this->env('MAIL_ENCRYPTION', 'none'));
        $this->fromAddress = $this->env('MAIL_FROM_ADDRESS', self::DEFAULT_FROM_ADDRESS);
        $this->fromName = $this->env('MAIL_FROM_NAME', self::DEFAULT_FROM_NAME);
    }

    public function send(string $toAddress, string $toName, string $subject, string $htmlBody, string $textBody): void
    {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $this->host;
        $mail->Port = $this->port > 0 ? $this->port : self::DEFAULT_PORT;
        $mail->Timeout = self::TIMEOUT_SECONDS;
        $mail->SMTPAuth = $this->username !== '';

        if ($mail->SMTPAuth) {
            $mail->Username = $this->username;
            $mail->Password = $this->password;
        }

        if ($this->encryption === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($this->encryption === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }

        $mail->CharSet = 'UTF-8';
        $mail->setFrom($this->fromAddress, $this->fromName);
        $mail->addAddress($toAddress, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = $textBody;
        $mail->send();
    }

    private function env(string $name, string $default): string
    {
        $value = getenv($name);

        if ($value === false || trim($value) === '') {
            return $default;
        }

        return trim($value);
    }
}

<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\User;
use App\Repository\EmailVerificationRepository;
use App\Repository\LogRepository;

final class EmailVerificationService
{
    private EmailVerificationRepository $verificationRepository;

    private MailService $mailService;

    private LogRepository $logRepository;

    public function __construct(EmailVerificationRepository $verificationRepository, MailService $mailService, LogRepository $logRepository)
    {
        $this->verificationRepository = $verificationRepository;
        $this->mailService = $mailService;
        $this->logRepository = $logRepository;
    }

    public function send(User $user): bool
    {
        try {
            $token = $this->verificationRepository->issueToken($user->getId());
            $link = $this->baseUrl() . '/verify-email?token=' . rawurlencode($token);

            $this->mailService->send(
                $user->getEmail(),
                $user->getUsername(),
                t('mail.verification.subject'),
                $this->htmlBody($user, $link),
                $this->textBody($user, $link),
            );
        } catch (\Throwable $exception) {
            $this->logRepository->add('error', 'Verification email could not be sent', [
                'user_id' => $user->getId(),
                'class' => get_class($exception),
            ]);

            return false;
        }

        return true;
    }

    private function baseUrl(): string
    {
        $url = getenv('APP_URL');

        if ($url === false || trim($url) === '') {
            $url = getenv('BOT_PUBLIC_URL');
        }

        if ($url === false || trim($url) === '') {
            $url = 'http://localhost:8080';
        }

        return rtrim(trim($url), '/');
    }

    private function htmlBody(User $user, string $link): string
    {
        $lang = htmlspecialchars(current_lang(), ENT_QUOTES, 'UTF-8');
        $linkHtml = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
        $greeting = htmlspecialchars(t('mail.verification.greeting', ['username' => $user->getUsername()]), ENT_QUOTES, 'UTF-8');
        $intro = htmlspecialchars(t('mail.verification.intro'), ENT_QUOTES, 'UTF-8');
        $button = htmlspecialchars(t('mail.verification.button'), ENT_QUOTES, 'UTF-8');
        $expiry = htmlspecialchars(t('mail.verification.expiry', ['hours' => EmailVerificationRepository::TOKEN_TTL_HOURS]), ENT_QUOTES, 'UTF-8');
        $ignore = htmlspecialchars(t('mail.verification.ignore'), ENT_QUOTES, 'UTF-8');
        $signature = htmlspecialchars(t('mail.verification.signature'), ENT_QUOTES, 'UTF-8');

        return '<!doctype html><html lang="' . $lang . '"><body>'
            . '<p>' . $greeting . '</p>'
            . '<p>' . $intro . '</p>'
            . '<p><a href="' . $linkHtml . '">' . $button . '</a></p>'
            . '<p>' . $expiry . '</p>'
            . '<p>' . $ignore . '</p>'
            . '<p>' . $signature . '</p>'
            . '</body></html>';
    }

    private function textBody(User $user, string $link): string
    {
        return t('mail.verification.greeting', ['username' => $user->getUsername()]) . "\n\n"
            . t('mail.verification.intro') . "\n"
            . $link . "\n\n"
            . t('mail.verification.expiry', ['hours' => EmailVerificationRepository::TOKEN_TTL_HOURS]) . "\n"
            . t('mail.verification.ignore') . "\n\n"
            . t('mail.verification.signature');
    }
}

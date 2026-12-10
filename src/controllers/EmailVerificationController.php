<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Repository\EmailVerificationRepository;
use App\Repository\LogRepository;
use App\Repository\UserRepository;
use App\Service\EmailVerificationService;
use App\Service\MailService;
use App\Session;

final class EmailVerificationController extends AppController
{
    private UserRepository $userRepository;

    private EmailVerificationRepository $verificationRepository;

    private EmailVerificationService $verificationService;

    public function __construct()
    {
        $pdo = (new Database())->connect();
        $this->userRepository = new UserRepository($pdo);
        $this->verificationRepository = new EmailVerificationRepository($pdo);
        $this->verificationService = new EmailVerificationService(
            $this->verificationRepository,
            new MailService(),
            new LogRepository($pdo),
        );
    }

    public function verify(): void
    {
        $this->noCache();

        $token = $_GET['token'] ?? '';
        $verified = false;

        if (is_string($token) && $token !== '') {
            $verified = $this->verificationRepository->consume(hash('sha256', $token)) !== null;
        }

        $this->render('verify-email', [
            'pageTitle' => t('page.verify.title'),
            'verified' => $verified,
        ]);
    }

    public function resendForm(): void
    {
        $this->noCache();

        $email = $_GET['email'] ?? '';

        $this->render('verify-resend', [
            'pageTitle' => t('page.verify.resend_title'),
            'email' => is_string($email) ? $email : '',
        ]);
    }

    public function resend(): void
    {
        $this->verifyCsrfOrAbort();

        $email = $_POST['email'] ?? '';

        if (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $user = $this->userRepository->findByEmail($email);

            if ($user !== null && !$user->isEmailVerified() && $this->verificationRepository->canResend($user->getId())) {
                $this->verificationService->send($user);
            }
        }

        Session::flashKey('success', 'verify.flash.resent');
        $this->redirect('/verify-email/resend');
    }
}

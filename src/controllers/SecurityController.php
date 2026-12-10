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

final class SecurityController extends AppController
{
    private const DUMMY_HASH = '$2y$10$abcdefghijklmnopqrstuvABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    private const USERNAME_MIN = 3;

    private const USERNAME_MAX = 50;

    private const USERNAME_CHARACTERS = 'A-Za-z0-9_';

    private const EMAIL_MAX = 255;

    private const PASSWORD_MIN = 8;

    private UserRepository $userRepository;

    private EmailVerificationService $verificationService;

    public function __construct()
    {
        $pdo = (new Database())->connect();
        $this->userRepository = new UserRepository($pdo);
        $this->verificationService = new EmailVerificationService(
            new EmailVerificationRepository($pdo),
            new MailService(),
            new LogRepository($pdo),
        );
    }

    public function login(): void
    {
        if ($this->currentUser() !== null) {
            $this->redirect('/profile');
        }

        $this->noCache();
        $this->render('login', [
            'pageTitle' => t('page.login.title'),
        ]);
    }

    public function register(): void
    {
        if ($this->currentUser() !== null) {
            $this->redirect('/profile');
        }

        $this->noCache();
        $this->render('register', [
            'pageTitle' => t('page.register.title'),
            'usernameMin' => self::USERNAME_MIN,
            'usernameMax' => self::USERNAME_MAX,
            'usernamePattern' => $this->usernamePattern(),
            'emailMax' => self::EMAIL_MAX,
            'passwordMin' => self::PASSWORD_MIN,
        ]);
    }

    public function registerSubmit(): void
    {
        $this->verifyCsrfOrAbort();

        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $passwordRepeat = $_POST['password_repeat'] ?? '';

        $errors = [];

        if (!preg_match('/^' . $this->usernamePattern() . '$/', $username)) {
            $errors['username'] = t('auth.error.username', [
                'min' => self::USERNAME_MIN,
                'max' => self::USERNAME_MAX,
            ]);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > self::EMAIL_MAX) {
            $errors['email'] = t('auth.error.email');
        }

        if (strlen($password) < self::PASSWORD_MIN) {
            $errors['password'] = t('auth.error.password_min', ['min' => self::PASSWORD_MIN]);
        }

        if ($password !== $passwordRepeat) {
            $errors['password_repeat'] = t('auth.error.password_repeat');
        }

        if (empty($errors)) {
            if ($this->userRepository->existsByUsername($username) || $this->userRepository->existsByEmail($email)) {
                $errors['__global'] = t('auth.error.registered');
            } else {
                try {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $user = $this->userRepository->create($username, $email, $passwordHash);
                    $sent = $this->verificationService->send($user);
                    Session::flashKey($sent ? 'success' : 'error', $sent ? 'verify.flash.sent' : 'verify.flash.send_failed');
                    $this->redirect('/verify-email/resend?email=' . rawurlencode($email));
                } catch (\PDOException $e) {
                    if ($e->getCode() === '23505') {
                        $errors['__global'] = t('auth.error.registered');
                    } else {
                        throw $e;
                    }
                }
            }
        }

        if (!empty($errors)) {
            http_response_code(422);
            $this->render('register', [
                'pageTitle' => t('page.register.title'),
                'errors' => $errors,
                'old' => ['username' => $username, 'email' => $email],
                'usernameMin' => self::USERNAME_MIN,
                'usernameMax' => self::USERNAME_MAX,
                'usernamePattern' => $this->usernamePattern(),
                'emailMax' => self::EMAIL_MAX,
                'passwordMin' => self::PASSWORD_MIN,
            ]);
        }
    }

    public function loginSubmit(): void
    {
        $this->verifyCsrfOrAbort();

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        $found = $this->userRepository->findByEmailWithHash($email);

        if ($found === null) {
            password_verify($password, self::DUMMY_HASH);
            $this->loginError(t('auth.error.invalid_credentials'), $email);
        }

        $user = $found['user'];
        $passwordHash = $found['password_hash'];

        if (!password_verify($password, $passwordHash)) {
            $this->loginError(t('auth.error.invalid_credentials'), $email);
        }

        if (password_needs_rehash($passwordHash, PASSWORD_DEFAULT)) {
            $this->userRepository->updatePasswordHash($user->getId(), password_hash($password, PASSWORD_DEFAULT));
        }

        if (!$user->isEmailVerified()) {
            http_response_code(403);
            $this->noCache();
            $this->render('login', [
                'pageTitle' => t('page.login.title'),
                'error' => t('verify.error.login_unverified'),
                'old' => ['email' => $email],
                'resendEmail' => $email,
            ]);
            exit;
        }

        Session::login($user->getId());
        $this->redirect('/profile');
    }

    public function logout(): void
    {
        $this->verifyCsrfOrAbort();
        Session::logout();
        $this->redirect('/login');
    }

    private function usernamePattern(): string
    {
        return '[' . self::USERNAME_CHARACTERS . ']{' . self::USERNAME_MIN . ',' . self::USERNAME_MAX . '}';
    }

    private function loginError(string $message, string $email): void
    {
        http_response_code(422);
        $this->noCache();
        $this->render('login', [
            'pageTitle' => t('page.login.title'),
            'error' => $message,
            'old' => ['email' => $email],
        ]);
        exit;
    }
}

<?php

declare(strict_types=1);

namespace App\Controller;

use App\Container;
use App\Repository\EmailVerificationRepository;
use App\Repository\LoginAttemptRepository;
use App\Repository\LogRepository;
use App\Repository\UserRepository;
use App\Service\AuthValidationService;
use App\Service\EmailVerificationService;
use App\Service\LoginThrottleService;
use App\Service\MailService;
use App\Session;

final class SecurityController extends AppController
{
    private const DUMMY_HASH = '$2y$10$abcdefghijklmnopqrstuvABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';

    private UserRepository $userRepository;

    private EmailVerificationService $verificationService;

    private AuthValidationService $validationService;

    private LogRepository $logRepository;

    private LoginThrottleService $throttleService;

    public function __construct()
    {
        $pdo = Container::pdo();
        $this->userRepository = Container::userRepository();
        $this->logRepository = new LogRepository($pdo);
        $this->verificationService = new EmailVerificationService(
            new EmailVerificationRepository($pdo),
            new MailService(),
            $this->logRepository,
        );
        $this->validationService = new AuthValidationService();
        $this->throttleService = new LoginThrottleService(new LoginAttemptRepository($pdo));
    }

    public function login(): void
    {
        $this->requireHttps();

        if ($this->currentUser() !== null) {
            $this->redirect('/profile');
        }

        $this->noCache();
        $this->render('login', [
            'pageTitle' => t('page.login.title'),
            'emailMax' => AuthValidationService::EMAIL_MAX,
            'passwordMax' => AuthValidationService::PASSWORD_MAX,
        ]);
    }

    public function register(): void
    {
        $this->requireHttps();

        if ($this->currentUser() !== null) {
            $this->redirect('/profile');
        }

        $this->noCache();
        $this->render('register', [
            'pageTitle' => t('page.register.title'),
            'usernameMin' => AuthValidationService::USERNAME_MIN,
            'usernameMax' => AuthValidationService::USERNAME_MAX,
            'usernamePattern' => $this->validationService->usernamePattern(),
            'emailMax' => AuthValidationService::EMAIL_MAX,
            'passwordMin' => AuthValidationService::PASSWORD_MIN,
            'passwordMax' => AuthValidationService::PASSWORD_MAX,
        ]);
    }

    public function registerSubmit(): void
    {
        $this->requireHttps();
        $this->verifyCsrfOrAbort();

        $username = $_POST['username'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $passwordRepeat = $_POST['password_repeat'] ?? '';

        $errors = [];

        foreach ($this->validationService->validateRegistration($username, $email, $password, $passwordRepeat) as $field => $error) {
            $errors[$field] = t($error['key'], $error['params']);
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
                'usernameMin' => AuthValidationService::USERNAME_MIN,
                'usernameMax' => AuthValidationService::USERNAME_MAX,
                'usernamePattern' => $this->validationService->usernamePattern(),
                'emailMax' => AuthValidationService::EMAIL_MAX,
                'passwordMin' => AuthValidationService::PASSWORD_MIN,
                'passwordMax' => AuthValidationService::PASSWORD_MAX,
            ]);
        }
    }

    public function loginSubmit(): void
    {
        $this->requireHttps();
        $this->verifyCsrfOrAbort();

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $ip = $this->clientIp();

        if ($this->throttleService->isBlocked($email, $ip)) {
            $this->loginError(
                t('auth.error.too_many_attempts'),
                $email,
                429,
                $this->throttleService->retryAfter()
            );
        }

        if (strlen($email) > AuthValidationService::EMAIL_MAX) {
            $this->loginError(t('auth.error.email_max', ['max' => AuthValidationService::EMAIL_MAX]), $email);
        }

        if (strlen($password) > AuthValidationService::PASSWORD_MAX) {
            $this->loginError(t('auth.error.password_max', ['max' => AuthValidationService::PASSWORD_MAX]), $email);
        }

        $found = $this->userRepository->findByEmailWithHash($email);

        if ($found === null) {
            password_verify($password, self::DUMMY_HASH);
            $this->registerFailedLogin($email, $ip);
            $this->loginError(t('auth.error.invalid_credentials'), $email);
        }

        $user = $found['user'];
        $passwordHash = $found['password_hash'];

        if (!password_verify($password, $passwordHash)) {
            $this->registerFailedLogin($email, $ip);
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
                'emailMax' => AuthValidationService::EMAIL_MAX,
                'passwordMax' => AuthValidationService::PASSWORD_MAX,
            ]);
            exit;
        }

        Session::login($user->getId());
        $this->throttleService->clear($email, $ip);
        $this->redirect('/profile');
    }

    public function logout(): void
    {
        $this->verifyCsrfOrAbort();
        Session::logout();
        $this->redirect('/login');
    }

    private function requireHttps(): void
    {
        if (Session::isHttps()) {
            return;
        }

        $base = getenv('APP_URL');

        if (!is_string($base) || $base === '') {
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $base = 'https://' . (is_string($host) && $host !== '' ? $host : 'localhost');
        }

        $base = rtrim($base, '/');

        if (!str_starts_with($base, 'https://')) {
            $base = (string) preg_replace('/^http:\/\//i', 'https://', $base);
        }

        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $uri = is_string($uri) && $uri !== '' ? $uri : '/';

        $this->redirect($base . $uri);
    }

    private function loginError(string $message, string $email, int $status = 422, ?int $retryAfter = null): void
    {
        http_response_code($status);

        if ($retryAfter !== null) {
            header('Retry-After: ' . $retryAfter);
        }

        $this->noCache();
        $this->render('login', [
            'pageTitle' => t('page.login.title'),
            'error' => $message,
            'old' => ['email' => $email],
            'emailMax' => AuthValidationService::EMAIL_MAX,
            'passwordMax' => AuthValidationService::PASSWORD_MAX,
        ]);
        exit;
    }

    private function registerFailedLogin(string $email, string $ip): void
    {
        $this->throttleService->recordFailure($email, $ip);
        $this->logRepository->add('warning', 'Failed login attempt', [
            'email' => $email,
            'ip' => $ip,
        ]);
    }

    private function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        return is_string($ip) && $ip !== '' ? $ip : 'unknown';
    }
}

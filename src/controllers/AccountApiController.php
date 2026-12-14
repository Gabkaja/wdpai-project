<?php

declare(strict_types=1);

namespace App\Controller;

use App\Container;
use App\Repository\KickAccountRepository;
use App\Repository\LogRepository;
use App\Repository\UserSettingsRepository;
use App\Service\AuthValidationService;
use App\Service\AvatarProcessor;
use App\Session;

final class AccountApiController extends AppController
{
    public function changePassword(): void
    {
        $user = $this->requireLoginJson();
        $this->verifyCsrfJson();

        $body = $this->jsonBody();
        $this->rejectUnknownFields($body, ['current_password', 'new_password', 'new_password_confirm']);

        $fields = [];

        $currentPassword = $body['current_password'] ?? null;
        $newPassword = $body['new_password'] ?? null;
        $newPasswordConfirm = $body['new_password_confirm'] ?? null;

        if (!array_key_exists('current_password', $body) || !is_string($currentPassword) || $currentPassword === '') {
            $fields['current_password'] = t('api.validation.current_password.required');
        }

        if (!array_key_exists('new_password', $body) || !is_string($newPassword) || $newPassword === '') {
            $fields['new_password'] = t('api.validation.new_password.required');
        } elseif (strlen($newPassword) < 8) {
            $fields['new_password'] = t('api.validation.new_password.min');
        } elseif (strlen($newPassword) > AuthValidationService::PASSWORD_MAX) {
            $fields['new_password'] = t('api.validation.new_password.max', ['max' => AuthValidationService::PASSWORD_MAX]);
        }

        if (!array_key_exists('new_password_confirm', $body) || !is_string($newPasswordConfirm) || $newPasswordConfirm === '') {
            $fields['new_password_confirm'] = t('api.validation.new_password_confirm.required');
        } elseif (is_string($newPassword) && $newPassword !== $newPasswordConfirm) {
            $fields['new_password_confirm'] = t('api.validation.new_password_confirm.mismatch');
        }

        if ($fields !== []) {
            $this->jsonError(422, 'validation_failed', $fields);
        }

        $pdo = Container::pdo();
        $userRepository = Container::userRepository();
        $logRepository = new LogRepository($pdo);

        $passwordHash = $userRepository->findPasswordHashById($user->getId());

        if ($passwordHash === null) {
            $this->jsonError(422, 'validation_failed', [
                'current_password' => t('api.validation.current_password.incorrect'),
            ]);
        }

        if (!password_verify($currentPassword, $passwordHash)) {
            $logRepository->add('warning', 'Password change failed', ['user_id' => $user->getId()], $user->getId());

            $this->jsonError(422, 'validation_failed', [
                'current_password' => t('api.validation.current_password.incorrect'),
            ]);
        }

        if (password_verify($newPassword, $passwordHash)) {
            $this->jsonError(422, 'validation_failed', [
                'new_password' => t('api.validation.new_password.same'),
            ]);
        }

        $userRepository->updatePasswordHash($user->getId(), password_hash($newPassword, PASSWORD_DEFAULT));
        Session::regenerate();
        $logRepository->add('info', 'Password changed', ['user_id' => $user->getId()], $user->getId());

        $this->json(200, [
            'ok' => true,
            'data' => [
                'changed' => true,
            ],
        ]);
    }

    public function getPrivacy(): void
    {
        $user = $this->requireLoginJson();

        $pdo = Container::pdo();
        $settings = (new UserSettingsRepository($pdo))->find($user->getId());

        $this->json(200, [
            'ok' => true,
            'data' => [
                'collection_visibility' => $settings->getCollectionVisibility(),
            ],
        ]);
    }

    public function savePrivacy(): void
    {
        $user = $this->requireLoginJson();
        $this->verifyCsrfJson();

        $body = $this->jsonBody();
        $this->rejectUnknownFields($body, ['collection_visibility']);

        $fields = [];

        if (!array_key_exists('collection_visibility', $body)) {
            $fields['collection_visibility'] = t('api.validation.collection_visibility.required');
        } elseif (!is_string($body['collection_visibility']) || !in_array($body['collection_visibility'], ['public', 'private'], true)) {
            $fields['collection_visibility'] = t('api.validation.collection_visibility.allowed');
        }

        if ($fields !== []) {
            $this->jsonError(422, 'validation_failed', $fields);
        }

        $collectionVisibility = $body['collection_visibility'];

        $pdo = Container::pdo();
        $repository = new UserSettingsRepository($pdo);
        $current = $repository->find($user->getId());

        if ($current->getCollectionVisibility() !== $collectionVisibility) {
            $repository->saveCollectionVisibility($user->getId(), $collectionVisibility);
            (new LogRepository($pdo))->add('info', 'Collection visibility changed', [
                'user_id' => $user->getId(),
                'collection_visibility' => $collectionVisibility,
            ], $user->getId());
        }

        $this->json(200, [
            'ok' => true,
            'data' => [
                'collection_visibility' => $collectionVisibility,
            ],
        ]);
    }

    public function getPerformance(): void
    {
        $user = $this->requireLoginJson();

        $pdo = Container::pdo();
        $settings = (new UserSettingsRepository($pdo))->find($user->getId());

        $this->json(200, [
            'ok' => true,
            'data' => [
                'lite_mode' => $settings->isLiteMode(),
            ],
        ]);
    }

    public function savePerformance(): void
    {
        $user = $this->requireLoginJson();
        $this->verifyCsrfJson();

        $body = $this->jsonBody();
        $this->rejectUnknownFields($body, ['lite_mode']);

        $fields = [];

        if (!array_key_exists('lite_mode', $body)) {
            $fields['lite_mode'] = t('api.validation.lite_mode.required');
        } elseif (!is_bool($body['lite_mode'])) {
            $fields['lite_mode'] = t('api.validation.lite_mode.boolean');
        }

        if ($fields !== []) {
            $this->jsonError(422, 'validation_failed', $fields);
        }

        $liteMode = $body['lite_mode'];

        $pdo = Container::pdo();
        $repository = new UserSettingsRepository($pdo);
        $current = $repository->find($user->getId());

        if ($current->isLiteMode() !== $liteMode) {
            $repository->saveLiteMode($user->getId(), $liteMode);
            (new LogRepository($pdo))->add('info', 'Lite mode changed', [
                'user_id' => $user->getId(),
                'lite_mode' => $liteMode,
            ], $user->getId());
        }

        $this->json(200, [
            'ok' => true,
            'data' => [
                'lite_mode' => $liteMode,
            ],
        ]);
    }

    public function disconnectKick(): void
    {
        $user = $this->requireLoginJson();
        $this->verifyCsrfJson();

        $pdo = Container::pdo();
        $kickAccountRepository = new KickAccountRepository($pdo);
        $userRepository = Container::userRepository();
        $logRepository = new LogRepository($pdo);

        if ($kickAccountRepository->findByUserId($user->getId()) === null) {
            $this->jsonError(409, 'kick_not_connected');
        }

        $passwordHash = $userRepository->findPasswordHashById($user->getId());

        if ($passwordHash === null || $passwordHash === '') {
            $this->jsonError(409, 'password_required');
        }

        $kickAccountRepository->unlink($user->getId());
        $logRepository->add('info', 'Kick account disconnected', ['user_id' => $user->getId()], $user->getId());

        $this->json(200, [
            'ok' => true,
            'data' => [
                'connected' => false,
            ],
        ]);
    }

    public function uploadAvatar(): void
    {
        $user = $this->requireLoginJson();
        $this->verifyCsrfJson();

        $file = $_FILES['avatar'] ?? null;

        if (!is_array($file)) {
            $this->jsonError(422, 'avatar_missing', [
                'avatar' => t('api.validation.avatar.missing'),
            ]);
        }

        $tmpPath = $file['tmp_name'] ?? '';
        $uploadError = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        $size = $file['size'] ?? 0;
        $originalName = $file['name'] ?? '';

        if (!is_string($tmpPath) || !is_int($uploadError) || !is_int($size) || !is_string($originalName)) {
            $this->jsonError(422, 'avatar_invalid_image', [
                'avatar' => t('api.validation.avatar.invalid_image'),
            ]);
        }

        if ($uploadError === UPLOAD_ERR_OK && !is_uploaded_file($tmpPath)) {
            $this->jsonError(422, 'avatar_invalid_image', [
                'avatar' => t('api.validation.avatar.invalid_image'),
            ]);
        }

        try {
            $contents = (new AvatarProcessor())->process($tmpPath, $uploadError, $size, $originalName);
        } catch (\DomainException $exception) {
            $code = $exception->getMessage();

            $this->jsonError(422, $code, [
                'avatar' => $this->avatarFieldMessage($code),
            ]);
        }

        $directory = dirname(__DIR__, 2) . '/public/uploads/avatars';

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Avatar directory could not be created.');
        }

        $target = $directory . '/' . $user->getId() . '.webp';
        $temporary = tempnam($directory, 'avatar-');

        if ($temporary === false) {
            throw new \RuntimeException('Avatar file could not be created.');
        }

        try {
            $written = file_put_contents($temporary, $contents, LOCK_EX);

            if ($written !== strlen($contents)) {
                throw new \RuntimeException('Avatar file could not be written.');
            }

            chmod($temporary, 0644);

            if (!rename($temporary, $target)) {
                throw new \RuntimeException('Avatar file could not be stored.');
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }

        $pdo = Container::pdo();
        (Container::userRepository())->updateAvatarPath($user->getId(), 'uploads/avatars/' . $user->getId() . '.webp');
        (new LogRepository($pdo))->add('info', 'Avatar updated', ['user_id' => $user->getId()], $user->getId());

        clearstatcache(true, $target);
        $version = filemtime($target) ?: time();

        $this->json(200, [
            'ok' => true,
            'data' => [
                'avatar_url' => '/uploads/avatars/' . $user->getId() . '.webp?v=' . $version,
            ],
        ]);
    }

    public function deleteAvatar(): void
    {
        $user = $this->requireLoginJson();
        $this->verifyCsrfJson();

        if ($user->getAvatarPath() === null) {
            $this->jsonError(409, 'avatar_not_found');
        }

        $target = dirname(__DIR__, 2) . '/public/uploads/avatars/' . $user->getId() . '.webp';

        if (is_file($target)) {
            @unlink($target);
        }

        $pdo = Container::pdo();
        (Container::userRepository())->updateAvatarPath($user->getId(), null);
        (new LogRepository($pdo))->add('info', 'Avatar removed', ['user_id' => $user->getId()], $user->getId());

        $this->json(200, [
            'ok' => true,
            'data' => [
                'avatar_url' => null,
            ],
        ]);
    }

    private function avatarFieldMessage(string $code): string
    {
        return match ($code) {
            'avatar_missing' => t('api.validation.avatar.missing'),
            'avatar_too_large' => t('api.validation.avatar.too_large', ['megabytes' => intdiv(AvatarProcessor::MAX_BYTES, 1048576)]),
            'avatar_invalid_type' => t('api.validation.avatar.invalid_type'),
            'avatar_invalid_image' => t('api.validation.avatar.invalid_image'),
            'avatar_dimensions_too_large' => t('api.validation.avatar.dimensions_too_large', ['width' => AvatarProcessor::MAX_DIMENSION, 'height' => AvatarProcessor::MAX_DIMENSION]),
            'avatar_upload_failed' => t('api.validation.avatar.upload_failed'),
            default => t('api.validation.avatar.processing_failed'),
        };
    }

    private function rejectUnknownFields(array $body, array $allowed): void
    {
        $fields = [];

        foreach (array_keys($body) as $key) {
            if (!in_array($key, $allowed, true)) {
                $fields[(string) $key] = t('api.validation.field.not_allowed');
            }
        }

        if ($fields !== []) {
            $this->jsonError(422, 'validation_failed', $fields);
        }
    }
}

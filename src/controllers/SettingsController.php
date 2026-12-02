<?php

declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Repository\KickAccountRepository;
use App\Repository\UserSettingsRepository;

final class SettingsController extends AppController
{
    public function index(): void
    {
        $this->requireLogin();
        $this->redirect('/settings/account');
    }

    public function account(): void
    {
        $user = $this->requireLogin();
        $pdo = (new Database())->connect();
        $kickAccount = (new KickAccountRepository($pdo))->findByUserId($user->getId());

        $this->render('settings/account', [
            'pageTitle' => t('page.settings_account.title'),
            'section' => 'account',
            'kickAccount' => $kickAccount,
            'avatarUrl' => $this->avatarUrl($user->getAvatarPath()),
        ]);
    }

    public function packs(): void
    {
        $user = $this->requireLogin();
        $pdo = (new Database())->connect();
        $userSettings = (new UserSettingsRepository($pdo))->find($user->getId());

        $this->render('settings/packs', [
            'pageTitle' => t('page.settings_packs.title'),
            'section' => 'packs',
            'userSettings' => $userSettings,
        ]);
    }

    public function privacy(): void
    {
        $user = $this->requireLogin();
        $pdo = (new Database())->connect();
        $userSettings = (new UserSettingsRepository($pdo))->find($user->getId());

        $this->render('settings/privacy', [
            'pageTitle' => t('page.settings_privacy.title'),
            'section' => 'privacy',
            'userSettings' => $userSettings,
            'userId' => $user->getId(),
        ]);
    }

    public function performance(): void
    {
        $user = $this->requireLogin();
        $pdo = (new Database())->connect();
        $userSettings = (new UserSettingsRepository($pdo))->find($user->getId());

        $this->render('settings/performance', [
            'pageTitle' => t('page.settings_performance.title'),
            'section' => 'performance',
            'userSettings' => $userSettings,
        ]);
    }
}

<?php
if (isset($currentUser) && $currentUser !== null): ?>
    <div class="user-menu" data-dropdown>
        <button type="button" class="user-menu__toggle" data-dropdown-toggle aria-haspopup="true" aria-expanded="false" aria-controls="user-menu-panel">
            <?php $this->partial('avatar', [
                'username' => $currentUser->getUsername(),
                'avatarPath' => $currentUser->getAvatarPath(),
                'avatarUrl' => $this->avatarUrl($currentUser->getAvatarPath()),
                'size' => 'sm',
            ]); ?>
            <span class="user-menu__name"><?= htmlspecialchars($currentUser->getUsername()) ?></span>
        </button>
        <ul class="user-menu__panel" id="user-menu-panel" data-dropdown-panel role="menu" hidden>
            <li class="user-menu__item"><a class="user-menu__link" href="/profile" role="menuitem"><?= htmlspecialchars(t('user_menu.profile'), ENT_QUOTES, 'UTF-8') ?></a></li>
            <li class="user-menu__item"><a class="user-menu__link" href="/settings/account" role="menuitem"><?= htmlspecialchars(t('user_menu.settings'), ENT_QUOTES, 'UTF-8') ?></a></li>
            <?php if ($currentUser->getRole() === 'admin'): ?>
                <li class="user-menu__item"><a class="user-menu__link" href="/admin" role="menuitem"><?= htmlspecialchars(t('user_menu.admin'), ENT_QUOTES, 'UTF-8') ?></a></li>
            <?php endif; ?>
            <li class="user-menu__item">
                <form class="user-menu__logout" method="post" action="/logout">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <button class="user-menu__link user-menu__link--logout" type="submit" role="menuitem"><?= htmlspecialchars(t('user_menu.logout'), ENT_QUOTES, 'UTF-8') ?></button>
                </form>
            </li>
        </ul>
    </div>
<?php else: ?>
    <a class="button button--primary header-tools__login" href="/login" aria-label="<?= htmlspecialchars(t('user_menu.login'), ENT_QUOTES, 'UTF-8') ?>">
        <span class="icon" aria-hidden="true">login</span>
        <span class="button__extra"><?= htmlspecialchars(t('user_menu.login'), ENT_QUOTES, 'UTF-8') ?></span>
    </a>
    <a class="button button--primary header-tools__register" href="/register" aria-label="<?= htmlspecialchars(t('user_menu.register'), ENT_QUOTES, 'UTF-8') ?>">
        <span class="icon" aria-hidden="true">person_add</span>
        <span class="button__extra"><?= htmlspecialchars(t('user_menu.register'), ENT_QUOTES, 'UTF-8') ?></span>
    </a>
<?php endif; ?>

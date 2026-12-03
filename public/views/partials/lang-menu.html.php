<?php
$currentLanguage = current_lang();
$redirectPath = $_SERVER['REQUEST_URI'] ?? '/';
$csrfToken = \App\Session::csrfToken();

$languages = [
    'en' => ['code' => 'EN', 'flag' => 'gb', 'label' => t('lang.name.en')],
    'pl' => ['code' => 'PL', 'flag' => 'pl', 'label' => t('lang.name.pl')],
];
?>
<div class="lang-menu" data-dropdown>
    <button type="button" class="lang-menu__toggle" data-dropdown-toggle aria-haspopup="true" aria-expanded="false" aria-controls="lang-menu-panel" aria-label="<?= htmlspecialchars(t('lang.switch_label'), ENT_QUOTES, 'UTF-8') ?>">
        <img class="lang-menu__flag" src="/img/flags/<?= $currentLanguage === 'pl' ? 'pl' : 'gb' ?>.svg" alt="" width="20" height="14" decoding="async">
        <span><?= $currentLanguage === 'pl' ? 'PL' : 'EN' ?></span>
    </button>
    <ul class="lang-menu__panel" id="lang-menu-panel" data-dropdown-panel role="menu" hidden>
        <?php foreach ($languages as $code => $language): ?>
            <li class="lang-menu__item">
                <form class="lang-menu__form" method="post" action="/language">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="lang" value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirectPath, ENT_QUOTES, 'UTF-8') ?>">
                    <button class="lang-menu__link" type="submit" role="menuitem" lang="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>"<?= $code === $currentLanguage ? ' aria-current="true"' : '' ?>>
                        <img class="lang-menu__flag" src="/img/flags/<?= $language['flag'] ?>.svg" alt="" width="20" height="14" decoding="async">
                        <span><?= htmlspecialchars($language['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    </button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
</div>

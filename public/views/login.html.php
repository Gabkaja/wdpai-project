    <main class="auth">
        <section class="auth__panel" aria-labelledby="auth-title">
            <div class="auth__body">
                <span class="auth__logo">
                    <span class="icon" aria-hidden="true">playing_cards</span>
                </span>

                <h1 class="auth__title" id="auth-title"><?= htmlspecialchars(t('auth.title'), ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="auth__subtitle"><?= htmlspecialchars(t('auth.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>

                <nav class="auth__tabs" aria-label="<?= htmlspecialchars(t('auth.tabs.aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <a class="auth__tab auth__tab--active" href="/login" aria-current="page">
                        <span class="icon" aria-hidden="true">login</span>
                        <?= htmlspecialchars(t('auth.tab.login'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                    <a class="auth__tab" href="/register">
                        <span class="icon" aria-hidden="true">person_add</span>
                        <?= htmlspecialchars(t('auth.tab.register'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </nav>

                <h2 class="auth__heading"><?= htmlspecialchars(t('auth.login.heading'), ENT_QUOTES, 'UTF-8') ?></h2>

                <form class="auth-form" method="post" action="/login">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <a class="auth-form__oauth" href="/auth/kick/login">
                        <span class="auth-form__kick-mark" aria-hidden="true">K</span>
                        <span><?= htmlspecialchars(t('auth.oauth.kick'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="icon" aria-hidden="true">arrow_forward</span>
                    </a>

                    <p class="auth-form__divider"><span><?= htmlspecialchars(t('auth.divider.email'), ENT_QUOTES, 'UTF-8') ?></span></p>

                    <div class="auth-form__field">
                        <div class="auth-form__label-row">
                            <label class="auth-form__label" for="login-email"><?= htmlspecialchars(t('auth.field.email'), ENT_QUOTES, 'UTF-8') ?></label>
                            <span class="auth-form__hint"><?= htmlspecialchars(t('auth.hint.required'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="auth-form__input-wrap">
                            <span class="icon auth-form__input-icon" aria-hidden="true">alternate_email</span>
                            <input class="auth-form__input" type="email" id="login-email" name="email" placeholder="<?= htmlspecialchars(t('auth.placeholder.email'), ENT_QUOTES, 'UTF-8') ?>" required maxlength="<?= (int) $emailMax ?>" autocomplete="email" value="<?= isset($old['email']) ? htmlspecialchars($old['email'], ENT_QUOTES, 'UTF-8') : '' ?>">
                        </div>
                    </div>

                    <div class="auth-form__field">
                        <div class="auth-form__label-row">
                            <label class="auth-form__label" for="login-password"><?= htmlspecialchars(t('auth.field.password'), ENT_QUOTES, 'UTF-8') ?></label>
                            <a class="auth-form__link" href="/password/forgot"><?= htmlspecialchars(t('auth.link.forgot'), ENT_QUOTES, 'UTF-8') ?></a>
                        </div>
                        <div class="auth-form__input-wrap">
                            <span class="icon auth-form__input-icon" aria-hidden="true">key</span>
                            <input class="auth-form__input auth-form__input--trailing" type="password" id="login-password" name="password" placeholder="<?= htmlspecialchars(t('auth.placeholder.password'), ENT_QUOTES, 'UTF-8') ?>" required maxlength="<?= (int) $passwordMax ?>" autocomplete="current-password">
                            <span class="icon auth-form__input-trailing" aria-hidden="true">visibility</span>
                        </div>
                    </div>

                    <div class="auth-form__row">
                        <label class="auth-form__checkbox" for="login-remember">
                            <input type="checkbox" id="login-remember" name="remember">
                            <span><?= htmlspecialchars(t('auth.remember'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        <span class="auth-form__status">
                            <span class="dot" aria-hidden="true"></span>
                            <?= htmlspecialchars(t('auth.auto_login'), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <button class="button button--primary auth-form__submit" type="submit">
                        <span class="icon" aria-hidden="true">bolt</span>
                        <?= htmlspecialchars(t('auth.login.submit'), ENT_QUOTES, 'UTF-8') ?>
                    </button>

                    <?php $flash = $flash ?? null; ?>
                    <?php if ($flash !== null): ?>
                        <div class="auth-alert<?= $flash['type'] === 'error' ? ' auth-alert--error' : '' ?>" role="alert">
                            <span class="icon" aria-hidden="true">error</span>
                            <p class="auth-alert__text"><?= htmlspecialchars(flash_message($flash), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($error)): ?>
                        <div class="auth-alert" role="alert">
                            <span class="icon" aria-hidden="true">error</span>
                            <p class="auth-alert__text"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($resendEmail)): ?>
                        <p class="auth__switch">
                            <a href="/verify-email/resend?email=<?= htmlspecialchars(rawurlencode($resendEmail), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(t('verify.login.resend'), ENT_QUOTES, 'UTF-8') ?></a>
                        </p>
                    <?php endif; ?>
                </form>

                <p class="auth__switch"><?= htmlspecialchars(t('auth.switch.login'), ENT_QUOTES, 'UTF-8') ?> <a href="/register"><?= htmlspecialchars(t('auth.switch.login_link'), ENT_QUOTES, 'UTF-8') ?></a>.</p>
            </div>
        </section>

        <aside class="auth-drop" aria-label="<?= htmlspecialchars(t('auth.drop.label'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="auth-drop__icon">
                <span class="icon" aria-hidden="true">redeem</span>
            </span>
            <div class="auth-drop__content">
                <span class="auth-drop__label"><?= htmlspecialchars(t('auth.drop.label'), ENT_QUOTES, 'UTF-8') ?></span>
                <p class="auth-drop__title">Holo Charizard VMAX #074 <span><?= htmlspecialchars(t('auth.drop.value', ['value' => '$350']), ENT_QUOTES, 'UTF-8') ?></span></p>
            </div>
            <span class="auth-drop__badge"><?= htmlspecialchars(t('auth.drop.pull'), ENT_QUOTES, 'UTF-8') ?></span>
        </aside>
    </main>

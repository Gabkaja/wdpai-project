    <main class="auth">
        <section class="auth__panel" aria-labelledby="auth-title">
            <div class="auth__body">
                <span class="auth__logo">
                    <span class="icon" aria-hidden="true">playing_cards</span>
                </span>

                <h1 class="auth__title" id="auth-title"><?= htmlspecialchars(t('auth.title'), ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="auth__subtitle"><?= htmlspecialchars(t('auth.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>

                <nav class="auth__tabs" aria-label="<?= htmlspecialchars(t('auth.tabs.aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <a class="auth__tab" href="/login">
                        <span class="icon" aria-hidden="true">login</span>
                        <?= htmlspecialchars(t('auth.tab.login'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                    <a class="auth__tab auth__tab--active" href="/register" aria-current="page">
                        <span class="icon" aria-hidden="true">person_add</span>
                        <?= htmlspecialchars(t('auth.tab.register'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </nav>

                <h2 class="auth__heading"><?= htmlspecialchars(t('auth.register.heading'), ENT_QUOTES, 'UTF-8') ?></h2>

                <form class="auth-form" method="post" action="/register" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                    <?php if (!empty($errors['__global'])): ?>
                        <div class="auth-alert" role="alert">
                            <span class="icon" aria-hidden="true">error</span>
                            <p class="auth-alert__text"><?= htmlspecialchars($errors['__global'], ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="auth-form__field<?= isset($errors['username']) ? ' auth-form__field--error' : '' ?>">
                        <div class="auth-form__label-row">
                            <label class="auth-form__label" for="reg-username"><?= htmlspecialchars(t('auth.field.username'), ENT_QUOTES, 'UTF-8') ?></label>
                            <span class="auth-form__hint" id="reg-username-hint"><?= htmlspecialchars(t('auth.hint.required'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="auth-form__input-wrap">
                            <span class="icon auth-form__input-icon" aria-hidden="true">person</span>
                            <input class="auth-form__input" type="text" id="reg-username" name="username" placeholder="<?= htmlspecialchars(t('auth.placeholder.username'), ENT_QUOTES, 'UTF-8') ?>" required minlength="<?= $usernameMin ?>" maxlength="<?= $usernameMax ?>" pattern="<?= htmlspecialchars($usernamePattern, ENT_QUOTES, 'UTF-8') ?>" autocomplete="username" value="<?= isset($old['username']) ? htmlspecialchars($old['username'], ENT_QUOTES, 'UTF-8') : '' ?>" aria-describedby="reg-username-hint<?= isset($errors['username']) ? ' reg-username-error' : '' ?>"<?= isset($errors['username']) ? ' aria-invalid="true"' : '' ?>>
                        </div>
                        <?php if (isset($errors['username'])): ?>
                            <span id="reg-username-error" class="auth-form__error" role="alert"><?= htmlspecialchars($errors['username'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="auth-form__field<?= isset($errors['email']) ? ' auth-form__field--error' : '' ?>">
                        <div class="auth-form__label-row">
                            <label class="auth-form__label" for="reg-email"><?= htmlspecialchars(t('auth.field.email'), ENT_QUOTES, 'UTF-8') ?></label>
                            <span class="auth-form__hint" id="reg-email-hint"><?= htmlspecialchars(t('auth.hint.required'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="auth-form__input-wrap">
                            <span class="icon auth-form__input-icon" aria-hidden="true">alternate_email</span>
                            <input class="auth-form__input" type="email" id="reg-email" name="email" placeholder="<?= htmlspecialchars(t('auth.placeholder.email'), ENT_QUOTES, 'UTF-8') ?>" required maxlength="<?= $emailMax ?>" autocomplete="email" value="<?= isset($old['email']) ? htmlspecialchars($old['email'], ENT_QUOTES, 'UTF-8') : '' ?>" aria-describedby="reg-email-hint<?= isset($errors['email']) ? ' reg-email-error' : '' ?>"<?= isset($errors['email']) ? ' aria-invalid="true"' : '' ?>>
                        </div>
                        <?php if (isset($errors['email'])): ?>
                            <span id="reg-email-error" class="auth-form__error" role="alert"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="auth-form__field<?= isset($errors['password']) ? ' auth-form__field--error' : '' ?>">
                        <div class="auth-form__label-row">
                            <label class="auth-form__label" for="reg-password"><?= htmlspecialchars(t('auth.field.password'), ENT_QUOTES, 'UTF-8') ?></label>
                            <span class="auth-form__hint" id="reg-password-hint"><?= htmlspecialchars(t('auth.hint.password_min', ['min' => $passwordMin]), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="auth-form__input-wrap">
                            <span class="icon auth-form__input-icon" aria-hidden="true">key</span>
                            <input class="auth-form__input auth-form__input--trailing" type="password" id="reg-password" name="password" placeholder="<?= htmlspecialchars(t('auth.placeholder.password'), ENT_QUOTES, 'UTF-8') ?>" required minlength="<?= $passwordMin ?>" maxlength="<?= (int) $passwordMax ?>" autocomplete="new-password" aria-describedby="reg-password-hint<?= isset($errors['password']) ? ' reg-password-error' : '' ?>"<?= isset($errors['password']) ? ' aria-invalid="true"' : '' ?>>
                            <span class="icon auth-form__input-trailing" aria-hidden="true">visibility</span>
                        </div>
                        <?php if (isset($errors['password'])): ?>
                            <span id="reg-password-error" class="auth-form__error" role="alert"><?= htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="auth-form__field<?= isset($errors['password_repeat']) ? ' auth-form__field--error' : '' ?>">
                        <div class="auth-form__label-row">
                            <label class="auth-form__label" for="reg-password-repeat"><?= htmlspecialchars(t('auth.field.password_repeat'), ENT_QUOTES, 'UTF-8') ?></label>
                            <span class="auth-form__hint" id="reg-password-repeat-hint"><?= htmlspecialchars(t('auth.hint.required'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="auth-form__input-wrap">
                            <span class="icon auth-form__input-icon" aria-hidden="true">key</span>
                            <input class="auth-form__input auth-form__input--trailing" type="password" id="reg-password-repeat" name="password_repeat" placeholder="<?= htmlspecialchars(t('auth.placeholder.password'), ENT_QUOTES, 'UTF-8') ?>" required minlength="<?= $passwordMin ?>" maxlength="<?= (int) $passwordMax ?>" autocomplete="new-password" aria-describedby="reg-password-repeat-hint<?= isset($errors['password_repeat']) ? ' reg-password-repeat-error' : '' ?>"<?= isset($errors['password_repeat']) ? ' aria-invalid="true"' : '' ?>>
                            <span class="icon auth-form__input-trailing" aria-hidden="true">visibility</span>
                        </div>
                        <?php if (isset($errors['password_repeat'])): ?>
                            <span id="reg-password-repeat-error" class="auth-form__error" role="alert"><?= htmlspecialchars($errors['password_repeat'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <button class="button button--primary auth-form__submit" type="submit">
                        <span class="icon" aria-hidden="true">person_add</span>
                        <?= htmlspecialchars(t('auth.register.submit'), ENT_QUOTES, 'UTF-8') ?>
                    </button>

                    <p class="auth__switch"><?= htmlspecialchars(t('auth.switch.register'), ENT_QUOTES, 'UTF-8') ?> <a href="/login"><?= htmlspecialchars(t('auth.switch.register_link'), ENT_QUOTES, 'UTF-8') ?></a>.</p>
                </form>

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

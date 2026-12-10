    <main class="auth">
        <section class="auth__panel" aria-labelledby="verify-resend-title">
            <div class="auth__body">
                <span class="auth__logo">
                    <span class="icon" aria-hidden="true">mark_email_read</span>
                </span>

                <h1 class="auth__title" id="verify-resend-title"><?= htmlspecialchars(t('verify.resend.heading'), ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="auth__subtitle"><?= htmlspecialchars(t('verify.resend.intro'), ENT_QUOTES, 'UTF-8') ?></p>

                <?php $flash = $flash ?? null; ?>
                <?php if ($flash !== null): ?>
                    <div class="auth-alert<?= $flash['type'] === 'error' ? ' auth-alert--error' : '' ?>" role="alert">
                        <span class="icon" aria-hidden="true"><?= $flash['type'] === 'error' ? 'error' : 'check_circle' ?></span>
                        <p class="auth-alert__text"><?= htmlspecialchars(flash_message($flash), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                <?php endif; ?>

                <form class="auth-form" method="post" action="/verify-email/resend">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Session::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                    <div class="auth-form__field">
                        <div class="auth-form__label-row">
                            <label class="auth-form__label" for="verify-email"><?= htmlspecialchars(t('auth.field.email'), ENT_QUOTES, 'UTF-8') ?></label>
                            <span class="auth-form__hint"><?= htmlspecialchars(t('auth.hint.required'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="auth-form__input-wrap">
                            <span class="icon auth-form__input-icon" aria-hidden="true">alternate_email</span>
                            <input class="auth-form__input" type="email" id="verify-email" name="email" placeholder="<?= htmlspecialchars(t('auth.placeholder.email'), ENT_QUOTES, 'UTF-8') ?>" required autocomplete="email" value="<?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>

                    <button class="button button--primary auth-form__submit" type="submit">
                        <span class="icon" aria-hidden="true">send</span>
                        <?= htmlspecialchars(t('verify.resend.submit'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </form>

                <p class="auth__switch"><?= htmlspecialchars(t('verify.resend.login'), ENT_QUOTES, 'UTF-8') ?> <a href="/login"><?= htmlspecialchars(t('verify.resend.login_link'), ENT_QUOTES, 'UTF-8') ?></a>.</p>
            </div>
        </section>
    </main>

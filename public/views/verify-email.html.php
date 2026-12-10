    <main class="auth">
        <section class="auth__panel" aria-labelledby="verify-title">
            <div class="auth__body">
                <span class="auth__logo">
                    <span class="icon" aria-hidden="true"><?= $verified ? 'mark_email_read' : 'error' ?></span>
                </span>

                <h1 class="auth__title" id="verify-title"><?= htmlspecialchars($verified ? t('verify.success.title') : t('verify.error.title'), ENT_QUOTES, 'UTF-8') ?></h1>
                <p class="auth__subtitle"><?= htmlspecialchars($verified ? t('verify.success.text') : t('verify.error.text'), ENT_QUOTES, 'UTF-8') ?></p>

                <p class="auth__switch">
                    <a class="button button--primary auth-form__submit" href="/login">
                        <span class="icon" aria-hidden="true">login</span>
                        <?= htmlspecialchars(t('verify.back_to_login'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </p>

                <?php if (!$verified): ?>
                    <p class="auth__switch">
                        <a href="/verify-email/resend"><?= htmlspecialchars(t('verify.resend.link'), ENT_QUOTES, 'UTF-8') ?></a>
                    </p>
                <?php endif; ?>
            </div>
        </section>
    </main>

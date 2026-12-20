<?php
/** @var \App\View\AppView $this */
$this->assign('title', __('Sign in'));
$roles = [['student', __('Student'), 'mortarboard'], ['counselor', __('Counselor'), 'heart-pulse']];
// Keep the workspace the visitor chose if the form is shown again.
$workspace = $this->getRequest()->getData('workspace') === 'counselor' ? 'counselor' : 'student';
?>
<div class="auth-wrap">

    <!-- Left panel: sign-in form -->
    <section class="auth-side auth-form-side">
        <div class="d-flex justify-content-between align-items-center small text-muted">
            <span><?= __('Student wellness portal') ?></span>
            <span class="d-flex align-items-center gap-3">
                <?= $this->element('lang_switch') ?>
                <button type="button" class="btn-ghost" data-theme-toggle aria-pressed="false" aria-label="<?= __('Dark mode') ?>">
                    <i class="bi bi-moon-stars theme-icon-light" aria-hidden="true"></i>
                    <i class="bi bi-sun theme-icon-dark" aria-hidden="true"></i>
                </button>
            </span>
        </div>

        <div class="auth-form-body">
            <h1 class="h4 fw-semibold mb-1"><?= __('Welcome to MindEase') ?></h1>
            <p class="text-muted small mb-3"><?= __('Choose your workspace and sign in to continue.') ?></p>

            <?php if ($this->getRequest()->getQuery('registered') === '1') : ?>
                <div class="alert alert-success py-2 small" role="status"><?= __('Your account has been created. You can sign in now.') ?></div>
            <?php endif; ?>

            <?php if (!empty($wrongWorkspace)) : ?>
                <div class="alert alert-warning py-2 small" role="alert"><?= h($wrongWorkspace) ?></div>
            <?php endif; ?>

            <?php if (!empty($loginFailed)) : ?>
                <div class="alert alert-danger py-2 small" role="alert"><?= __('Incorrect email or password.') ?></div>
            <?php endif; ?>

            <?= $this->Form->create(null, ['url' => '/']) ?>
                <label class="form-label small fw-medium"><?= __("I'm signing in as a") ?></label>
                <div class="row g-2 mb-2">
                    <?php foreach ($roles as [$value, $label, $icon]) : ?>
                        <div class="col-6">
                            <input type="radio" class="btn-check" name="workspace" id="ws-<?= $value ?>" value="<?= $value ?>" <?= $value === $workspace ? 'checked' : '' ?>>
                            <label class="role-card" for="ws-<?= $value ?>"><i class="bi bi-<?= $icon ?>"></i><span><?= $label ?></span></label>
                        </div>
                    <?php endforeach; ?>
                </div>

                <label class="form-label small fw-medium" for="email"><?= __('UiTM email address') ?></label>
                <input type="email" id="email" name="email" class="form-control mb-2" placeholder="aina.rahman@student.uitm.edu.my" value="<?= h($this->getRequest()->getData('email')) ?>" autocomplete="username" required>

                <label class="form-label small fw-medium" for="password"><?= __('Password') ?></label>
                <input type="password" id="password" name="password" class="form-control mb-2" placeholder="••••••••••••" autocomplete="current-password" required>

                <div class="d-flex justify-content-between align-items-center small mb-3">
                    <label class="form-check-label"><input type="checkbox" class="form-check-input me-2" checked><?= __('Remember this device') ?></label>
                    <a href="#" class="fw-semibold text-decoration-none auth-link"><?= __('Forgot password?') ?></a>
                </div>

                <button type="submit" class="btn btn-me w-100"><i class="bi bi-arrow-right me-2"></i><?= __('Sign in to your space') ?></button>
            <?= $this->Form->end() ?>

            <p class="text-center small mt-3 mb-1" data-workspace-link="student">
                <?= __('New student?') ?>
                <a href="<?= h($this->Url->build('/register')) ?>" class="fw-semibold text-decoration-none auth-link"><?= __('Create an account') ?></a>
            </p>
            <p class="text-center small text-muted mt-3 mb-0" data-workspace-link="counselor">
                <?= __('PPK counselor?') ?>
                <a href="<?= h($this->Url->build('/register/counselor')) ?>" class="text-decoration-none auth-link"><?= __('Register with your invitation code') ?></a>
            </p>

            <p class="privacy-note mt-4 mb-0">
                <i class="bi bi-shield-lock" aria-hidden="true"></i>
                <span><strong><?= __('Private and confidential.') ?></strong> <?= __('Your assessment results are seen only by you.') ?></span>
            </p>
        </div>

        <div class="d-flex justify-content-between small text-muted">
            <a href="#" class="text-muted text-decoration-none"><?= h(__('Privacy & confidentiality')) ?></a>
            <a href="#" class="auth-link text-decoration-none fw-medium"><?= __('Need urgent support?') ?> →</a>
        </div>
    </section>

    <script>
    // Show only the sign-up link that matches the chosen workspace.
    (function () {
        var radios = document.querySelectorAll('input[name="workspace"]');
        function update() {
            var chosen = document.querySelector('input[name="workspace"]:checked');
            document.querySelectorAll('[data-workspace-link]').forEach(function (el) {
                el.hidden = chosen !== null && el.getAttribute('data-workspace-link') !== chosen.value;
            });
        }
        radios.forEach(function (radio) { radio.addEventListener('change', update); });
        update();
    })();
    </script>

    <!-- Right panel: brand (animated background) -->
    <?= $this->element('auth_brand') ?>
</div>
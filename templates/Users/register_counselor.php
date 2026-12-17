<?php
/**
 * Counselor registration form. A counselor needs the invitation code given by PPK.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 * @var bool $saveFailed
 */
$this->assign('title', __('Counselor registration'));

$request = $this->getRequest();
$old = static fn(string $field): string => (string)$request->getData($field);
$err = static function (string $field) use ($user): ?string {
    $errors = $user->getError($field);

    return $errors ? (string)current($errors) : null;
};
?>
<div class="auth-wrap">

    <!-- Left panel: registration form -->
    <section class="auth-side auth-form-side" style="overflow-y: auto;">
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
            <h1 class="h4 fw-semibold mb-1"><?= __('Counselor registration') ?></h1>
            <p class="text-muted small mb-3"><?= __('PPK counselors register with the invitation code given by PPK.') ?></p>

            <?php if (!empty($saveFailed)) : ?>
                <div class="alert alert-danger py-2 small" role="alert"><?= __('Sorry, we could not create your account. Please try again.') ?></div>
            <?php endif; ?>

            <?= $this->Form->create(null, ['url' => '/register/counselor']) ?>
                <?= $this->element('auth_field', [
                    'name' => 'invitation_code',
                    'label' => __('Invitation code'),
                    'value' => $old('invitation_code'),
                    'error' => $err('invitation_code'),
                    'placeholder' => 'PPK-XXXX-XXXX',
                ]) ?>
                <?= $this->element('auth_field', [
                    'name' => 'name',
                    'label' => __('Full name'),
                    'value' => $old('name'),
                    'error' => $err('name'),
                    'placeholder' => 'Nadia Hassan',
                    'autocomplete' => 'name',
                ]) ?>
                <?= $this->element('auth_field', [
                    'name' => 'email',
                    'type' => 'email',
                    'label' => __('UiTM email address'),
                    'value' => $old('email'),
                    'error' => $err('email'),
                    'placeholder' => 'nadia.hassan@uitm.edu.my',
                    'autocomplete' => 'username',
                ]) ?>
                <?= $this->element('auth_field', [
                    'name' => 'specialisation',
                    'label' => __('Specialisation'),
                    'value' => $old('specialisation'),
                    'error' => $err('specialisation'),
                    'placeholder' => 'Student wellbeing counselor',
                ]) ?>

                <div class="row g-2">
                    <div class="col-6">
                        <?= $this->element('auth_field', [
                            'name' => 'password',
                            'type' => 'password',
                            'label' => __('Password'),
                            'error' => $err('password'),
                            'placeholder' => '••••••••',
                            'autocomplete' => 'new-password',
                        ]) ?>
                    </div>
                    <div class="col-6">
                        <?= $this->element('auth_field', [
                            'name' => 'password_confirm',
                            'type' => 'password',
                            'label' => __('Confirm password'),
                            'error' => $err('password_confirm'),
                            'placeholder' => '••••••••',
                            'autocomplete' => 'new-password',
                        ]) ?>
                    </div>
                </div>

                <button type="submit" class="btn btn-me w-100 mt-1"><i class="bi bi-person-plus me-2"></i><?= __('Create account') ?></button>
            <?= $this->Form->end() ?>

            <p class="text-center small mt-3 mb-1">
                <?= __('Already have an account?') ?>
                <a href="<?= h($this->Url->build('/')) ?>" class="fw-semibold text-decoration-none auth-link"><?= __('Sign in') ?></a>
            </p>
            <p class="text-center small text-muted mb-0">
                <?= __('Registering as a student?') ?>
                <a href="<?= h($this->Url->build('/register')) ?>" class="text-decoration-none auth-link"><?= __('Create a student account') ?></a>
            </p>
        </div>

        <div class="d-flex justify-content-between small text-muted">
            <a href="#" class="text-muted text-decoration-none"><?= h(__('Privacy & confidentiality')) ?></a>
            <a href="#" class="auth-link text-decoration-none fw-medium"><?= __('Need urgent support?') ?> →</a>
        </div>
    </section>

    <!-- Right panel: brand -->
    <?= $this->element('auth_brand') ?>
</div>
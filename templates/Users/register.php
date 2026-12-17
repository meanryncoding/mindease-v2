<?php
/**
 * Student registration form (Process 1.0, Register Users).
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 * @var bool $saveFailed
 */
$this->assign('title', __('Create your account'));

$request = $this->getRequest();
$old = static fn(string $field): string => (string)$request->getData($field);
$err = static function (string $field) use ($user): ?string {
    $errors = $user->getError($field);

    return $errors ? (string)current($errors) : null;
};
$chosenYear = $old('year_of_study');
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
            <h1 class="h4 fw-semibold mb-1"><?= __('Create your account') ?></h1>
            <p class="text-muted small mb-3"><?= __('Register as a UiTM student to take a private self-assessment and book a counselor.') ?></p>

            <?php if (!empty($saveFailed)) : ?>
                <div class="alert alert-danger py-2 small" role="alert"><?= __('Sorry, we could not create your account. Please try again.') ?></div>
            <?php endif; ?>

            <?= $this->Form->create(null, ['url' => '/register']) ?>
                <?= $this->element('auth_field', [
                    'name' => 'name',
                    'label' => __('Full name'),
                    'value' => $old('name'),
                    'error' => $err('name'),
                    'placeholder' => 'Aina Rahman',
                    'autocomplete' => 'name',
                ]) ?>
                <?= $this->element('auth_field', [
                    'name' => 'email',
                    'type' => 'email',
                    'label' => __('UiTM email address'),
                    'value' => $old('email'),
                    'error' => $err('email'),
                    'placeholder' => 'aina.rahman@student.uitm.edu.my',
                    'autocomplete' => 'username',
                ]) ?>

                <div class="row g-2">
                    <div class="col-7">
                        <?= $this->element('auth_field', [
                            'name' => 'student_id',
                            'label' => __('Student ID'),
                            'value' => $old('student_id'),
                            'error' => $err('student_id'),
                            'placeholder' => '2024123456',
                        ]) ?>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-medium" for="f-year_of_study"><?= __('Year of study') ?></label>
                        <select id="f-year_of_study" name="year_of_study" class="form-select form-control<?= $err('year_of_study') ? ' is-invalid' : ' mb-2' ?>" style="padding-right: 2rem;" required>
                            <option value=""><?= __('Choose') ?></option>
                            <?php for ($year = 1; $year <= 6; $year++) : ?>
                                <option value="<?= $year ?>" <?= $chosenYear === (string)$year ? 'selected' : '' ?>><?= h(__('Year {0}', $year)) ?></option>
                            <?php endfor; ?>
                        </select>
                        <?php if ($err('year_of_study')) : ?>
                            <div class="invalid-feedback mb-2"><?= h($err('year_of_study')) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="row g-2">
                    <div class="col-6">
                        <?= $this->element('auth_field', [
                            'name' => 'faculty',
                            'label' => __('Faculty'),
                            'value' => $old('faculty'),
                            'error' => $err('faculty'),
                            'placeholder' => 'Faculty of Information Science',
                        ]) ?>
                    </div>
                    <div class="col-6">
                        <?= $this->element('auth_field', [
                            'name' => 'program',
                            'label' => __('Program'),
                            'value' => $old('program'),
                            'error' => $err('program'),
                            'placeholder' => 'CDIM262',
                        ]) ?>
                    </div>
                </div>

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
                <?= __('PPK counselor?') ?>
                <a href="<?= h($this->Url->build('/register/counselor')) ?>" class="text-decoration-none auth-link"><?= __('Register with your invitation code') ?></a>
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
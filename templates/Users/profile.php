<?php
/**
 * My profile: update details and change the password.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $user
 * @var string $role student or counselor
 * @var array<string, string> $passwordErrors
 * @var string|null $saved details or password
 */
$this->assign('title', __('My profile'));

$err = function (string $field) use ($user): ?string {
    $errors = $user->getError($field);

    return $errors ? (string)current($errors) : null;
};
$value = fn (string $field): string => (string)$user->get($field);
$isStudent = $role === 'student';
$parts = preg_split('/\s+/', trim((string)$user->name)) ?: [];
$initials = strtoupper(substr($parts[0] ?? '', 0, 1) . substr($parts[1] ?? '', 0, 1));
?>
<style>
    .pf-head { display: flex; align-items: center; gap: 1rem; }
    .pf-avatar {
        width: 3.25rem; height: 3.25rem; border-radius: 50%; flex-shrink: 0;
        display: inline-flex; align-items: center; justify-content: center;
        background: var(--me-lavender); color: var(--me-accent); font-weight: 600; font-size: 1rem;
    }
    .pf-locked { background: var(--me-hover) !important; color: var(--me-muted) !important; }
    .pf-note { font-size: .72rem; color: var(--me-muted); margin-top: -.35rem; margin-bottom: .6rem; }
</style>

<div class="pf-head mb-3">
    <span class="pf-avatar" aria-hidden="true"><?= h($initials) ?></span>
    <div>
        <h1 class="h3 fw-semibold mb-0"><?= h($user->name) ?></h1>
        <p class="text-muted small mb-0"><?= $isStudent ? __('Student account') : __('Counselor account') ?> · <?= h($user->email) ?></p>
    </div>
</div>

<?php if ($saved === 'details') : ?>
    <div class="alert alert-success py-2 small" role="status"><?= __('Your profile has been updated.') ?></div>
<?php elseif ($saved === 'password') : ?>
    <div class="alert alert-success py-2 small" role="status"><?= __('Your password has been changed.') ?></div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="card-soft" aria-labelledby="pf-details-title">
            <h2 class="h6 fw-semibold mb-3" id="pf-details-title"><i class="bi bi-person me-2" aria-hidden="true"></i><?= __('Your details') ?></h2>
            <?= $this->Form->create(null, ['url' => '/profile']) ?>
                <input type="hidden" name="form" value="details">

                <?= $this->element('auth_field', [
                    'name' => 'name', 'label' => __('Full name'),
                    'value' => $value('name'), 'error' => $err('name'), 'autocomplete' => 'name',
                ]) ?>

                <label class="form-label small fw-medium" for="f-email"><?= __('UiTM email address') ?></label>
                <input type="email" id="f-email" class="form-control pf-locked mb-1" value="<?= h($user->email) ?>" readonly>
                <p class="pf-note"><i class="bi bi-lock me-1" aria-hidden="true"></i><?= __('Your email is used to sign in and cannot be changed here.') ?></p>

                <?php if ($isStudent) : ?>
                    <div class="row g-2">
                        <div class="col-7">
                            <label class="form-label small fw-medium" for="f-student_id"><?= __('Student ID') ?></label>
                            <input type="text" id="f-student_id" class="form-control pf-locked mb-2" value="<?= h($user->student_id) ?>" readonly>
                        </div>
                        <div class="col-5">
                            <?php $chosenYear = $value('year_of_study'); ?>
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
                        <div class="col-md-7">
                            <?= $this->element('auth_field', [
                                'name' => 'faculty', 'label' => __('Faculty'),
                                'value' => $value('faculty'), 'error' => $err('faculty'),
                            ]) ?>
                        </div>
                        <div class="col-md-5">
                            <?= $this->element('auth_field', [
                                'name' => 'program', 'label' => __('Program'),
                                'value' => $value('program'), 'error' => $err('program'),
                            ]) ?>
                        </div>
                    </div>
                <?php else : ?>
                    <?= $this->element('auth_field', [
                        'name' => 'specialisation', 'label' => __('Specialisation'),
                        'value' => $value('specialisation'), 'error' => $err('specialisation'),
                    ]) ?>
                <?php endif; ?>

                <button type="submit" class="btn btn-me px-4 mt-2"><?= __('Save changes') ?></button>
            <?= $this->Form->end() ?>
        </section>
    </div>

    <div class="col-lg-5">
        <section class="card-soft" aria-labelledby="pf-password-title">
            <h2 class="h6 fw-semibold mb-3" id="pf-password-title"><i class="bi bi-key me-2" aria-hidden="true"></i><?= __('Change password') ?></h2>
            <?= $this->Form->create(null, ['url' => '/profile']) ?>
                <input type="hidden" name="form" value="password">

                <?= $this->element('auth_field', [
                    'name' => 'current_password', 'label' => __('Current password'), 'type' => 'password',
                    'error' => $passwordErrors['current_password'] ?? null, 'autocomplete' => 'current-password',
                ]) ?>
                <?= $this->element('auth_field', [
                    'name' => 'new_password', 'label' => __('New password'), 'type' => 'password',
                    'error' => $passwordErrors['new_password'] ?? null, 'autocomplete' => 'new-password',
                    'placeholder' => __('At least 8 characters'),
                ]) ?>
                <?= $this->element('auth_field', [
                    'name' => 'new_password_confirm', 'label' => __('Confirm new password'), 'type' => 'password',
                    'error' => $passwordErrors['new_password_confirm'] ?? null, 'autocomplete' => 'new-password',
                ]) ?>

                <button type="submit" class="btn btn-outline-secondary px-4 mt-2"><?= __('Change password') ?></button>
            <?= $this->Form->end() ?>
        </section>
    </div>
</div>
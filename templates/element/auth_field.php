<?php
/**
 * One labelled input with its error message, used by the registration forms.
 *
 * @var \App\View\AppView $this
 * @var string $name Field name, also used for the id.
 * @var string $label Text of the label.
 * @var string|null $type Input type (default "text").
 * @var string|null $value Value to show again after an error (never shown for passwords).
 * @var string|null $error Error message to show under the input.
 * @var string|null $placeholder Hint inside the input.
 * @var string|null $autocomplete Browser autofill hint (default "off").
 */
$type = $type ?? 'text';
$value = $value ?? '';
$error = $error ?? null;
$placeholder = $placeholder ?? '';
$autocomplete = $autocomplete ?? 'off';
$id = 'f-' . $name;
?>
<label class="form-label small fw-medium" for="<?= h($id) ?>"><?= h($label) ?></label>
<input
    type="<?= h($type) ?>"
    id="<?= h($id) ?>"
    name="<?= h($name) ?>"
    class="form-control<?= $error ? ' is-invalid' : ' mb-2' ?>"
    <?php if ($type !== 'password') : ?>value="<?= h($value) ?>"<?php endif; ?>
    placeholder="<?= h($placeholder) ?>"
    autocomplete="<?= h($autocomplete) ?>"
    <?= $error ? 'aria-invalid="true" aria-describedby="' . h($id) . '-error"' : '' ?>
    required>
<?php if ($error) : ?>
    <div class="invalid-feedback mb-2" id="<?= h($id) ?>-error"><?= h($error) ?></div>
<?php endif; ?>
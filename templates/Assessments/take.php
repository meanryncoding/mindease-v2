<?php
/**
 * The wellness self-assessment: 10 short questions.
 *
 * @var \App\View\AppView $this
 * @var list<\Cake\Datasource\EntityInterface> $questions
 * @var array<string, mixed> $old
 * @var string|null $error
 * @var \Cake\Datasource\EntityInterface|null $latest
 * @var bool $ms
 */
$this->assign('title', __('Wellness assessment'));

$scales = [
    'scale_0_3' => [__('Not at all'), __('Several days'), __('More than half the days'), __('Nearly every day')],
    'scale_0_4' => [__('Never'), __('Almost never'), __('Sometimes'), __('Fairly often'), __('Very often')],
];
$parts = [
    'scale_0_3' => [__('Part 1: Mood and worry'), __('Over the last 2 weeks, how often have you been bothered by the following?'), 'emoji-neutral'],
    'scale_0_4' => [__('Part 2: Stress'), __('In the last month, how often have you felt or thought this way?'), 'activity'],
    'dropdown' => [__('Part 3: Support'), __('One last question about the people around you.'), 'people'],
];
$required = 0;
foreach ($questions as $question) {
    if ((string)$question->response_type !== 'dropdown') {
        $required++;
    }
}

$text = function (\Cake\Datasource\EntityInterface $question) use ($ms): string {
    $malay = (string)$question->question_text_ms;

    return h($ms && $malay !== '' ? $malay : (string)$question->question_text);
};
$chosen = function (string $code) use ($old): string {
    $value = $old[$code] ?? '';

    return is_scalar($value) ? (string)$value : '';
};
?>
<style>
    .as-hero {
        position: relative; overflow: hidden; border-radius: 1.1rem; padding: 1.25rem 1.4rem;
        background: linear-gradient(135deg, rgba(111, 76, 168, .14), rgba(111, 76, 168, .04));
        border: 1px solid rgba(111, 76, 168, .18);
    }
    .as-hero::after {
        content: ""; position: absolute; right: -60px; top: -60px; width: 200px; height: 200px;
        border-radius: 50%; background: rgba(111, 76, 168, .08);
    }
    .as-hero-icon {
        width: 2.5rem; height: 2.5rem; border-radius: .8rem; display: inline-flex; align-items: center; justify-content: center;
        background: #5b3f8c; color: #fff; font-size: 1.1rem; flex-shrink: 0;
    }
    .as-chip {
        display: inline-flex; align-items: center; gap: .3rem; padding: .2rem .65rem; border-radius: 999px;
        font-size: .75rem; background: var(--bs-body-bg); border: 1px solid var(--bs-border-color);
    }
    .as-progress {
        position: sticky; top: .75rem; z-index: 5; padding: .55rem 1rem; margin-bottom: 1rem; font-size: .8rem;
        border-radius: 1rem; border: 1px solid var(--bs-border-color); background: var(--bs-body-bg);
        box-shadow: 0 6px 18px rgba(31, 22, 51, .06);
    }
    .as-progress-track { height: .4rem; border-radius: 999px; background: var(--bs-secondary-bg); overflow: hidden; }
    .as-progress-fill { height: 100%; width: 0; border-radius: 999px; background: linear-gradient(90deg, #8a6cc4, #5b3f8c); transition: width .3s ease; }
    .as-part {
        border-radius: 1.25rem; border: 1px solid var(--bs-border-color); background: var(--bs-body-bg);
        padding: 1.1rem 1.25rem; margin-bottom: 1rem;
    }
    .as-part-head { display: flex; gap: .7rem; align-items: center; margin-bottom: .9rem; }
    .as-part-icon {
        width: 2rem; height: 2rem; border-radius: .6rem; display: inline-flex; align-items: center; justify-content: center;
        background: rgba(111, 76, 168, .12); color: #6f4ca8; font-size: .95rem; flex-shrink: 0;
    }
    .as-q { padding: .75rem 0; border-top: 1px dashed var(--bs-border-color); }
    .as-part-head + .as-q { border-top: 0; padding-top: 0; }
    .as-q-title { display: flex; gap: .55rem; align-items: center; font-weight: 600; margin-bottom: .5rem; font-size: .9rem; float: none; width: 100%; }
    .as-num {
        width: 1.4rem; height: 1.4rem; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
        font-size: .7rem; font-weight: 600; background: var(--bs-secondary-bg); color: var(--bs-secondary-color); flex-shrink: 0;
        transition: background .2s, color .2s;
    }
    .as-q.is-done .as-num { background: #5b3f8c; color: #fff; }
    .as-options { display: grid; gap: .4rem; grid-template-columns: repeat(var(--cols), minmax(0, 1fr)); padding-left: 1.95rem; }
    .as-options .btn {
        border-radius: .6rem; padding: .35rem .4rem; font-size: .78rem; line-height: 1.2; height: 100%;
        display: flex; align-items: center; justify-content: center; text-align: center; min-height: 2.1rem;
        border: 1px solid var(--bs-border-color); color: var(--bs-body-color); background: var(--bs-body-bg);
        transition: all .15s ease;
    }
    .as-options .btn:hover { border-color: #8a6cc4; background: rgba(111, 76, 168, .06); }
    .as-options .btn-check:checked + .btn {
        background: #5b3f8c; border-color: #5b3f8c; color: #fff; box-shadow: 0 3px 8px rgba(91, 63, 140, .22);
    }
    .as-options .btn-check:focus-visible + .btn { outline: 3px solid rgba(111, 76, 168, .35); outline-offset: 2px; }
    .as-select { margin-left: 1.95rem; max-width: 22rem; border-radius: .6rem; font-size: .85rem; }
    .as-help {
        border-radius: .9rem; padding: .75rem 1rem; display: flex; gap: .7rem; align-items: flex-start;
        background: rgba(25, 135, 84, .08); border: 1px solid rgba(25, 135, 84, .2);
    }
    .as-last {
        display: flex; align-items: center; justify-content: space-between; gap: 1rem; text-decoration: none;
        border-radius: .9rem; padding: .65rem 1rem; border: 1px solid var(--bs-border-color); color: inherit; font-size: .85rem;
        background: var(--bs-body-bg);
    }
    .as-last:hover { border-color: #8a6cc4; color: inherit; }
    .as-back {
        border: 1px solid var(--bs-border-color); background: var(--bs-body-bg); color: #5b3f8c; font-weight: 500;
        font-size: .8rem; padding: .35rem .9rem; border-radius: .6rem;
    }
    .as-back:hover { border-color: #8a6cc4; background: rgba(111, 76, 168, .06); color: #5b3f8c; }
    @media (max-width: 767.98px) {
        .as-options { grid-template-columns: repeat(2, minmax(0, 1fr)); padding-left: 0; }
        .as-select { margin-left: 0; }
        .as-hero, .as-part { padding: 1rem; }
    }
</style>

<div class="row justify-content-center">
    <div class="col-xl-9">
        <section class="as-hero mb-3">
            <div class="d-flex gap-3 align-items-start position-relative" style="z-index: 1;">
                <span class="as-hero-icon"><i class="bi bi-clipboard2-pulse" aria-hidden="true"></i></span>
                <div>
                    <h1 class="h4 fw-semibold mb-1"><?= __('Wellness assessment') ?></h1>
                    <p class="text-muted small mb-2"><?= __('10 short questions, about 2 minutes. There are no right or wrong answers. This is a self-check, not a diagnosis.') ?></p>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="as-chip"><i class="bi bi-list-check" aria-hidden="true"></i><?= __('10 questions') ?></span>
                        <span class="as-chip"><i class="bi bi-clock" aria-hidden="true"></i><?= __('About 2 minutes') ?></span>
                        <span class="as-chip"><i class="bi bi-lock" aria-hidden="true"></i><?= __('Only you see your result') ?></span>
                    </div>
                </div>
            </div>
        </section>

        <?php if ($latest) : ?>
            <a class="as-last mb-3" href="<?= h($this->Url->build('/student/assessment/' . (int)$latest->id)) ?>">
                <span class="d-flex align-items-center gap-3">
                    <i class="bi bi-clock-history text-muted" aria-hidden="true"></i>
                    <span>
                        <strong class="d-block"><?= __('Your last result') ?></strong>
                        <span class="small text-muted"><?= $latest->created ? h($latest->created->i18nFormat('dd MMM y')) : '' ?></span>
                    </span>
                </span>
                <span class="small fw-semibold"><?= __('View') ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
            </a>
        <?php endif; ?>

        <?php if ($error) : ?>
            <div class="alert alert-danger small py-2" role="alert"><?= h($error) ?></div>
        <?php endif; ?>

        <?= $this->Form->create(null, ['url' => '/student/assessment', 'id' => 'assessmentForm']) ?>

        <div class="as-progress">
            <div class="d-flex justify-content-between small mb-1">
                <span class="fw-semibold"><?= __('Your progress') ?></span>
                <span class="text-muted"><span id="asDone">0</span> / <?= $required ?></span>
            </div>
            <div class="as-progress-track"><div class="as-progress-fill" id="asFill"></div></div>
        </div>

        <?php
        $part = '';
        $number = 0;
        foreach ($questions as $question) :
            $code = (string)$question->question_code;
            $type = (string)$question->response_type;
            $number++;
            ?>
            <?php if ($type !== $part) : ?>
                <?php if ($part !== '') : ?>
                    </section>
                <?php endif; ?>
                <?php $part = $type; ?>
                <section class="as-part">
                    <div class="as-part-head">
                        <span class="as-part-icon"><i class="bi bi-<?= h($parts[$type][2] ?? 'circle') ?>" aria-hidden="true"></i></span>
                        <div>
                            <h2 class="h6 fw-semibold mb-0"><?= h($parts[$type][0] ?? '') ?></h2>
                            <p class="text-muted small mb-0"><?= h($parts[$type][1] ?? '') ?></p>
                        </div>
                    </div>
            <?php endif; ?>

            <?php if ($type === 'dropdown') : ?>
                <?php $options = json_decode((string)$question->options, true) ?: []; ?>
                <div class="as-q">
                    <label class="as-q-title" for="q-<?= h($code) ?>">
                        <span class="as-num"><?= $number ?></span>
                        <span><?= $text($question) ?> <span class="text-muted small fw-normal">(<?= __('optional') ?>)</span></span>
                    </label>
                    <select class="form-select as-select" name="answers[<?= h($code) ?>]" id="q-<?= h($code) ?>">
                        <option value=""><?= __('Choose an answer') ?></option>
                        <?php foreach ($options as $option) : ?>
                            <option value="<?= h($option['value']) ?>"<?= $chosen($code) === $option['value'] ? ' selected' : '' ?>>
                                <?= h($ms ? $option['ms'] : $option['en']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php else : ?>
                <div class="as-q" data-required>
                <fieldset class="m-0 p-0 border-0">
                    <legend class="as-q-title">
                        <span class="as-num"><?= $number ?></span>
                        <span><?= $text($question) ?></span>
                    </legend>
                    <div class="as-options" style="--cols: <?= count($scales[$type]) ?>;">
                        <?php foreach ($scales[$type] as $value => $label) : ?>
                            <?php $id = 'q-' . $code . '-' . $value; ?>
                            <input type="radio" class="btn-check" name="answers[<?= h($code) ?>]" id="<?= h($id) ?>"
                                value="<?= $value ?>" autocomplete="off" required<?= $chosen($code) === (string)$value ? ' checked' : '' ?>>
                            <label class="btn" for="<?= h($id) ?>"><?= h($label) ?></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($part !== '') : ?>
            </section>
        <?php endif; ?>

        <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
            <button type="submit" class="btn btn-me px-4"><?= __('See my result') ?> <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></button>
            <a href="<?= h($this->Url->build('/student/dashboard')) ?>" class="btn as-back"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i><?= __('Back to dashboard') ?></a>
        </div>
        <?= $this->Form->end() ?>

        <aside class="as-help mb-4">
            <i class="bi bi-telephone text-success" aria-hidden="true"></i>
            <p class="small mb-0"><?= __('Need to talk to someone right now? In an emergency call 999. You can also call Befrienders KL at 03-7627 2929 (24 hours).') ?></p>
        </aside>
    </div>
</div>

<script>
(function () {
    var form = document.getElementById('assessmentForm');
    if (!form) { return; }
    var groups = form.querySelectorAll('.as-q[data-required]');
    var done = document.getElementById('asDone');
    var fill = document.getElementById('asFill');
    function update() {
        var count = 0;
        groups.forEach(function (group) {
            var answered = group.querySelector('input:checked') !== null;
            group.classList.toggle('is-done', answered);
            if (answered) { count++; }
        });
        done.textContent = count;
        fill.style.width = (groups.length ? Math.round(count / groups.length * 100) : 0) + '%';
    }
    form.addEventListener('change', update);
    update();
})();
</script>
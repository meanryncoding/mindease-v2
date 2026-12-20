<?php
/**
 * Results & progress: every assessment the student has taken, newest first.
 *
 * @var \App\View\AppView $this
 * @var list<\Cake\Datasource\EntityInterface> $assessments
 */
$this->assign('title', __('Results & progress'));

$labels = [
    'normal' => __('Normal'), 'low' => __('Low'), 'mild' => __('Mild'),
    'moderate' => __('Moderate'), 'severe' => __('Severe'), 'high' => __('High'), 'crisis' => __('High'),
];
$tones = [
    'normal' => '#2e8b62', 'low' => '#2e8b62', 'mild' => '#3b7fb8',
    'moderate' => '#b7791f', 'severe' => '#c0434c', 'high' => '#c0434c', 'crisis' => '#c0434c',
];
$label = fn (string $key): string => $labels[$key] ?? ucfirst($key);
// Same wellbeing score as the dashboard chart (0 to 100, higher = more positive).
$wellbeing = fn ($a): int => (int)round(100 * (1 - ((int)$a->emotional_score / 12 + (int)$a->stress_score / 16) / 2));
?>
<style>
    .rp-pill { display: inline-block; padding: .1rem .55rem; border-radius: 999px; font-size: .7rem; font-weight: 600; }
    .rp-row { display: grid; grid-template-columns: 9rem 8rem 7rem 7rem 7rem 1fr; align-items: center; gap: .75rem; }
    .rp-score { font-weight: 600; }
    .rp-head { font-size: .7rem; text-transform: uppercase; letter-spacing: .04em; color: var(--me-muted); padding: 0 1rem .35rem; }
    @media (max-width: 767.98px) {
        .rp-row { grid-template-columns: 1fr auto; }
        .rp-hide-sm { display: none; }
    }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
    <div>
        <h1 class="h3 fw-semibold mb-1"><?= __('Results & progress') ?></h1>
        <p class="text-muted small mb-0"><?= __('Every wellness assessment you have taken. Only you can see this page.') ?></p>
    </div>
    <a href="<?= h($this->Url->build('/student/assessment')) ?>" class="btn btn-me px-3"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i><?= __('Take a check-in') ?></a>
</div>

<?php if ($assessments === []) : ?>
    <section class="card-soft text-center py-5">
        <i class="bi bi-graph-up fs-2 text-muted" aria-hidden="true"></i>
        <p class="fw-semibold mt-2 mb-1"><?= __('No check-ins yet') ?></p>
        <p class="small text-muted mb-3"><?= __('Take your first wellness assessment to start seeing how you are doing over time.') ?></p>
        <a href="<?= h($this->Url->build('/student/assessment')) ?>" class="btn btn-me btn-sm px-3"><?= __('Take a check-in') ?></a>
    </section>
<?php else : ?>
    <div class="rp-row rp-head rp-hide-sm" aria-hidden="true">
        <span><?= __('Date') ?></span>
        <span><?= __('Overall level') ?></span>
        <span><?= __('Mood and worry') ?></span>
        <span><?= __('Stress') ?></span>
        <span><?= __('Wellbeing') ?></span>
        <span></span>
    </div>
    <ul class="list-unstyled d-grid gap-2 mb-3">
        <?php foreach ($assessments as $a) : ?>
            <?php $risk = (string)$a->risk_level; $colour = $tones[$risk] ?? '#68766F'; ?>
            <li>
                <a class="session-row rp-row" href="<?= h($this->Url->build('/student/assessment/' . (int)$a->id)) ?>">
                    <span>
                        <span class="fw-semibold d-block"><?= $a->created ? h($a->created->i18nFormat('d MMM y')) : '' ?></span>
                        <span class="small text-muted"><?= $a->created ? h($a->created->i18nFormat('h:mm a')) : '' ?></span>
                    </span>
                    <span class="rp-hide-sm">
                        <span class="rp-pill" style="color: <?= h($colour) ?>; background: <?= h($colour) ?>1f;"><?= h($label($risk)) ?></span>
                    </span>
                    <span class="rp-hide-sm small"><span class="rp-score"><?= (int)$a->emotional_score ?></span> / 12</span>
                    <span class="rp-hide-sm small"><span class="rp-score"><?= (int)$a->stress_score ?></span> / 16</span>
                    <span class="rp-hide-sm small"><span class="rp-score"><?= $wellbeing($a) ?></span> / 100</span>
                    <span class="small fw-semibold text-nowrap text-end"><?= __('View') ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="small text-muted"><i class="bi bi-info-circle me-1" aria-hidden="true"></i><?= __('Wellbeing is 100 minus the average of your mood and worry score and your stress score, so a higher number is more positive. It is a self-check, not a diagnosis.') ?></p>
<?php endif; ?>
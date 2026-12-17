<?php
/**
 * One wellness assessment result, for the student who took it.
 *
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\EntityInterface $assessment
 */
$this->assign('title', __('Your result'));

$risk = (string)$assessment->risk_level;
$emotionalBand = (string)$assessment->emotional_band;
$stressBand = (string)$assessment->stress_band;
$emotional = (int)$assessment->emotional_score;
$stress = (int)$assessment->stress_score;
$crisis = (bool)$assessment->crisis_flag;
$support = (string)$assessment->support_answer;

$labels = [
    'normal' => __('Normal'),
    'low' => __('Low'),
    'mild' => __('Mild'),
    'moderate' => __('Moderate'),
    'severe' => __('Severe'),
    'high' => __('High'),
    'crisis' => __('High'),
];
// Soft colours per level: [main colour, light background]
$tones = [
    'normal' => ['#2e9e6b', 'rgba(46, 158, 107, .12)'],
    'low' => ['#2e9e6b', 'rgba(46, 158, 107, .12)'],
    'mild' => ['#3b82c4', 'rgba(59, 130, 196, .12)'],
    'moderate' => ['#d98a1c', 'rgba(217, 138, 28, .14)'],
    'severe' => ['#d0464f', 'rgba(208, 70, 79, .12)'],
    'high' => ['#d0464f', 'rgba(208, 70, 79, .12)'],
    'crisis' => ['#d0464f', 'rgba(208, 70, 79, .12)'],
];
$icons = [
    'low' => 'sun',
    'mild' => 'cloud-sun',
    'moderate' => 'cloud',
    'high' => 'cloud-rain',
    'crisis' => 'cloud-rain',
];
$label = fn (string $key): string => $labels[$key] ?? ucfirst($key);
$tone = fn (string $key): array => $tones[$key] ?? ['#6c757d', 'rgba(108, 117, 125, .12)'];
$percent = fn (float $score, int $max): float => min(100, max(0, round($score / $max * 100, 1)));

$advice = [
    'low' => __('Things look steady right now. Keep doing what helps you, and come back to check in whenever you like.'),
    'mild' => __('You show some signs of strain. Small steps such as rest, short breaks and talking to someone you trust can help. A counselor is also here if you want support.'),
    'moderate' => __('Your answers suggest you are carrying a lot. We encourage you to talk to a counselor.'),
    'high' => __('Your answers suggest you are going through a hard time. We strongly encourage you to talk to a counselor soon.'),
];

// Bands on each scale, as [key, upper limit]: used to draw the coloured scale under each score.
$scales = [
    'emotional' => [12, [['normal', 2.5], ['mild', 5.5], ['moderate', 8.5], ['severe', 12]]],
    'stress' => [16, [['low', 5.5], ['moderate', 10.5], ['high', 16]]],
];
$scaleBar = function (string $name, int $score, string $band) use ($scales, $tone, $label, $percent): string {
    [$max, $bands] = $scales[$name];
    $html = '<div class="rs-scale" aria-hidden="true">';
    $from = 0.0;
    foreach ($bands as [$key, $to]) {
        $width = $percent($to - $from, $max);
        $active = $key === $band ? ' is-active' : '';
        $html .= '<span class="rs-seg' . $active . '" style="width:' . $width . '%;background:' . $tone($key)[0] . '"></span>';
        $from = $to;
    }
    $html .= '<span class="rs-marker" style="left:' . $percent($score, $max) . '%"></span></div>';
    $html .= '<div class="rs-legend" aria-hidden="true">';
    $from = 0.0;
    foreach ($bands as [$key, $to]) {
        $html .= '<span style="width:' . $percent($to - $from, $max) . '%">' . h($label($key)) . '</span>';
        $from = $to;
    }

    return $html . '</div>';
};

[$riskColour, $riskSoft] = $tone($risk);
?>
<style>
    .rs-hero {
        border-radius: 1.1rem; padding: 1.25rem 1.4rem; border: 1px solid var(--bs-border-color);
        background: linear-gradient(135deg, var(--rs-soft), transparent 70%), var(--bs-body-bg);
    }
    .rs-level-icon {
        width: 3rem; height: 3rem; border-radius: .9rem; display: inline-flex; align-items: center; justify-content: center;
        font-size: 1.4rem; color: #fff; background: var(--rs-colour); flex-shrink: 0;
        box-shadow: 0 8px 20px var(--rs-soft);
    }
    .rs-pill {
        display: inline-block; padding: .15rem .65rem; border-radius: 999px; font-weight: 600; font-size: .75rem;
        color: var(--rs-colour); background: var(--rs-soft);
    }
    .rs-card {
        border-radius: 1.1rem; padding: 1.1rem 1.25rem; border: 1px solid var(--bs-border-color); background: var(--bs-body-bg); height: 100%;
    }
    .rs-score { font-size: 1.75rem; font-weight: 700; line-height: 1; }
    .rs-score small { font-size: .85rem; font-weight: 500; color: var(--bs-secondary-color); }
    .rs-scale { position: relative; display: flex; gap: 3px; height: .5rem; margin: 1rem 0 .35rem; }
    .rs-seg { height: 100%; border-radius: 999px; opacity: .25; }
    .rs-seg.is-active { opacity: 1; }
    .rs-marker {
        position: absolute; top: 50%; width: .95rem; height: .95rem; border-radius: 50%; transform: translate(-50%, -50%);
        background: var(--bs-body-bg); border: 3px solid var(--bs-emphasis-color); box-shadow: 0 2px 6px rgba(0, 0, 0, .2);
    }
    .rs-legend { display: flex; gap: 3px; font-size: .7rem; color: var(--bs-secondary-color); }
    .rs-legend span { text-align: center; }
    .rs-sub { display: flex; gap: 1.25rem; margin-top: .75rem; padding-top: .75rem; border-top: 1px dashed var(--bs-border-color); }
    .rs-next {
        display: flex; gap: .85rem; align-items: center; height: 100%; text-decoration: none; color: inherit;
        border-radius: .9rem; padding: .75rem .9rem; border: 1px solid var(--bs-border-color); background: var(--bs-body-bg);
        font-size: .85rem; transition: all .15s ease;
    }
    .rs-next:hover { border-color: #8a6cc4; color: inherit; transform: translateY(-2px); box-shadow: 0 6px 16px rgba(91, 63, 140, .12); }
    .rs-next.is-main { background: #5b3f8c; border-color: #5b3f8c; color: #fff; }
    .rs-next.is-main:hover { color: #fff; }
    .rs-next-icon {
        width: 2rem; height: 2rem; border-radius: .6rem; display: inline-flex; align-items: center; justify-content: center;
        background: rgba(111, 76, 168, .12); color: #6f4ca8; font-size: .95rem; flex-shrink: 0;
    }
    .rs-next.is-main .rs-next-icon { background: rgba(255, 255, 255, .18); color: #fff; }
    .rs-crisis { border-radius: 1.1rem; padding: 1.1rem 1.25rem; background: rgba(208, 70, 79, .08); border: 1px solid rgba(208, 70, 79, .3); }
    .rs-lines { display: grid; gap: .5rem; grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .rs-line { border-radius: .8rem; padding: .6rem .85rem; background: var(--bs-body-bg); border: 1px solid rgba(208, 70, 79, .2); font-size: .8rem; }
    @media (max-width: 767.98px) {
        .rs-hero, .rs-card, .rs-crisis { padding: 1rem; }
        .rs-lines { grid-template-columns: 1fr; }
    }
</style>

<div class="row justify-content-center">
    <div class="col-xl-9">
        <div class="mb-3">
            <h1 class="h4 fw-semibold mb-1"><?= __('Your result') ?></h1>
            <p class="text-muted small mb-0">
                <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                <?= $assessment->created ? h($assessment->created->i18nFormat('EEE, dd MMM y · h:mm a')) : '' ?>
            </p>
        </div>

        <?php if ($crisis) : ?>
            <section class="rs-crisis mb-3" role="alert" aria-labelledby="crisis-title">
                <div class="d-flex gap-3 align-items-start mb-3">
                    <i class="bi bi-heart-pulse fs-5 text-danger" aria-hidden="true"></i>
                    <div>
                        <h2 class="h6 fw-semibold mb-1" id="crisis-title"><?= __('You are not alone') ?></h2>
                        <p class="small mb-0"><?= __('You said you have had thoughts of hurting yourself or of being better off gone. Thank you for being honest. Help is available right now, and you do not have to face this alone.') ?></p>
                    </div>
                </div>
                <div class="rs-lines">
                    <div class="rs-line"><i class="bi bi-telephone me-2" aria-hidden="true"></i><?= __('Emergency: call 999') ?></div>
                    <div class="rs-line"><i class="bi bi-telephone me-2" aria-hidden="true"></i><?= __('Befrienders KL: 03-7627 2929 (24 hours)') ?></div>
                    <div class="rs-line"><i class="bi bi-telephone me-2" aria-hidden="true"></i><?= __('Talian Kasih: 15999 (24 hours)') ?></div>
                    <div class="rs-line"><i class="bi bi-telephone me-2" aria-hidden="true"></i><?= __('Talian HEAL: 15555 (8 am to midnight, daily)') ?></div>
                </div>
            </section>
        <?php endif; ?>

        <section class="rs-hero mb-3" style="--rs-colour: <?= h($riskColour) ?>; --rs-soft: <?= h($riskSoft) ?>;" aria-labelledby="overall-title">
            <div class="d-flex flex-wrap gap-3 align-items-center">
                <span class="rs-level-icon"><i class="bi bi-<?= h($icons[$risk] ?? 'cloud') ?>" aria-hidden="true"></i></span>
                <div style="flex: 1 1 16rem;">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h2 class="h6 fw-semibold mb-0" id="overall-title"><?= __('Overall level') ?></h2>
                        <span class="rs-pill"><?= h($label($risk)) ?></span>
                    </div>
                    <p class="small mb-0"><?= h($advice[$risk] ?? $advice['high']) ?></p>
                    <?php if ($support === 'rarely' || $support === 'alone') : ?>
                        <p class="small text-muted mt-2 mb-0"><i class="bi bi-people me-1" aria-hidden="true"></i><?= __('You said you do not often have someone to talk to when you feel down. A counselor can be that person.') ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <section class="rs-card" aria-labelledby="mood-title">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <h2 class="h6 fw-semibold mb-0" id="mood-title"><i class="bi bi-emoji-neutral me-2" aria-hidden="true"></i><?= __('Mood and worry') ?></h2>
                        <span class="rs-pill" style="--rs-colour: <?= h($tone($emotionalBand)[0]) ?>; --rs-soft: <?= h($tone($emotionalBand)[1]) ?>;"><?= h($label($emotionalBand)) ?></span>
                    </div>
                    <div class="rs-score mt-3"><?= $emotional ?> <small>/ 12</small></div>
                    <?= $scaleBar('emotional', $emotional, $emotionalBand) ?>
                    <div class="rs-sub small">
                        <span><span class="text-muted"><?= __('Low mood') ?></span> <strong><?= (int)$assessment->depression_score ?></strong> / 6</span>
                        <span><span class="text-muted"><?= __('Worry') ?></span> <strong><?= (int)$assessment->anxiety_score ?></strong> / 6</span>
                    </div>
                </section>
            </div>
            <div class="col-md-6">
                <section class="rs-card" aria-labelledby="stress-title">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <h2 class="h6 fw-semibold mb-0" id="stress-title"><i class="bi bi-activity me-2" aria-hidden="true"></i><?= __('Stress') ?></h2>
                        <span class="rs-pill" style="--rs-colour: <?= h($tone($stressBand)[0]) ?>; --rs-soft: <?= h($tone($stressBand)[1]) ?>;"><?= h($label($stressBand)) ?></span>
                    </div>
                    <div class="rs-score mt-3"><?= $stress ?> <small>/ 16</small></div>
                    <?= $scaleBar('stress', $stress, $stressBand) ?>
                </section>
            </div>
        </div>

        <h2 class="h6 fw-semibold mb-2"><?= __('What you can do next') ?></h2>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <a class="rs-next is-main" href="<?= h($this->Url->build('/student/book')) ?>">
                    <span class="rs-next-icon"><i class="bi bi-calendar-plus" aria-hidden="true"></i></span>
                    <span><strong class="d-block"><?= __('Book a session') ?></strong><span class="small opacity-75"><?= __('Talk to a PPK counselor') ?></span></span>
                </a>
            </div>
            <div class="col-md-4">
                <a class="rs-next" href="<?= h($this->Url->build('/student/assessment')) ?>">
                    <span class="rs-next-icon"><i class="bi bi-arrow-repeat" aria-hidden="true"></i></span>
                    <span><strong class="d-block"><?= __('Take the assessment again') ?></strong><span class="small text-muted"><?= __('See how things change') ?></span></span>
                </a>
            </div>
            <div class="col-md-4">
                <a class="rs-next" href="<?= h($this->Url->build('/student/dashboard')) ?>">
                    <span class="rs-next-icon"><i class="bi bi-grid" aria-hidden="true"></i></span>
                    <span><strong class="d-block"><?= __('Back to dashboard') ?></strong><span class="small text-muted"><?= __('Your sessions and updates') ?></span></span>
                </a>
            </div>
        </div>

        <p class="small text-muted"><i class="bi bi-info-circle me-1" aria-hidden="true"></i><?= __('This is a self-check based on adapted questionnaires. It is not a diagnosis. Only a trained professional can tell you more.') ?></p>
    </div>
</div>
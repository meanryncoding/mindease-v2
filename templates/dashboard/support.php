<?php
/**
 * Support resources: helplines, PPK support and privacy.
 *
 * @var \App\View\AppView $this
 */
$this->assign('title', __('Support resources'));

$lines = [
    [__('Befrienders Kuala Lumpur'), '03-7627 2929', '0376272929', __('Emotional support, 24 hours')],
    [__('Talian Kasih'), '15999', '15999', __('Support line, 24 hours')],
    [__('Talian HEAL'), '15555', '15555', __('Mental health support, 8 am to midnight daily')],
];
?>
<style>
    .sp-emergency {
        display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;
        border-radius: .9rem; padding: 1rem 1.15rem; background: rgba(192, 67, 76, .07); border: 1px solid rgba(192, 67, 76, .25);
    }
    .sp-emergency > div .bi { color: #c0434c; }
    .sp-line { display: flex; align-items: center; gap: .8rem; }
    .sp-icon {
        width: 2.2rem; height: 2.2rem; border-radius: .6rem; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center;
        background: var(--me-lavender); color: var(--me-accent);
    }
    .sp-number { font-weight: 600; font-size: 1.05rem; color: var(--me-ink); text-decoration: none; }
    .sp-list li { display: flex; gap: .6rem; margin-bottom: .55rem; }
    .sp-list .bi { color: var(--me-accent); }
</style>

<div class="mb-3">
    <h1 class="h3 fw-semibold mb-1"><?= __('Support resources') ?></h1>
    <p class="text-muted small mb-0"><?= __('Help is available. You do not have to go through things alone.') ?></p>
</div>

<section class="sp-emergency mb-3" aria-labelledby="sp-emergency-title">
    <div class="d-flex gap-3 align-items-center">
        <i class="bi bi-exclamation-octagon fs-4" aria-hidden="true"></i>
        <div>
            <h2 class="h6 fw-semibold mb-0" id="sp-emergency-title"><?= __('In danger or thinking of ending your life?') ?></h2>
            <p class="small mb-0"><?= __('Call emergency services now, or go to the nearest hospital emergency department.') ?></p>
        </div>
    </div>
    <a href="tel:999" class="btn btn-danger btn-sm px-3"><i class="bi bi-telephone me-1" aria-hidden="true"></i><?= __('Call 999') ?></a>
</section>

<div class="row g-3 mb-3">
    <?php foreach ($lines as [$name, $display, $dial, $note]) : ?>
        <div class="col-md-4">
            <section class="card-soft">
                <div class="sp-line mb-2">
                    <span class="sp-icon"><i class="bi bi-telephone" aria-hidden="true"></i></span>
                    <h2 class="h6 fw-semibold mb-0"><?= h($name) ?></h2>
                </div>
                <a class="sp-number" href="tel:<?= h($dial) ?>"><?= h($display) ?></a>
                <p class="small text-muted mb-0"><?= h($note) ?></p>
            </section>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <section class="card-soft" aria-labelledby="sp-ppk-title">
            <div class="sp-line mb-2">
                <span class="sp-icon"><i class="bi bi-person-heart" aria-hidden="true"></i></span>
                <h2 class="h6 fw-semibold mb-0" id="sp-ppk-title"><?= __('Talk to a PPK counselor') ?></h2>
            </div>
            <p class="small text-muted"><?= __('UiTM counselors can talk with you about stress, studies, relationships or anything that is weighing on you. Sessions are confidential.') ?></p>
            <a href="<?= h($this->Url->build('/student/book')) ?>" class="btn btn-me btn-sm px-3"><?= __('Book a session') ?></a>
        </section>
    </div>
    <div class="col-lg-6">
        <section class="card-soft card-calm" aria-labelledby="sp-self-title">
            <div class="sp-line mb-2">
                <span class="sp-icon" style="background: rgba(255,255,255,.6);"><i class="bi bi-wind" aria-hidden="true"></i></span>
                <h2 class="h6 fw-semibold mb-0" id="sp-self-title"><?= __('Small things that can help today') ?></h2>
            </div>
            <ul class="list-unstyled small sp-list mb-2">
                <li><i class="bi bi-check2" aria-hidden="true"></i><?= __('Take a two-minute breathing break.') ?></li>
                <li><i class="bi bi-check2" aria-hidden="true"></i><?= __('Message or call someone you trust.') ?></li>
                <li><i class="bi bi-check2" aria-hidden="true"></i><?= __('Step outside, drink some water and rest your eyes.') ?></li>
            </ul>
            <a href="<?= h($this->Url->build('/student/breathing')) ?>" class="fw-medium text-decoration-none small link-green"><?= __('Start breathing exercise') ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </section>
    </div>
    <div class="col-12">
        <section class="card-soft" id="privacy" aria-labelledby="sp-privacy-title">
            <div class="sp-line mb-2">
                <span class="sp-icon"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
                <h2 class="h6 fw-semibold mb-0" id="sp-privacy-title"><?= __('Privacy and confidentiality') ?></h2>
            </div>
            <ul class="list-unstyled small sp-list mb-0">
                <li><i class="bi bi-dot" aria-hidden="true"></i><?= __('Your assessment answers and results are seen only by you.') ?></li>
                <li><i class="bi bi-dot" aria-hidden="true"></i><?= __('When you book a session, only your counselor sees your booking details.') ?></li>
                <li><i class="bi bi-dot" aria-hidden="true"></i><?= __('Your password is stored securely and is never shown to anyone.') ?></li>
            </ul>
        </section>
    </div>
</div>
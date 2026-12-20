<?php
/**
 * The purple brand panel on the right of the sign-in and registration pages.
 *
 * @var \App\View\AppView $this
 */

// Image file names inside webroot/img (change here if an extension differs)
$smallLogo = 'mindease-logo.gif';
$uitmLogo = 'uitm-logo2.png';
$partnerLine = __('An Institutional Partner');

// Floating light dots: [left %, size px, start offset s, duration s]
$dots = [[12, 6, 0, 11], [28, 4, 3, 14], [46, 7, 6, 12], [63, 4, 2, 15], [78, 6, 8, 10], [90, 5, 4, 13], [8, 4, 9, 16]];
?>
<section class="auth-side auth-brand-side">
    <div class="brand-glow brand-glow-top" aria-hidden="true"></div>
    <div class="brand-glow brand-glow-low" aria-hidden="true"></div>
    <div class="brand-glow brand-glow-lotus" aria-hidden="true"></div>

    <div class="brand-dots" aria-hidden="true">
        <?php foreach ($dots as [$x, $size, $delay, $duration]) : ?>
            <span class="brand-dot" style="--x: <?= $x ?>%; --size: <?= $size ?>px; --delay: -<?= $delay ?>s; --dur: <?= $duration ?>s;"></span>
        <?php endforeach; ?>
    </div>

    <svg class="brand-wave wave-back" viewBox="0 0 1200 180" preserveAspectRatio="none" aria-hidden="true">
        <defs>
            <linearGradient id="waveGrad" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#c9a4f2" stop-opacity=".38"/>
                <stop offset="1" stop-color="#c9a4f2" stop-opacity=".04"/>
            </linearGradient>
        </defs>
        <path d="M0 100 Q150 40 300 100 T600 100 T900 100 T1200 100 L1200 180 L0 180 Z" fill="url(#waveGrad)"/>
        <path d="M0 100 Q150 40 300 100 T600 100 T900 100 T1200 100" fill="none" stroke="rgba(255,255,255,.22)" stroke-width="1.2"/>
    </svg>
    <svg class="brand-wave wave-front" viewBox="0 0 1200 180" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 125 Q150 85 300 125 T600 125 T900 125 T1200 125 L1200 180 L0 180 Z" fill="url(#waveGrad)"/>
    </svg>

    <div class="brand-top">
        <div class="brand-lockup">
            <?= $this->Html->image($smallLogo, ['alt' => 'MindEase logo', 'class' => 'mindease-logo']) ?>
            <span class="brand-name">MindEase</span>
        </div>
        <div class="uitm-pill">
            <?= $this->Html->image($uitmLogo, ['alt' => 'Universiti Teknologi MARA', 'class' => 'uitm-logo']) ?>
            <span class="uitm-divider"></span>
            <span class="uitm-text"><?= h($partnerLine) ?><br>Universiti Teknologi MARA (UiTM)</span>
        </div>
    </div>

    <div class="brand-hero">
        <h2 class="brand-title"><?= __('Your Wellbeing') ?> <span class="brand-accent"><?= __('Matters.') ?></span></h2>
        <p class="brand-lead"><?= __('A little space to check in, find your balance, and connect with someone who cares.') ?></p>

        <ul class="brand-points">
            <li><i class="bi bi-clipboard2-pulse" aria-hidden="true"></i><?= __('A 2-minute wellness self-check') ?></li>
            <li><i class="bi bi-calendar-heart" aria-hidden="true"></i><?= __('Book a session with a PPK counselor') ?></li>
            <li><i class="bi bi-translate" aria-hidden="true"></i><?= __('Available in English and Bahasa Melayu') ?></li>
        </ul>
    </div>

    <div class="brand-foot small">
        <div class="mb-1 fw-semibold"><i class="bi bi-shield-check me-2"></i><?= __('A private space. A kinder starting point.') ?></div>
        <div class="brand-note"><?= __('A self-check for UiTM students. Results are not a clinical diagnosis.') ?></div>
    </div>
</section>
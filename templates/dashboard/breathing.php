<?php
/**
 * A two-minute guided breathing exercise.
 * Breathe in for 4 seconds, hold for 4, breathe out for 6.
 *
 * @var \App\View\AppView $this
 */
$this->assign('title', __('Breathing exercise'));
$words = [
    'in' => __('Breathe in'),
    'hold' => __('Hold'),
    'out' => __('Breathe out'),
    'ready' => __('Ready when you are'),
    'done' => __('Well done. Notice how you feel now.'),
];
?>
<style>
    .br-wrap { max-width: 34rem; margin: 0 auto; text-align: center; }
    .br-stage { position: relative; width: 15rem; height: 15rem; margin: 1.5rem auto; display: flex; align-items: center; justify-content: center; }
    .br-ring { position: absolute; inset: 0; border-radius: 50%; border: 2px dashed var(--me-lavender-strong); }
    .br-circle {
        width: 7rem; height: 7rem; border-radius: 50%;
        background: radial-gradient(circle at 35% 30%, #a9c7b9, #537568);
        box-shadow: 0 10px 30px rgba(83, 117, 104, .3);
        transform: scale(1); transition: transform 4s ease-in-out;
    }
    .br-word { position: absolute; color: #fff; font-weight: 600; font-size: .95rem; pointer-events: none; }
    .br-time { font-variant-numeric: tabular-nums; }
</style>

<div class="br-wrap">
    <h1 class="h3 fw-semibold mb-1"><?= __('Take a gentle pause') ?></h1>
    <p class="text-muted small mb-0"><?= __('Follow the circle for two minutes: breathe in for 4 seconds, hold for 4, breathe out for 6.') ?></p>

    <div class="br-stage" aria-hidden="true">
        <span class="br-ring"></span>
        <span class="br-circle" id="brCircle"></span>
        <span class="br-word" id="brWord"></span>
    </div>

    <p class="fw-semibold mb-1" id="brStatus" aria-live="polite"><?= h($words['ready']) ?></p>
    <p class="small text-muted br-time mb-3" id="brTime">2:00</p>

    <div class="d-flex justify-content-center gap-2">
        <button type="button" class="btn btn-me px-4" id="brStart"><i class="bi bi-play-fill me-1" aria-hidden="true"></i><?= __('Start') ?></button>
        <button type="button" class="btn btn-outline-secondary px-3" id="brStop" hidden><?= __('Stop') ?></button>
    </div>

    <p class="small text-muted mt-4 mb-0">
        <a href="<?= h($this->Url->build('/student')) ?>" class="text-muted"><?= __('Back to dashboard') ?></a>
        · <a href="<?= h($this->Url->build('/student/support')) ?>" class="text-muted"><?= __('Support resources') ?></a>
    </p>
</div>

<script>
(function () {
    var words = <?= json_encode($words, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;
    var steps = [['in', 4, 1.6], ['hold', 4, 1.6], ['out', 6, 1]];
    var total = 120;
    var circle = document.getElementById('brCircle');
    var word = document.getElementById('brWord');
    var status = document.getElementById('brStatus');
    var time = document.getElementById('brTime');
    var start = document.getElementById('brStart');
    var stop = document.getElementById('brStop');
    var timers = [];
    var clock = null;

    function clear() {
        timers.forEach(clearTimeout);
        timers = [];
        clearInterval(clock);
    }
    function show(seconds) {
        var m = Math.floor(seconds / 60), s = seconds % 60;
        time.textContent = m + ':' + (s < 10 ? '0' : '') + s;
    }
    function step(i) {
        var s = steps[i % steps.length];
        circle.style.transitionDuration = s[1] + 's';
        circle.style.transform = 'scale(' + s[2] + ')';
        word.textContent = words[s[0]];
        status.textContent = words[s[0]];
        timers.push(setTimeout(function () { step(i + 1); }, s[1] * 1000));
    }
    function finish(message) {
        clear();
        circle.style.transitionDuration = '1s';
        circle.style.transform = 'scale(1)';
        word.textContent = '';
        status.textContent = message;
        start.hidden = false;
        stop.hidden = true;
        show(total);
    }
    start.addEventListener('click', function () {
        var left = total;
        start.hidden = true;
        stop.hidden = false;
        show(left);
        step(0);
        clock = setInterval(function () {
            left--;
            show(left);
            if (left <= 0) { finish(words.done); }
        }, 1000);
    });
    stop.addEventListener('click', function () { finish(words.ready); });
})();
</script>
<?php
/**
 * Counselor monthly calendar.
 *
 * @var \App\View\AppView $this
 * @var list<list<array{date: \DateTimeImmutable, key: string, inMonth: bool, weekday: bool, link: string|null, counts: array{sessions: int, requests: int, free: int}}>> $weeks
 * @var array{sessions: int, requests: int, free: int} $totals
 * @var \DateTimeImmutable $month
 * @var string $prevMonth
 * @var string $nextMonth
 * @var string $todayKey
 */
$this->assign('title', __('Calendar'));

$monthLabel = (new \Cake\I18n\DateTime($month->format('Y-m-d')))->i18nFormat('MMMM y');
$dayNames = [__('Mon'), __('Tue'), __('Wed'), __('Thu'), __('Fri'), __('Sat'), __('Sun')];
$monthUrl = fn (string $m): string => $this->Url->build('/counselor/calendar?' . http_build_query(['month' => $m]), ['escape' => false]);
?>
<style>
    .cal-legend { display: flex; flex-wrap: wrap; gap: .9rem; font-size: .76rem; color: var(--me-muted); }
    .cal-dot { display: inline-block; width: .55rem; height: .55rem; border-radius: 50%; margin-right: .3rem; vertical-align: 1px; }
    .dot-session { background: #537568; }
    .dot-request { background: #c9862b; }
    .dot-free { background: #b9cdb4; }
    .mc-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: .4rem; }
    .mc-head { font-size: .7rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--me-muted); text-align: center; padding-bottom: .2rem; }
    .mc-day {
        display: flex; flex-direction: column; gap: .25rem; min-height: 6.2rem; padding: .45rem .5rem;
        border: 1px solid var(--me-border); border-radius: .65rem; background: var(--me-surface);
        color: var(--me-ink); text-decoration: none; transition: border-color .15s, background .15s;
    }
    a.mc-day:hover { border-color: var(--me-lavender-strong); background: var(--me-hover); color: var(--me-ink); }
    .mc-day.is-out { opacity: .45; }
    .mc-day.is-weekend { background: var(--me-surface-alt); }
    .mc-day.is-today { border: 2px solid var(--me-brand-2); }
    .mc-num { font-size: .82rem; font-weight: 600; }
    .mc-day.is-today .mc-num { color: var(--me-brand-2); }
    .mc-tag { display: block; font-size: .68rem; line-height: 1.25; border-radius: .35rem; padding: .1rem .35rem; }
    .tag-session { background: #537568; color: #fff; }
    .tag-request { background: rgba(201, 134, 43, .16); color: #8a5a14; }
    .tag-free { background: var(--me-lavender); color: var(--me-accent); }
    .mc-stat { display: flex; align-items: center; gap: .7rem; }
    .mc-stat .stat-number { font-size: 1.4rem; }
    @media (max-width: 767.98px) {
        .mc-day { min-height: 3.6rem; padding: .3rem; }
        .mc-tag { font-size: 0; padding: 0; width: .5rem; height: .5rem; border-radius: 50%; display: inline-block; }
    }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
    <div>
        <h1 class="h3 fw-semibold mb-1"><?= __('Calendar') ?></h1>
        <p class="text-muted small mb-0"><?= __('Your month at a glance. Choose a weekday to open its sessions.') ?></p>
    </div>
    <nav class="d-flex align-items-center gap-2" aria-label="<?= __('Month navigation') ?>">
        <a class="btn btn-outline-secondary btn-sm" href="<?= h($monthUrl($prevMonth)) ?>" aria-label="<?= __('Previous month') ?>"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
        <span class="fw-semibold small px-1" style="min-width: 8.5rem; text-align: center;"><?= h($monthLabel) ?></span>
        <a class="btn btn-outline-secondary btn-sm" href="<?= h($monthUrl($nextMonth)) ?>" aria-label="<?= __('Next month') ?>"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= h($this->Url->build('/counselor/calendar')) ?>"><?= __('Today') ?></a>
    </nav>
</div>

<div class="row g-3 mb-3">
    <div class="col-sm-4">
        <div class="card-soft mc-stat"><span class="cal-dot dot-session"></span><div><div class="stat-number"><?= (int)$totals['sessions'] ?></div><div class="small text-muted"><?= __('Confirmed sessions this month') ?></div></div></div>
    </div>
    <div class="col-sm-4">
        <div class="card-soft mc-stat"><span class="cal-dot dot-request"></span><div><div class="stat-number"><?= (int)$totals['requests'] ?></div><div class="small text-muted"><?= __('Requests waiting for an answer') ?></div></div></div>
    </div>
    <div class="col-sm-4">
        <div class="card-soft mc-stat"><span class="cal-dot dot-free"></span><div><div class="stat-number"><?= (int)$totals['free'] ?></div><div class="small text-muted"><?= __('Free times still open') ?></div></div></div>
    </div>
</div>

<section class="card-soft h-auto" aria-labelledby="cal-title">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h6 fw-semibold mb-0" id="cal-title"><?= h($monthLabel) ?></h2>
        <div class="cal-legend">
            <span><span class="cal-dot dot-session"></span><?= __('Confirmed') ?></span>
            <span><span class="cal-dot dot-request"></span><?= __('Request') ?></span>
            <span><span class="cal-dot dot-free"></span><?= __('Free') ?></span>
        </div>
    </div>

    <div class="mc-grid" role="grid" aria-label="<?= h($monthLabel) ?>">
        <?php foreach ($dayNames as $name) : ?>
            <div class="mc-head" role="columnheader"><?= h($name) ?></div>
        <?php endforeach; ?>

        <?php foreach ($weeks as $week) : ?>
            <?php foreach ($week as $cell) :
                $c = $cell['counts'];
                $classes = 'mc-day'
                    . ($cell['inMonth'] ? '' : ' is-out')
                    . ($cell['weekday'] ? '' : ' is-weekend')
                    . ($cell['key'] === $todayKey ? ' is-today' : '');
                $label = (new \Cake\I18n\DateTime($cell['key']))->i18nFormat('EEEE, d MMMM') . ': '
                    . __('{0} confirmed, {1} requests, {2} free', $c['sessions'], $c['requests'], $c['free']);
                $tag = $cell['link'] !== null ? 'a' : 'div'; ?>
                <<?= $tag ?> class="<?= $classes ?>"<?= $cell['link'] !== null ? ' href="' . h($this->Url->build($cell['link'], ['escape' => false])) . '"' : '' ?> role="gridcell" aria-label="<?= h($label) ?>">
                    <span class="mc-num"><?= (int)$cell['date']->format('j') ?></span>
                    <?php if ($c['sessions']) : ?>
                        <span class="mc-tag tag-session"><?= h(__n('{0} session', '{0} sessions', $c['sessions'], $c['sessions'])) ?></span>
                    <?php endif; ?>
                    <?php if ($c['requests']) : ?>
                        <span class="mc-tag tag-request"><?= h(__n('{0} request', '{0} requests', $c['requests'], $c['requests'])) ?></span>
                    <?php endif; ?>
                    <?php if ($c['free']) : ?>
                        <span class="mc-tag tag-free"><?= h(__('{0} free', $c['free'])) ?></span>
                    <?php endif; ?>
                </<?= $tag ?>>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
</section>
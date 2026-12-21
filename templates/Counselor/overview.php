<?php
/**
 * Counselor home: "Care overview".
 *
 * @var \App\View\AppView $this
 * @var int $pendingCount
 * @var int $weekCount
 * @var iterable<\App\Model\Entity\Appointment> $todaySessions
 * @var list<array{appointment: \App\Model\Entity\Appointment, waited: int, until: int, level: string, urgent: bool}> $requests
 * @var list<\App\Model\Entity\Notification> $studentUpdates
 * @var list<\App\Model\Entity\Referral> $referralsForMe
 * @var array<string, array{sessions: int, requests: int, free: int}> $miniDays
 * @var \DateTimeImmutable $miniMonth
 */
$this->assign('title', __('Care overview'));

$fullName = (string)$this->Identity->get('name');
$nameParts = preg_split('/\s+/', trim($fullName)) ?: [];
$firstName = $nameParts[0] ?? '';

$todayList = is_array($todaySessions) ? $todaySessions : iterator_to_array($todaySessions, false);
$referralsForMe = $referralsForMe ?? [];
$attentionCount = count($requests) + count($studentUpdates);

// Chip text for each kind of student update.
$updateLabels = [
    'appointment_cancelled' => __('Cancelled'),
    'proposal_accepted' => __('Accepted'),
    'proposal_declined' => __('Declined'),
];

// "3 hr" or "2 d" from a number of hours.
$span = static function (int $hours): string {
    if ($hours < 1) {
        return __('less than 1 hr');
    }
    if ($hours < 48) {
        return __('{0} hr', $hours);
    }

    return __('{0} d', intdiv($hours, 24));
};

$todayRow = function (\App\Model\Entity\Appointment $a): string {
    $url = $this->Url->build('/counselor/appointments?appt=' . $a->id);

    return '<a class="session-row" href="' . h($url) . '"><span><strong class="d-block">'
        . h((string)$a->student->name) . '</strong><span class="small text-muted">'
        . h($a->requested_start->i18nFormat('h:mm a')) . ' · ' . h($a->modeLabel())
        . '</span></span><span class="' . h($a->status->chipClass()) . '">' . h($a->status->label()) . '</span></a>';
};
?>

<h1 class="h3 fw-semibold mb-1"><?= h(__('Welcome back, {0}', $firstName)) ?></h1>
<p class="text-muted mb-4"><?= __('Here is what needs your attention today.') ?></p>

<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 col-xl-3">
        <a class="card-soft h-100 d-block text-decoration-none stat-link" href="<?= $this->Url->build('/counselor/appointments') ?>">
            <div class="eyebrow text-uppercase mb-1"><?= __('Pending requests') ?></div>
            <div class="stat-number"><?= (int)$pendingCount ?></div>
            <div class="small text-muted"><?= __('Waiting for your answer') ?></div>
        </a>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-soft h-100">
            <div class="eyebrow text-uppercase mb-1"><?= __('Sessions today') ?></div>
            <div class="stat-number"><?= count($todayList) ?></div>
            <div class="small text-muted"><?= __('Confirmed for today') ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-soft h-100">
            <div class="eyebrow text-uppercase mb-1"><?= __('This week') ?></div>
            <div class="stat-number"><?= (int)$weekCount ?></div>
            <div class="small text-muted"><?= __('Upcoming confirmed sessions') ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card-soft card-calm h-100">
            <div class="d-flex justify-content-between align-items-start mb-1">
                <div class="eyebrow text-uppercase"><?= __('High priority') ?></div>
                <span class="chip"><?= __('Coming soon') ?></span>
            </div>
            <p class="small mb-0"><?= __('Students who may need extra care will appear here once assessments are added.') ?></p>
        </div>
    </div>
</div>

<style>
    .rf-card { border: 1px solid var(--me-lavender-strong); background: var(--me-surface); border-radius: .8rem; padding: .9rem 1rem; }
    .rf-meta { font-size: .8rem; color: var(--me-muted); }
    .rf-label { display: block; font-size: .64rem; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; color: var(--me-muted); margin-top: .6rem; }
    .rf-quote { font-size: .85rem; border-left: 3px solid var(--me-lavender-strong); padding-left: .6rem; margin: .15rem 0 0; }
    .rf-actions { display: flex; flex-wrap: wrap; gap: .5rem; align-items: flex-start; margin-top: .8rem; }
    .rf-actions details { flex: 1 1 14rem; }
    .rf-actions summary { font-size: .82rem; cursor: pointer; color: var(--me-muted); padding: .35rem 0; }
    .mini-cal { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: .2rem; text-align: center; }
    .mini-cal .mh { font-size: .62rem; font-weight: 600; color: var(--me-muted); text-transform: uppercase; }
    .mini-cal .md { border-radius: .45rem; padding: .25rem 0 .2rem; font-size: .76rem; color: var(--me-ink); }
    .mini-cal .md.is-out { opacity: .35; }
    .mini-cal .md.is-today { background: var(--me-brand-2); color: #fff; font-weight: 600; }
    .mini-cal .dots { display: flex; justify-content: center; gap: 2px; height: 5px; margin-top: 2px; }
    .mini-cal .dots i { width: 5px; height: 5px; border-radius: 50%; display: block; }
    .mini-cal .d-s { background: #537568; } .mini-cal .d-r { background: #c9862b; } .mini-cal .d-f { background: #b9cdb4; }
    .mini-cal .md.is-today .d-s { background: #fff; }
    .mini-legend { display: flex; gap: .7rem; font-size: .68rem; color: var(--me-muted); }
    .mini-legend i { display: inline-block; width: 6px; height: 6px; border-radius: 50%; margin-right: .25rem; vertical-align: 1px; }
</style>

<?php if ($referralsForMe) : ?>
    <section class="card-soft h-auto mb-3" id="referrals" aria-labelledby="ref-title" style="border-color: var(--me-lavender-strong);">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <h2 class="h6 fw-semibold mb-0" id="ref-title"><i class="bi bi-arrow-left-right me-2" aria-hidden="true"></i><?= __('Referrals for you') ?></h2>
            <span class="chip chip-alert"><?= count($referralsForMe) ?></span>
        </div>
        <p class="small text-muted mb-3"><?= __('A colleague asked you to take these requests. If you accept, the student is asked to agree. The request moves to you only after the student agrees.') ?></p>
        <div class="d-grid gap-2">
            <?php foreach ($referralsForMe as $r) :
                $ra = $r->appointment; ?>
                <article class="rf-card">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <strong class="d-block"><?= h((string)$r->student->name) ?></strong>
                            <span class="rf-meta">
                                <?= h($ra->requested_start->i18nFormat('EEE, dd MMM') . ' · ' . $ra->requested_start->i18nFormat('h:mm a')) ?> · <?= h($ra->modeLabel()) ?>
                            </span>
                        </div>
                        <span class="chip"><?= h(__('From {0}', (string)$r->from_counselor->name)) ?></span>
                    </div>

                    <span class="rf-label"><?= __('Why your colleague suggests you') ?></span>
                    <p class="rf-quote"><?= nl2br(h((string)$r->reason)) ?></p>

                    <span class="rf-label"><?= __('Message from the student') ?></span>
                    <p class="rf-quote"><?= $ra->message ? nl2br(h((string)$ra->message)) : '<span class="text-muted">' . h(__('No message.')) . '</span>' ?></p>

                    <div class="rf-actions">
                        <details open>
                            <summary><?= __('Accept') ?></summary>
                            <?= $this->Form->create(null, ['url' => '/counselor/referrals/' . (int)$r->id . '/accept', 'class' => 'mt-1']) ?>
                                <label class="form-label small fw-medium" for="accept-<?= (int)$r->id ?>"><?= __('Note to the student (optional)') ?></label>
                                <textarea class="form-control mb-2" id="accept-<?= (int)$r->id ?>" name="counselor_note" rows="2" maxlength="500"></textarea>
                                <button type="submit" class="btn btn-me btn-sm w-100"><i class="bi bi-check2 me-1" aria-hidden="true"></i><?= __('Accept and ask the student') ?></button>
                            <?= $this->Form->end() ?>
                        </details>
                        <details>
                            <summary><?= __('Decline') ?></summary>
                            <?= $this->Form->create(null, ['url' => '/counselor/referrals/' . (int)$r->id . '/decline', 'class' => 'mt-1']) ?>
                                <label class="form-label small fw-medium" for="decline-<?= (int)$r->id ?>"><?= h(__('Note to {0} (optional)', (string)$r->from_counselor->name)) ?></label>
                                <textarea class="form-control mb-2" id="decline-<?= (int)$r->id ?>" name="counselor_note" rows="2" maxlength="500"></textarea>
                                <button type="submit" class="btn btn-outline-secondary btn-sm w-100"><?= __('Send: decline referral') ?></button>
                            <?= $this->Form->end() ?>
                        </details>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<div class="row g-3">
    <div class="col-12 col-xl-7">
        <section class="card-soft h-auto" aria-labelledby="attn-title">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-semibold mb-0" id="attn-title"><?= __('Needs your attention') ?></h2>
                <span class="chip<?= $attentionCount > 0 ? ' chip-alert' : '' ?>"><?= $attentionCount ?></span>
            </div>

            <?php if ($attentionCount === 0) : ?>
                <p class="small text-muted mb-0"><?= __('Nothing needs your attention right now.') ?></p>
            <?php endif; ?>

            <?php if ($requests) : ?>
                <h3 class="eyebrow text-uppercase mb-2"><?= __('New requests') ?></h3>
                <div class="d-grid gap-2 mb-3">
                    <?php foreach ($requests as $item) :
                        $a = $item['appointment'];
                        $url = $this->Url->build('/counselor/appointments?appt=' . $a->id); ?>
                        <a class="session-row" href="<?= h($url) ?>">
                            <span>
                                <strong class="d-block"><?= h((string)$a->student->name) ?></strong>
                                <span class="small text-muted"><?= h($a->requested_start->i18nFormat('EEE, dd MMM') . ' · ' . $a->requested_start->i18nFormat('h:mm a')) ?> · <?= h($a->modeLabel()) ?></span>
                                <span class="d-flex flex-wrap gap-1 mt-1">
                                    <span class="aging aging-<?= h($item['level']) ?>">
                                        <?php if ($item['level'] === 'late') : ?>
                                            <i class="bi bi-exclamation-circle" aria-hidden="true"></i><?= h(__('Overdue') . ' · ') ?>
                                        <?php elseif ($item['level'] === 'warn') : ?>
                                            <i class="bi bi-clock" aria-hidden="true"></i>
                                        <?php endif; ?>
                                        <?= h(__('Waiting {0}', $span($item['waited']))) ?>
                                    </span>
                                    <span class="aging aging-<?= $item['urgent'] ? 'urgent' : 'new' ?>">
                                        <?php if ($item['urgent']) : ?>
                                            <i class="bi bi-alarm" aria-hidden="true"></i><?= h(__('Urgent') . ' · ') ?>
                                        <?php endif; ?>
                                        <?= h(__('Session in {0}', $span($item['until']))) ?>
                                    </span>
                                </span>
                            </span>
                            <span class="chip"><?= __('Review') ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($studentUpdates) : ?>
                <h3 class="eyebrow text-uppercase mb-2"><?= __('Student updates') ?></h3>
                <div class="d-grid gap-2">
                    <?php foreach ($studentUpdates as $n) : ?>
                        <?= $this->Form->create(null, ['url' => '/notifications/' . $n->id . '/open', 'class' => 'm-0']) ?>
                            <button type="submit" class="session-row w-100 text-start">
                                <span>
                                    <strong class="d-block"><?= h($n->headline()) ?></strong>
                                    <span class="small"><?= h($n->message()) ?></span>
                                </span>
                                <span class="chip"><?= h($updateLabels[$n->type] ?? '') ?></span>
                            </button>
                        <?= $this->Form->end() ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-12 col-xl-5">
        <div class="d-grid gap-3">
            <?php if (!empty($miniDays)) :
                $todayKey = date('Y-m-d');
                $miniLabel = (new \Cake\I18n\DateTime($miniMonth->format('Y-m-d')))->i18nFormat('MMMM y'); ?>
                <section class="card-soft h-auto" aria-labelledby="mini-title">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 fw-semibold mb-0" id="mini-title"><i class="bi bi-calendar3 me-2" aria-hidden="true"></i><?= h($miniLabel) ?></h2>
                        <a class="small fw-medium text-decoration-none auth-link" href="<?= h($this->Url->build('/counselor/calendar')) ?>"><?= __('See full calendar') ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    </div>
                    <div class="mini-cal mb-2" aria-hidden="true">
                        <?php foreach ([__('Mon'), __('Tue'), __('Wed'), __('Thu'), __('Fri'), __('Sat'), __('Sun')] as $dn) : ?>
                            <span class="mh"><?= h(mb_substr($dn, 0, 1)) ?></span>
                        <?php endforeach; ?>
                        <?php foreach ($miniDays as $key => $c) :
                            $isOut = substr($key, 0, 7) !== $miniMonth->format('Y-m'); ?>
                            <span class="md<?= $isOut ? ' is-out' : '' ?><?= $key === $todayKey ? ' is-today' : '' ?>">
                                <?= (int)substr($key, 8, 2) ?>
                                <span class="dots">
                                    <?php if ($c['sessions']) : ?><i class="d-s"></i><?php endif; ?>
                                    <?php if ($c['requests']) : ?><i class="d-r"></i><?php endif; ?>
                                    <?php if ($c['free']) : ?><i class="d-f"></i><?php endif; ?>
                                </span>
                            </span>
                        <?php endforeach; ?>
                    </div>
                    <div class="mini-legend">
                        <span><i class="d-s" style="background:#537568"></i><?= __('Confirmed') ?></span>
                        <span><i style="background:#c9862b"></i><?= __('Request') ?></span>
                        <span><i style="background:#b9cdb4"></i><?= __('Free') ?></span>
                    </div>
                </section>
            <?php endif; ?>

            <section class="card-soft h-auto" aria-labelledby="today-title">
                <h2 class="h6 fw-semibold mb-3" id="today-title"><?= __("Today's sessions") ?></h2>
                <?php if ($todayList) : ?>
                    <div class="d-grid gap-2">
                        <?php foreach ($todayList as $a) : ?>
                            <?= $todayRow($a) ?>
                        <?php endforeach; ?>
                    </div>
                <?php else : ?>
                    <p class="small text-muted mb-0"><?= __('You have no sessions today.') ?></p>
                <?php endif; ?>
            </section>

            <section class="card-soft card-calm h-auto" aria-labelledby="conf-title">
                <h2 class="h6 fw-semibold" id="conf-title"><?= __('Confidentiality reminder') ?></h2>
                <p class="small mb-0"><?= __('Student information is shared only for care purposes. Every record you open may be logged.') ?></p>
            </section>
        </div>
    </div>
</div>
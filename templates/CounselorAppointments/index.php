<?php
/**
 * Counselor appointments: requests, weekly strip, day list and the selected appointment.
 *
 * @var \App\View\AppView $this
 * @var list<\DateTimeImmutable> $weekDays
 * @var array<string, list<\App\Model\Entity\Appointment>> $byDay
 * @var string $day
 * @var list<\App\Model\Entity\Appointment> $dayAppointments
 * @var \App\Model\Entity\Appointment|null $selected
 * @var array<string, list<array{value: string, label: string}>> $freeSlots
 * @var \App\Model\Entity\Referral|null $referral
 * @var list<\App\Model\Entity\User> $colleagues
 * @var iterable<\App\Model\Entity\Appointment> $requests
 * @var string $weekLabel
 * @var string $prevWeek
 * @var string $nextWeek
 * @var string $weekKey
 * @var string $todayKey
 */

use App\Model\Enum\AppointmentStatus;
use Cake\I18n\DateTime;

$this->assign('title', __('Appointments'));

$requestList = is_array($requests) ? $requests : iterator_to_array($requests, false);
$apptUrl = fn(int $id): string => $this->Url->build('/counselor/appointments?appt=' . $id);
$dayUrl = fn(string $date): string => $this->Url->build('/counselor/appointments?' . http_build_query(['week' => $weekKey, 'day' => $date]), ['escape' => false]);
$weekUrl = fn(string $date): string => $this->Url->build('/counselor/appointments?' . http_build_query(['week' => $date]), ['escape' => false]);
$timeRange = static function (\App\Model\Entity\Appointment $a): string {
    $end = (clone $a->requested_start)->modify('+' . (int)$a->duration_minutes . ' minutes');

    return $a->requested_start->i18nFormat('h:mm a') . ' - ' . $end->i18nFormat('h:mm a');
};
$dayTitle = (new DateTime($day))->i18nFormat('EEEE, dd MMMM y');
?>

<style>
    .ad-head { display: flex; align-items: center; gap: .75rem; }
    .ad-avatar {
        width: 2.6rem; height: 2.6rem; border-radius: 50%; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center;
        background: var(--me-lavender); color: var(--me-accent); font-weight: 600; font-size: .85rem;
    }
    .ad-facts { display: grid; gap: .6rem; }
    .ad-fact { display: flex; gap: .7rem; align-items: flex-start; }
    .ad-fact > i {
        width: 2rem; height: 2rem; border-radius: .55rem; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center;
        background: var(--me-hover); color: var(--me-accent); font-size: .9rem;
    }
    .ad-label { display: block; font-size: .66rem; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; color: var(--me-muted); }
    .ad-sub { display: block; font-size: .82rem; color: var(--me-muted); }
    .ad-box { border: 1px solid var(--me-border); border-radius: .75rem; padding: .8rem .9rem; background: var(--me-surface-alt); }
    .ad-box-title { font-size: .78rem; font-weight: 600; color: var(--me-ink); margin-bottom: .5rem; }
    .ad-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem .9rem; }
    .ad-grid dt { font-size: .66rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; color: var(--me-muted); }
    .ad-grid dd { margin: 0; font-size: .84rem; }
    .ad-email {
        display: inline-flex; align-items: center; font-size: .82rem; text-decoration: none; color: var(--me-accent);
        border: 1px solid var(--me-border); border-radius: 999px; padding: .2rem .7rem; background: var(--me-surface);
    }
    .ad-email:hover { border-color: var(--me-lavender-strong); }
    .ad-quote { font-size: .86rem; border-left: 3px solid var(--me-lavender-strong); padding-left: .65rem; }
    .ad-note { border-radius: .75rem; padding: .75rem .9rem; background: var(--me-lavender); font-size: .86rem; }
</style>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
    <div>
        <h1 class="h3 fw-semibold mb-1"><?= __('Appointments') ?></h1>
        <p class="text-muted small mb-0"><?= __('Answer new requests and see your week at a glance.') ?></p>
    </div>
    <nav class="d-flex align-items-center gap-2" aria-label="<?= __('Week navigation') ?>">
        <a class="btn btn-outline-secondary btn-sm" href="<?= h($weekUrl($prevWeek)) ?>" aria-label="<?= __('Previous week') ?>"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
        <span class="fw-semibold small px-1"><?= h($weekLabel) ?></span>
        <a class="btn btn-outline-secondary btn-sm" href="<?= h($weekUrl($nextWeek)) ?>" aria-label="<?= __('Next week') ?>"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
        <a class="btn btn-outline-secondary btn-sm" href="<?= h($this->Url->build('/counselor/appointments')) ?>"><?= __('Today') ?></a>
    </nav>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-7">

        <section class="card-soft h-auto mb-3" aria-labelledby="req-title">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-semibold mb-0" id="req-title"><?= __('New requests') ?></h2>
                <span class="chip<?= $requestList ? ' chip-alert' : '' ?>"><?= count($requestList) ?></span>
            </div>
            <?php if ($requestList) : ?>
                <div class="d-grid gap-2">
                    <?php foreach ($requestList as $a) : ?>
                        <a class="session-row<?= $selected && $selected->id === $a->id ? ' is-selected' : '' ?>" href="<?= h($apptUrl($a->id)) ?>">
                            <span>
                                <strong class="d-block"><?= h((string)$a->student->name) ?></strong>
                                <span class="small text-muted"><?= h($a->requested_start->i18nFormat('EEE, dd MMM') . ' · ' . $a->requested_start->i18nFormat('h:mm a')) ?> · <?= h($a->modeLabel()) ?></span>
                            </span>
                            <span class="chip"><?= __('Review') ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else : ?>
                <p class="small text-muted mb-0"><?= __('No new requests right now.') ?></p>
            <?php endif; ?>
        </section>

        <section class="card-soft h-auto" aria-labelledby="week-title">
            <h2 class="h6 fw-semibold mb-3" id="week-title"><?= __('This week') ?></h2>

            <div class="day-strip mb-3">
                <?php foreach ($weekDays as $d) :
                    $key = $d->format('Y-m-d');
                    $list = array_values(array_filter(
                        $byDay[$key] ?? [],
                        static fn($a) => $a->status !== AppointmentStatus::Cancelled,
                    ));
                    $pending = count(array_filter($list, static fn($a) => $a->status === AppointmentStatus::Pending));
                    $label = new DateTime($key); ?>
                    <a class="day-card<?= $key === $day ? ' is-selected' : '' ?><?= $key === $todayKey ? ' is-today' : '' ?>"
                       href="<?= h($dayUrl($key)) ?>"<?= $key === $day ? ' aria-current="date"' : '' ?>
                       aria-label="<?= h($label->i18nFormat('EEEE, dd MMMM') . ': ' . __('{0} sessions', count($list))) ?>">
                        <span class="day-name"><?= h($label->i18nFormat('EEE')) ?></span>
                        <span class="day-num"><?= h($label->i18nFormat('dd')) ?></span>
                        <span class="day-count"><?= count($list) ?><?= $pending ? ' · <i class="bi bi-circle-fill day-dot" aria-hidden="true"></i>' : '' ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <h3 class="h6 fw-semibold"><?= h($dayTitle) ?></h3>
            <?php if ($dayAppointments) : ?>
                <div class="d-grid gap-2">
                    <?php foreach ($dayAppointments as $a) : ?>
                        <a class="appt-row<?= $selected && $selected->id === $a->id ? ' is-selected' : '' ?><?= $a->status === AppointmentStatus::Cancelled ? ' is-cancelled' : '' ?>" href="<?= h($apptUrl($a->id)) ?>">
                            <span class="appt-time"><?= h($a->requested_start->i18nFormat('h:mm a')) ?></span>
                            <span class="flex-grow-1">
                                <strong class="d-block"><?= h((string)$a->student->name) ?></strong>
                                <span class="small text-muted"><?= h($a->modeLabel()) ?></span>
                            </span>
                            <span class="<?= h($a->status->chipClass()) ?>"><?= h($a->status->label()) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else : ?>
                <p class="small text-muted mb-0"><?= __('No sessions on this day.') ?></p>
            <?php endif; ?>
        </section>
    </div>

    <div class="col-12 col-xl-5">
        <?php if ($selected === null) : ?>
            <section class="card-soft card-calm h-auto">
                <h2 class="h6 fw-semibold"><?= __('Appointment details') ?></h2>
                <p class="small mb-0"><?= __('Select a request or a session to see the details here.') ?></p>
            </section>
        <?php else :
            $a = $selected;
            $isPending = $a->status === AppointmentStatus::Pending;
            $isPast = $a->requested_start->isPast();
            $isOnline = $a->mode === 'online';
            $referralOpen = $referral !== null && $referral->status->isOpen();
            $base = '/counselor/appointments/' . $a->id; ?>
            <?php
            $words = preg_split('/\s+/', trim((string)$a->student->name)) ?: [];
            $studentInitials = strtoupper(substr($words[0] ?? '', 0, 1) . substr($words[1] ?? '', 0, 1));
            ?>
            <section class="card-soft h-auto ad-panel" aria-labelledby="detail-title">
                <div class="ad-head mb-3">
                    <span class="ad-avatar" aria-hidden="true"><?= h($studentInitials) ?></span>
                    <div class="flex-grow-1" style="min-width: 0;">
                        <div class="eyebrow text-uppercase"><?= __('Appointment details') ?></div>
                        <h2 class="h5 fw-semibold mb-0" id="detail-title"><?= h((string)$a->student->name) ?></h2>
                    </div>
                    <span class="<?= h($a->status->chipClass()) ?>"><?= h($a->status->label()) ?></span>
                </div>

                <div class="ad-facts mb-3">
                    <div class="ad-fact">
                        <i class="bi bi-calendar-event" aria-hidden="true"></i>
                        <div>
                            <span class="ad-label"><?= __('When') ?></span>
                            <span class="d-block fw-medium"><?= h($a->requested_start->i18nFormat('EEEE, dd MMMM y')) ?></span>
                            <span class="ad-sub"><?= h($timeRange($a)) ?> MYT</span>
                        </div>
                    </div>
                    <div class="ad-fact">
                        <i class="bi bi-<?= $isOnline ? 'camera-video' : 'geo-alt' ?>" aria-hidden="true"></i>
                        <div>
                            <span class="ad-label"><?= __('Format') ?></span>
                            <span class="d-block fw-medium"><?= h($a->modeLabel()) ?></span>
                        </div>
                    </div>
                    <?php if ($a->status === AppointmentStatus::RescheduleProposed && $a->proposed_start) : ?>
                        <div class="ad-fact">
                            <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                            <div>
                                <span class="ad-label"><?= __('Proposed new time') ?></span>
                                <span class="d-block fw-medium"><?= h($a->proposed_start->i18nFormat('EEEE, dd MMMM y · h:mm a')) ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="ad-fact">
                        <i class="bi bi-hash" aria-hidden="true"></i>
                        <div>
                            <span class="ad-label"><?= __('Reference') ?></span>
                            <span class="d-block fw-medium"><?= h($a->reference) ?></span>
                        </div>
                    </div>
                </div>

                <?php if ($a->status === AppointmentStatus::Approved && $isOnline && $a->meeting_link) : ?>
                    <a class="btn btn-me w-100 mb-3" href="<?= h($a->meeting_link) ?>" target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-camera-video me-2" aria-hidden="true"></i><?= __('Join video call') ?>
                    </a>
                <?php endif; ?>

                <div class="ad-box mb-3">
                    <div class="ad-box-title"><i class="bi bi-person-vcard me-2" aria-hidden="true"></i><?= __('Student details') ?></div>
                    <dl class="ad-grid mb-2">
                        <div><dt><?= __('Student ID') ?></dt><dd><?= h((string)$a->student->student_id) ?: '-' ?></dd></div>
                        <div><dt><?= __('Year of study') ?></dt><dd><?= $a->student->year_of_study ? h(__('Year {0}', $a->student->year_of_study)) : '-' ?></dd></div>
                        <div><dt><?= __('Faculty') ?></dt><dd><?= h((string)$a->student->faculty) ?: '-' ?></dd></div>
                        <div><dt><?= __('Program') ?></dt><dd><?= h((string)$a->student->program) ?: '-' ?></dd></div>
                    </dl>
                    <a class="ad-email" href="mailto:<?= h((string)$a->student->email) ?>"><i class="bi bi-envelope me-2" aria-hidden="true"></i><?= h((string)$a->student->email) ?></a>
                </div>

                <div class="ad-box mb-3">
                    <div class="ad-box-title"><i class="bi bi-chat-left-text me-2" aria-hidden="true"></i><?= __('Message from the student') ?></div>
                    <p class="ad-quote mb-0"><?= $a->message ? nl2br(h($a->message)) : '<span class="text-muted">' . h(__('No message.')) . '</span>' ?></p>
                    <?php if ($a->access_needs) : ?>
                        <div class="ad-box-title mt-3"><i class="bi bi-universal-access me-2" aria-hidden="true"></i><?= __('Access needs') ?></div>
                        <p class="ad-quote mb-0"><?= nl2br(h($a->access_needs)) ?></p>
                    <?php endif; ?>
                </div>

                <?php if ($a->decision_note || ($a->status === AppointmentStatus::Approved && $isOnline && $a->meeting_link)) : ?>
                    <div class="ad-note mb-3">
                        <?php if ($a->status === AppointmentStatus::Approved && $isOnline && $a->meeting_link) : ?>
                            <span class="ad-label"><?= __('Video link') ?></span>
                            <a class="d-block text-break mb-2" href="<?= h($a->meeting_link) ?>" target="_blank" rel="noopener noreferrer"><?= h($a->meeting_link) ?></a>
                        <?php endif; ?>
                        <?php if ($a->decision_note) : ?>
                            <span class="ad-label"><?= __('Your note to the student') ?></span>
                            <span class="d-block"><?= nl2br(h($a->decision_note)) ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($a->status === AppointmentStatus::Cancelled) : ?>
                    <div class="alert alert-secondary py-2 small" role="status"><?= __('This appointment was cancelled. The time is free again for other students.') ?></div>
                <?php endif; ?>

                <?php if ($a->status === AppointmentStatus::RescheduleProposed) : ?>
                    <div class="alert alert-info py-2 small" role="status"><?= __('Waiting for the student to accept or decline the new time.') ?></div>
                <?php endif; ?>

                <?php if ($isPending && $referralOpen) : ?>
                    <div class="alert alert-info py-2 small" role="status">
                        <?= __('This request was passed to {0}. Withdraw the referral if you want to answer it yourself.', h((string)$referral->to_counselor->name)) ?>
                    </div>
                <?php elseif ($isPending) : ?>
                    <?php if ($isPast) : ?>
                        <div class="alert alert-warning py-2 small" role="status"><?= __('This time has already passed. You can only decline this request.') ?></div>
                    <?php else : ?>
                        <?= $this->Form->create(null, ['url' => $base . '/confirm', 'class' => 'mb-3']) ?>
                            <h3 class="h6 fw-semibold"><?= __('Confirm this session') ?></h3>
                            <?php if ($isOnline) : ?>
                                <label class="form-label small fw-medium" for="meeting_link"><?= __('Video link') ?></label>
                                <input type="url" class="form-control mb-2" id="meeting_link" name="meeting_link" maxlength="255" placeholder="https://meet.google.com/..." required>
                            <?php endif; ?>
                            <label class="form-label small fw-medium" for="confirm_note">
                                <?= $isOnline ? __('Note to the student (optional)') : __('Room and note to the student (optional)') ?>
                            </label>
                            <textarea class="form-control mb-2" id="confirm_note" name="decision_note" rows="2" maxlength="500"></textarea>
                            <button type="submit" class="btn btn-me w-100"><i class="bi bi-check2-circle me-2" aria-hidden="true"></i><?= __('Confirm appointment') ?></button>
                        <?= $this->Form->end() ?>
                    <?php endif; ?>

                    <?php if (!$isPast) : ?>
                        <details class="action-details mb-2">
                            <summary><?= __('Suggest another time') ?></summary>
                            <?php if ($freeSlots) : ?>
                                <?= $this->Form->create(null, ['url' => $base . '/propose', 'class' => 'mt-2']) ?>
                                    <label class="form-label small fw-medium" for="propose_slot"><?= __('New time') ?></label>
                                    <select class="form-select mb-2" id="propose_slot" name="slot" required>
                                        <option value=""><?= __('Choose a time') ?></option>
                                        <?php foreach ($freeSlots as $date => $times) : ?>
                                            <optgroup label="<?= h((new DateTime($date))->i18nFormat('EEEE, dd MMM')) ?>">
                                                <?php foreach ($times as $time) : ?>
                                                    <option value="<?= h($time['value']) ?>"><?= h($time['label']) ?></option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if ($isOnline) : ?>
                                        <label class="form-label small fw-medium" for="propose_link"><?= __('Video link (optional)') ?></label>
                                        <input type="url" class="form-control mb-2" id="propose_link" name="meeting_link" maxlength="255" placeholder="https://">
                                    <?php endif; ?>
                                    <label class="form-label small fw-medium" for="propose_note"><?= __('Note to the student (optional)') ?></label>
                                    <textarea class="form-control mb-2" id="propose_note" name="decision_note" rows="2" maxlength="500"></textarea>
                                    <button type="submit" class="btn btn-outline-secondary w-100"><?= __('Send new time') ?></button>
                                <?= $this->Form->end() ?>
                            <?php else : ?>
                                <p class="small text-muted mt-2 mb-0"><?= __('You have no free slots in the next 3 weeks.') ?></p>
                            <?php endif; ?>
                        </details>
                    <?php endif; ?>

                    <details class="action-details">
                        <summary><?= __('Not available at this time') ?></summary>
                        <?= $this->Form->create(null, ['url' => $base . '/decline', 'class' => 'mt-2']) ?>
                            <label class="form-label small fw-medium" for="decline_note"><?= __('Note to the student (optional)') ?></label>
                            <textarea class="form-control mb-2" id="decline_note" name="decision_note" rows="2" maxlength="500"></textarea>
                            <button type="submit" class="btn btn-outline-secondary w-100"><?= __('Send: not available') ?></button>
                        <?= $this->Form->end() ?>
                    </details>
                <?php elseif ($a->status === AppointmentStatus::Approved && !$isPast) : ?>
                    <details class="action-details">
                        <summary><?= __('Cancel this session') ?></summary>
                        <?= $this->Form->create(null, ['url' => $base . '/cancel', 'class' => 'mt-2']) ?>
                            <label class="form-label small fw-medium" for="cancel_note"><?= __('Reason for the student (optional)') ?></label>
                            <textarea class="form-control mb-2" id="cancel_note" name="decision_note" rows="2" maxlength="500"></textarea>
                            <button type="submit" class="btn btn-outline-secondary w-100"><?= __('Cancel session') ?></button>
                        <?= $this->Form->end() ?>
                    </details>
                <?php endif; ?>

                <?php if ($referral !== null || ($isPending && !$isPast)) : ?>
                    <hr>
                    <h3 class="h6 fw-semibold"><?= __('Refer to a colleague') ?></h3>

                    <?php if ($referral !== null) : ?>
                        <div class="border rounded-3 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <strong><?= __('Referred to {0}', h((string)$referral->to_counselor->name)) ?></strong>
                                <span class="<?= h($referral->status->chipClass()) ?>"><?= h($referral->status->label()) ?></span>
                            </div>
                            <p class="small text-muted mb-1"><?= h($referral->created->i18nFormat('dd MMM y · h:mm a')) ?></p>
                            <p class="small mb-0"><?= nl2br(h($referral->reason)) ?></p>
                            <?php if ($referral->counselor_note) : ?>
                                <p class="small mt-2 mb-0"><strong><?= __('Reply from {0}', h((string)$referral->to_counselor->name)) ?>:</strong> <?= nl2br(h($referral->counselor_note)) ?></p>
                            <?php endif; ?>
                            <?php if ($referralOpen) : ?>
                                <?= $this->Form->postLink(
                                    __('Withdraw referral'),
                                    '/counselor/referrals/' . (int)$referral->id . '/withdraw',
                                    ['class' => 'btn btn-outline-secondary btn-sm mt-2'],
                                ) ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($isPending && !$isPast && !$referralOpen) : ?>
                        <?php if ($colleagues === []) : ?>
                            <p class="small text-muted mb-0"><?= __('There are no other counselors to refer to.') ?></p>
                        <?php else : ?>
                            <details class="action-details">
                                <summary><?= $referral !== null ? __('Refer again') : __('Suggest a colleague') ?></summary>
                                <?= $this->Form->create(null, ['url' => $base . '/refer', 'class' => 'mt-2']) ?>
                                    <p class="small text-muted"><?= __('Your colleague will see this request, the student\'s message and your reason, and can accept or decline. The student is told. You cannot answer the request until your colleague replies or you withdraw the referral.') ?></p>
                                    <label class="form-label small fw-medium" for="refer_to"><?= __('Counselor') ?></label>
                                    <select class="form-select mb-2" id="refer_to" name="to_counselor_id" required>
                                        <option value=""><?= __('Choose a counselor') ?></option>
                                        <?php foreach ($colleagues as $colleague) : ?>
                                            <option value="<?= (int)$colleague->id ?>">
                                                <?= h($colleague->name . ($colleague->specialisation ? ' · ' . $colleague->specialisation : '')) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <label class="form-label small fw-medium" for="refer_reason"><?= __('Why do you suggest this? (your colleague will read it)') ?></label>
                                    <textarea class="form-control mb-2" id="refer_reason" name="reason" rows="3" maxlength="500" required></textarea>
                                    <button type="submit" class="btn btn-outline-secondary w-100"><?= __('Send referral') ?></button>
                                <?= $this->Form->end() ?>
                            </details>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</div>
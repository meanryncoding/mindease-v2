<?php
/**
 * Manage availability: the counselor's bookable times for one week, and a form to add more.
 *
 * @var \App\View\AppView $this
 * @var list<\DateTimeImmutable> $weekDays
 * @var array<string, list<array{id: int, start: string, end: string, state: string, appointment: int|null}>> $byDay
 * @var int $upcomingOpen
 * @var string $weekLabel
 * @var string $prevWeek
 * @var string $nextWeek
 * @var string $weekKey
 * @var string $todayKey
 * @var string $defaultFrom
 * @var string $defaultTo
 * @var string $minDate
 */

use Cake\I18n\DateTime;

$this->assign('title', __('Manage availability'));

$weekUrl = fn(string $date): string => $this->Url->build('/counselor/availability?' . http_build_query(['week' => $date]));
$stateLabels = [
    'open' => __('Open'),
    'booked' => __('Booked'),
    'held' => __('Held for a suggested time'),
    'past' => __('Passed'),
];
$weekdayOptions = [
    1 => __('Monday'),
    2 => __('Tuesday'),
    3 => __('Wednesday'),
    4 => __('Thursday'),
    5 => __('Friday'),
];
?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
    <div>
        <h1 class="h3 fw-semibold mb-1"><?= __('Manage availability') ?></h1>
        <p class="text-muted small mb-0"><?= __('Choose when students can book you. All times are in Malaysia Time (MYT, UTC+8).') ?></p>
    </div>
    <span class="chip"><?= __('{0} open times ahead', $upcomingOpen) ?></span>
</div>

<div class="row g-3">
    <div class="col-12 col-xl-7">
        <section class="card-soft h-auto" aria-labelledby="week-title">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h6 fw-semibold mb-0" id="week-title"><?= __('Your times this week') ?></h2>
                <nav class="d-flex align-items-center gap-2" aria-label="<?= __('Week navigation') ?>">
                    <a class="btn btn-outline-secondary btn-sm" href="<?= h($weekUrl($prevWeek)) ?>" aria-label="<?= __('Previous week') ?>"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
                    <span class="fw-semibold small px-1"><?= h($weekLabel) ?></span>
                    <a class="btn btn-outline-secondary btn-sm" href="<?= h($weekUrl($nextWeek)) ?>" aria-label="<?= __('Next week') ?>"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                    <a class="btn btn-outline-secondary btn-sm" href="<?= h($this->Url->build('/counselor/availability')) ?>"><?= __('Today') ?></a>
                </nav>
            </div>

            <div class="d-grid gap-3">
                <?php foreach ($weekDays as $d) :
                    $key = $d->format('Y-m-d');
                    $slots = $byDay[$key] ?? [];
                    $openCount = count(array_filter($slots, static fn(array $s): bool => $s['state'] === 'open'));
                    $dayTitle = (new DateTime($key))->i18nFormat('EEEE, dd MMM'); ?>
                    <div class="border rounded-3 p-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h3 class="h6 fw-semibold mb-0">
                                <?= h($dayTitle) ?>
                                <?php if ($key === $todayKey) : ?>
                                    <span class="chip ms-1"><?= __('Today') ?></span>
                                <?php endif; ?>
                            </h3>
                            <span class="small text-muted"><?= __('{0} open', $openCount) ?></span>
                        </div>

                        <?php if ($slots) : ?>
                            <ul class="list-unstyled d-grid gap-2 mb-2">
                                <?php foreach ($slots as $slot) : ?>
                                    <li class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                        <span>
                                            <strong><?= h($slot['start']) ?></strong> – <?= h($slot['end']) ?>
                                            <span class="<?= $slot['state'] === 'open' ? 'chip chip-up' : 'chip' ?> ms-1"><?= h($stateLabels[$slot['state']]) ?></span>
                                        </span>
                                        <?php if ($slot['state'] === 'open') : ?>
                                            <?= $this->Form->postLink(
                                                __('Remove'),
                                                '/counselor/availability/' . (int)$slot['id'] . '/remove?' . http_build_query(['week' => $weekKey]),
                                                [
                                                    'class' => 'btn btn-outline-secondary btn-sm',
                                                    'aria-label' => __('Remove the time {0}', $slot['start']),
                                                ],
                                            ) ?>
                                        <?php elseif ($slot['appointment'] !== null) : ?>
                                            <a class="small" href="<?= h($this->Url->build('/counselor/appointments?appt=' . (int)$slot['appointment'])) ?>"><?= __('View appointment') ?></a>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>

                            <?php if ($openCount > 0) : ?>
                                <details class="action-details">
                                    <summary><?= __('Remove all open times on this day') ?></summary>
                                    <?= $this->Form->create(null, ['url' => '/counselor/availability/clear-day', 'class' => 'mt-2']) ?>
                                        <input type="hidden" name="date" value="<?= h($key) ?>">
                                        <input type="hidden" name="week" value="<?= h($weekKey) ?>">
                                        <p class="small text-muted mb-2"><?= __('Booked times stay. Students will no longer see the open times.') ?></p>
                                        <button type="submit" class="btn btn-outline-secondary btn-sm"><?= __('Remove open times') ?></button>
                                    <?= $this->Form->end() ?>
                                </details>
                            <?php endif; ?>
                        <?php else : ?>
                            <p class="small text-muted mb-0"><?= __('No times on this day.') ?></p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <div class="col-12 col-xl-5">
        <section class="card-soft h-auto" aria-labelledby="add-title">
            <h2 class="h6 fw-semibold mb-1" id="add-title"><?= __('Add open times') ?></h2>
            <p class="small text-muted"><?= __('Sessions last 50 minutes and start every hour. For example, 9:00 AM to 12:00 PM gives 9:00, 10:00 and 11:00.') ?></p>

            <?= $this->Form->create(null, ['url' => '/counselor/availability/add']) ?>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-medium" for="av_from"><?= __('First date') ?></label>
                        <input type="date" class="form-control" id="av_from" name="from" value="<?= h($defaultFrom) ?>" min="<?= h($minDate) ?>" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-medium" for="av_to"><?= __('Last date') ?></label>
                        <input type="date" class="form-control" id="av_to" name="to" value="<?= h($defaultTo) ?>" min="<?= h($minDate) ?>" required>
                    </div>
                </div>

                <fieldset class="mb-3">
                    <legend class="form-label small fw-medium"><?= __('On these days') ?></legend>
                    <div class="d-flex flex-wrap gap-3">
                        <?php foreach ($weekdayOptions as $n => $label) : ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="days[]" value="<?= (int)$n ?>" id="av_day_<?= (int)$n ?>" checked>
                                <label class="form-check-label small" for="av_day_<?= (int)$n ?>"><?= h($label) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-medium" for="av_start"><?= __('From time') ?></label>
                        <input type="time" class="form-control" id="av_start" name="start_time" value="09:00" min="07:00" max="20:00" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-medium" for="av_end"><?= __('Until time') ?></label>
                        <input type="time" class="form-control" id="av_end" name="end_time" value="17:00" min="07:00" max="20:00" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100"><?= __('Add times') ?></button>
            <?= $this->Form->end() ?>

            <p class="small text-muted mt-3 mb-0"><?= __('Times you already have are skipped, and times that have passed are never added.') ?></p>
        </section>
    </div>
</div>
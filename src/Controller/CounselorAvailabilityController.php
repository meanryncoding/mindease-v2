<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Enum\AppointmentStatus;
use Cake\Http\Exception\NotFoundException;
use Cake\I18n\DateTime;
use DateTimeImmutable;
use Throwable;

/**
 * Counselors publish and remove their own bookable times.
 *
 * One row in counselor_availability is one slot of 2 hours. Times that a student has booked
 * (or that were suggested to a student) are never removed here.
 */
class CounselorAvailabilityController extends CounselorBaseController
{
    /** Length of one session (2 hours). */
    private const SLOT_MINUTES = 120;

    /** A new session starts when the last one ends. */
    private const SLOT_STEP_MINUTES = 120;

    /** Lunch break, Monday to Thursday: 1:00 PM to 2:00 PM (minutes after midnight). */
    private const LUNCH_FROM_MINUTES = 13 * 60;
    private const LUNCH_TO_MINUTES = 14 * 60;

    /** Friday prayer break: 12:15 PM to 2:45 PM. */
    private const FRIDAY_BREAK_FROM_MINUTES = 12 * 60 + 15;
    private const FRIDAY_BREAK_TO_MINUTES = 14 * 60 + 45;

    /** Earliest start and latest end of the working day that can be offered (minutes after midnight). */
    private const DAY_FROM_MINUTES = 8 * 60;
    private const DAY_TO_MINUTES = 17 * 60;

    /** Limits for one "add times" request. */
    private const MAX_RANGE_DAYS = 60;
    private const MAX_SLOTS_PER_ADD = 200;

    /** Statuses that still hold a time. */
    private const OPEN_STATUSES = [
        AppointmentStatus::Pending,
        AppointmentStatus::Approved,
        AppointmentStatus::RescheduleProposed,
    ];

    /** One working week of slots, plus the form to add more. */
    public function index(): void
    {
        $Slots = $this->fetchTable('CounselorAvailability');
        $me = $this->counselorId();
        $today = new DateTimeImmutable('today');

        $base = $this->parseDate((string)$this->request->getQuery('week')) ?? $today;
        if ((int)$base->format('N') >= 6) {
            $base = $base->modify('next monday'); // weekends roll over to the next working week
        }
        $monday = $base->modify('monday this week');
        $rangeEnd = $monday->modify('+5 days');

        $weekDays = [];
        for ($i = 0; $i < 5; $i++) {
            $weekDays[] = $monday->modify("+{$i} days");
        }

        $slots = $Slots->find()
            ->where([
                'counselor_id' => $me,
                'start_at >=' => $monday->format('Y-m-d 00:00:00'),
                'start_at <' => $rangeEnd->format('Y-m-d 00:00:00'),
            ])
            ->orderBy(['start_at' => 'ASC'])
            ->all();

        // Times that are held by a booking, or by a new time suggested to a student.
        $Appointments = $this->fetchTable('Appointments');
        $openValues = array_map(static fn(AppointmentStatus $s): string => $s->value, self::OPEN_STATUSES);
        $held = [];
        $booked = $Appointments->find()
            ->where([
                'counselor_id' => $me,
                'status IN' => $openValues,
                'requested_start >=' => $monday->format('Y-m-d 00:00:00'),
                'requested_start <' => $rangeEnd->format('Y-m-d 00:00:00'),
            ])
            ->all();
        foreach ($booked as $appointment) {
            $held[$appointment->requested_start->format('Y-m-d H:i:s')] = ['state' => 'booked', 'appointment' => $appointment->id];
        }
        $proposals = $Appointments->find()
            ->where([
                'counselor_id' => $me,
                'status' => AppointmentStatus::RescheduleProposed->value,
                'proposed_start >=' => $monday->format('Y-m-d 00:00:00'),
                'proposed_start <' => $rangeEnd->format('Y-m-d 00:00:00'),
            ])
            ->all();
        foreach ($proposals as $appointment) {
            $held[$appointment->proposed_start->format('Y-m-d H:i:s')] = ['state' => 'held', 'appointment' => $appointment->id];
        }

        $now = DateTime::now();
        $byDay = [];
        foreach ($weekDays as $d) {
            $byDay[$d->format('Y-m-d')] = [];
        }
        foreach ($slots as $slot) {
            $key = $slot->start_at->format('Y-m-d H:i:s');
            $state = 'open';
            $appointmentId = null;
            if (isset($held[$key])) {
                $state = $held[$key]['state'];
                $appointmentId = $held[$key]['appointment'];
            } elseif ($slot->start_at <= $now) {
                $state = 'past';
            }
            $byDay[$slot->start_at->format('Y-m-d')][] = [
                'id' => $slot->id,
                'start' => $slot->start_at->i18nFormat('h:mm a'),
                'end' => $slot->end_at->i18nFormat('h:mm a'),
                'state' => $state,
                'appointment' => $appointmentId,
            ];
        }

        $upcomingOpen = $this->openFutureSlots($me)->count();

        $weekLabel = $this->weekLabel($monday, $monday->modify('+4 days'));
        $prevWeek = $monday->modify('-7 days')->format('Y-m-d');
        $nextWeek = $monday->modify('+7 days')->format('Y-m-d');
        $weekKey = $monday->format('Y-m-d');
        $todayKey = $today->format('Y-m-d');
        $defaultFrom = $today->modify('+1 day')->format('Y-m-d');
        $defaultTo = $today->modify('+14 days')->format('Y-m-d');
        $minDate = $today->format('Y-m-d');

        $this->set(compact(
            'weekDays',
            'byDay',
            'upcomingOpen',
            'weekLabel',
            'prevWeek',
            'nextWeek',
            'weekKey',
            'todayKey',
            'defaultFrom',
            'defaultTo',
            'minDate',
        ));
    }

    /** Add slots for a range of dates, on the chosen weekdays, between a start and end time. */
    public function add()
    {
        $this->request->allowMethod(['post']);

        $from = $this->parseDate((string)$this->request->getData('from'));
        $to = $this->parseDate((string)$this->request->getData('to'));
        $startMinutes = $this->parseTime((string)$this->request->getData('start_time'));
        $endMinutes = $this->parseTime((string)$this->request->getData('end_time'));
        $days = array_values(array_unique(array_map('intval', (array)$this->request->getData('days'))));
        $days = array_values(array_filter($days, static fn(int $d): bool => $d >= 1 && $d <= 5));

        $today = new DateTimeImmutable('today');
        if ($from === null || $to === null) {
            return $this->fail(__('Please choose a start and end date.'));
        }
        if ($from < $today) {
            return $this->fail(__('The first date cannot be in the past.'));
        }
        if ($to < $from) {
            return $this->fail(__('The last date must be the same as or after the first date.'));
        }
        if ($from->diff($to)->days > self::MAX_RANGE_DAYS) {
            return $this->fail(__('Please add at most {0} days at a time.', self::MAX_RANGE_DAYS));
        }
        if ($days === []) {
            return $this->fail(__('Please choose at least one weekday.'));
        }
        if ($startMinutes === null || $endMinutes === null) {
            return $this->fail(__('Please choose a start and end time.'));
        }
        if ($startMinutes < self::DAY_FROM_MINUTES || $endMinutes > self::DAY_TO_MINUTES) {
            return $this->fail(__('Times must be between 8:00 AM and 5:00 PM.'));
        }
        if ($startMinutes + self::SLOT_MINUTES > $endMinutes) {
            return $this->fail(__('The end time must leave room for a {0} minute session.', self::SLOT_MINUTES));
        }

        // Work out every slot to create.
        $now = DateTime::now();
        $wanted = [];
        for ($date = $from; $date <= $to; $date = $date->modify('+1 day')) {
            if (!in_array((int)$date->format('N'), $days, true)) {
                continue;
            }
            // Break of the day: Friday prayer on Fridays, lunch on other days.
            $isFriday = (int)$date->format('N') === 5;
            $breakFrom = $isFriday ? self::FRIDAY_BREAK_FROM_MINUTES : self::LUNCH_FROM_MINUTES;
            $breakTo = $isFriday ? self::FRIDAY_BREAK_TO_MINUTES : self::LUNCH_TO_MINUTES;

            for ($m = $startMinutes; $m + self::SLOT_MINUTES <= $endMinutes; $m += self::SLOT_STEP_MINUTES) {
                // A session that would run into the break starts after the break instead.
                if ($m < $breakTo && $m + self::SLOT_MINUTES > $breakFrom) {
                    $m = $breakTo - self::SLOT_STEP_MINUTES;
                    continue;
                }
                $start = $date->setTime(intdiv($m, 60), $m % 60);
                if ($start <= $now) {
                    continue; // never create a time that has already passed
                }
                $wanted[$start->format('Y-m-d H:i:s')] = $start;
            }
        }

        if ($wanted === []) {
            return $this->fail(__('No new times fit those choices.'));
        }
        if (count($wanted) > self::MAX_SLOTS_PER_ADD) {
            return $this->fail(__('That would add more than {0} times. Please choose fewer days or hours.', self::MAX_SLOTS_PER_ADD));
        }

        // Skip times the counselor already has.
        $Slots = $this->fetchTable('CounselorAvailability');
        $me = $this->counselorId();
        $existing = [];
        $rows = $Slots->find()
            ->where([
                'counselor_id' => $me,
                'start_at >=' => $from->format('Y-m-d 00:00:00'),
                'start_at <' => $to->modify('+1 day')->format('Y-m-d 00:00:00'),
            ])
            ->all();
        foreach ($rows as $row) {
            $existing[$row->start_at->format('Y-m-d H:i:s')] = true;
        }

        $entities = [];
        $skipped = 0;
        foreach ($wanted as $key => $start) {
            if (isset($existing[$key])) {
                $skipped++;
                continue;
            }
            $entities[] = $Slots->newEntity([
                'counselor_id' => $me,
                'start_at' => $key,
                'end_at' => $start->modify('+' . self::SLOT_MINUTES . ' minutes')->format('Y-m-d H:i:s'),
            ]);
        }

        if ($entities === []) {
            return $this->fail(__('Those times are already in your list.'));
        }

        try {
            $Slots->saveManyOrFail($entities);
        } catch (Throwable) {
            return $this->fail(__('Sorry, something went wrong. Please try again.'));
        }

        $text = __('{0} open times added.', count($entities));
        if ($skipped > 0) {
            $text .= ' ' . __('{0} were already in your list.', $skipped);
        }
        $this->notice('success', $text);

        // Show the week of the first new time.
        $first = $entities[0]->start_at;

        return $this->redirect($this->pageUrl(new DateTimeImmutable($first->format('Y-m-d'))));
    }

    /** Remove one open time. */
    public function remove(string $id)
    {
        $this->request->allowMethod(['post']);

        $Slots = $this->fetchTable('CounselorAvailability');
        $me = $this->counselorId();
        $week = $this->parseDate((string)$this->request->getQuery('week'));

        $outcome = $Slots->getConnection()->transactional(function () use ($Slots, $me, $id): string {
            // Lock the slot so a student cannot book it while it is being removed.
            $slot = $Slots->find()
                ->where(['id' => (int)$id, 'counselor_id' => $me])
                ->epilog('FOR UPDATE')
                ->first();
            if ($slot === null) {
                return 'gone';
            }
            if ($slot->start_at <= DateTime::now()) {
                return 'past';
            }
            if ($this->isHeld($me, $slot->start_at)) {
                return 'held';
            }

            return $Slots->delete($slot) ? 'removed' : 'failed';
        });

        match ($outcome) {
            'removed' => $this->notice('success', __('The time was removed.')),
            'held' => $this->notice('error', __('This time is booked or held for a student, so it cannot be removed. Cancel or answer the appointment first.')),
            'past' => $this->notice('error', __('This time has already passed.')),
            'gone' => throw new NotFoundException(),
            default => $this->notice('error', __('Sorry, something went wrong. Please try again.')),
        };

        return $this->redirect($this->pageUrl($week));
    }

    /** Remove every open time on one day (booked and held times stay). */
    public function clearDay()
    {
        $this->request->allowMethod(['post']);

        $date = $this->parseDate((string)$this->request->getData('date'));
        $week = $this->parseDate((string)$this->request->getData('week'));
        if ($date === null) {
            return $this->fail(__('Please choose a day.'), $week);
        }

        $Slots = $this->fetchTable('CounselorAvailability');
        $me = $this->counselorId();

        $result = $Slots->getConnection()->transactional(function () use ($Slots, $me, $date): array {
            $slots = $Slots->find()
                ->where([
                    'counselor_id' => $me,
                    'start_at >' => DateTime::now(),
                    'start_at >=' => $date->format('Y-m-d 00:00:00'),
                    'start_at <' => $date->modify('+1 day')->format('Y-m-d 00:00:00'),
                ])
                ->epilog('FOR UPDATE')
                ->all();

            $removed = 0;
            $kept = 0;
            foreach ($slots as $slot) {
                if ($this->isHeld($me, $slot->start_at)) {
                    $kept++;
                    continue;
                }
                if ($Slots->delete($slot)) {
                    $removed++;
                }
            }

            return [$removed, $kept];
        });

        [$removed, $kept] = $result;
        if ($removed === 0 && $kept === 0) {
            $this->notice('error', __('There were no open times to remove on that day.'));
        } else {
            $text = __('{0} open times removed.', $removed);
            if ($kept > 0) {
                $text .= ' ' . __('{0} booked or held times were kept.', $kept);
            }
            $this->notice('success', $text);
        }

        return $this->redirect($this->pageUrl($week ?? $date));
    }

    /** Upcoming slots of this counselor, as a query. */
    private function openFutureSlots(int $counselorId): \Cake\ORM\Query\SelectQuery
    {
        $Slots = $this->fetchTable('CounselorAvailability');
        $openTimes = [];
        $Appointments = $this->fetchTable('Appointments');
        $openValues = array_map(static fn(AppointmentStatus $s): string => $s->value, self::OPEN_STATUSES);
        foreach ($Appointments->find()->where(['counselor_id' => $counselorId, 'status IN' => $openValues, 'requested_start >' => DateTime::now()])->all() as $a) {
            $openTimes[] = $a->requested_start->format('Y-m-d H:i:s');
        }
        foreach ($Appointments->find()->where(['counselor_id' => $counselorId, 'status' => AppointmentStatus::RescheduleProposed->value, 'proposed_start >' => DateTime::now()])->all() as $a) {
            $openTimes[] = $a->proposed_start->format('Y-m-d H:i:s');
        }

        $query = $Slots->find()->where(['counselor_id' => $counselorId, 'start_at >' => DateTime::now()]);
        if ($openTimes !== []) {
            $query->where(['start_at NOT IN' => $openTimes]);
        }

        return $query;
    }

    /** True when an open appointment, or a suggested new time, uses this exact time. */
    private function isHeld(int $counselorId, \DateTimeInterface $start): bool
    {
        $Appointments = $this->fetchTable('Appointments');
        $value = $start->format('Y-m-d H:i:s');
        $openValues = array_map(static fn(AppointmentStatus $s): string => $s->value, self::OPEN_STATUSES);

        $booked = $Appointments->find()
            ->where(['counselor_id' => $counselorId, 'requested_start' => $value, 'status IN' => $openValues])
            ->count();
        if ($booked > 0) {
            return true;
        }

        return $Appointments->find()
            ->where([
                'counselor_id' => $counselorId,
                'proposed_start' => $value,
                'status' => AppointmentStatus::RescheduleProposed->value,
            ])
            ->count() > 0;
    }

    /** Error message, then back to the page. */
    private function fail(string $text, ?DateTimeImmutable $week = null)
    {
        $this->notice('error', $text);

        return $this->redirect($this->pageUrl($week));
    }

    private function pageUrl(?DateTimeImmutable $week): string
    {
        $url = '/counselor/availability';

        return $week === null ? $url : $url . '?' . http_build_query(['week' => $week->format('Y-m-d')]);
    }

    private function parseDate(string $value): ?DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }

    /** "09:30" to minutes after midnight, or null when it is not a valid time. */
    private function parseTime(string $value): ?int
    {
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $value, $m)) {
            return null;
        }

        return (int)$m[1] * 60 + (int)$m[2];
    }

    /** "09-13 November 2026" (or "30 Nov - 04 Dec 2026" across months), in the active language. */
    private function weekLabel(DateTimeImmutable $start, DateTimeImmutable $end): string
    {
        $from = new DateTime($start->format('Y-m-d'));
        $to = new DateTime($end->format('Y-m-d'));
        if ($start->format('Y-m') === $end->format('Y-m')) {
            return $from->i18nFormat('dd') . '–' . $to->i18nFormat('dd MMMM y');
        }

        return $from->i18nFormat('dd MMM') . ' – ' . $to->i18nFormat('dd MMM y');
    }
}
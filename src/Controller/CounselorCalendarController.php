<?php
declare(strict_types=1);

namespace App\Controller;

use DateTimeImmutable;

/**
 * Monthly calendar for counselors: confirmed sessions, open requests and free times per day.
 * Read only; a day opens the weekly appointments view.
 */
class CounselorCalendarController extends CounselorBaseController
{
    public function index(): void
    {
        $param = (string)$this->request->getQuery('month');
        $first = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $param) === 1
            ? new DateTimeImmutable($param . '-01')
            : new DateTimeImmutable('first day of this month');
        $first = $first->setTime(0, 0);
        $last = $first->modify('last day of this month');

        // Whole weeks, Monday to Sunday, around the month.
        $gridStart = $first->modify('monday this week');
        $gridEnd = $last->modify('sunday this week')->modify('+1 day');
        $days = $this->calendarDays($gridStart, $gridEnd);

        $weeks = [];
        $totals = ['sessions' => 0, 'requests' => 0, 'free' => 0];
        $i = 0;
        for ($d = $gridStart; $d < $gridEnd; $d = $d->modify('+1 day')) {
            $key = $d->format('Y-m-d');
            $inMonth = $d->format('Y-m') === $first->format('Y-m');
            $weekday = (int)$d->format('N') <= 5;
            $weeks[intdiv($i, 7)][] = [
                'date' => $d,
                'key' => $key,
                'inMonth' => $inMonth,
                'weekday' => $weekday,
                'link' => $weekday ? $this->dayLink($d) : null,
                'counts' => $days[$key],
            ];
            if ($inMonth) {
                foreach ($totals as $k => $v) {
                    $totals[$k] = $v + $days[$key][$k];
                }
            }
            $i++;
        }

        $month = $first;
        $prevMonth = $first->modify('-1 month')->format('Y-m');
        $nextMonth = $first->modify('+1 month')->format('Y-m');
        $todayKey = (new DateTimeImmutable('today'))->format('Y-m-d');

        $this->set(compact('weeks', 'totals', 'month', 'prevMonth', 'nextMonth', 'todayKey'));
    }
}
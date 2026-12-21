<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\Appointment;
use App\Model\Enum\AppointmentStatus;
use Cake\Event\EventInterface;
use Cake\I18n\DateTime;
use DateTimeImmutable;

/**
 * Shared behaviour for every counselor page: only counselors get in,
 * and they all use the counselor layout.
 */
abstract class CounselorBaseController extends AppController
{
    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);

        $identity = $this->Authentication->getIdentity();
        if ($identity === null || $identity->get('role') !== 'counselor') {
            return $this->redirect('/');
        }
        $this->viewBuilder()->setLayout('counselor');

        return null;
    }

    /** The signed-in counselor's user id. */
    protected function counselorId(): int
    {
        return (int)$this->Authentication->getIdentity()->getIdentifier();
    }

    /**
     * Per day between $from (inclusive) and $to (exclusive): confirmed sessions, open requests
     * and free times (open slots nobody has booked yet). Used by the calendar pages.
     *
     * @return array<string, array{sessions: int, requests: int, free: int}>
     */
    protected function calendarDays(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $me = $this->counselorId();
        $days = [];
        for ($d = $from; $d < $to; $d = $d->modify('+1 day')) {
            $days[$d->format('Y-m-d')] = ['sessions' => 0, 'requests' => 0, 'free' => 0];
        }

        $appointments = $this->fetchTable('Appointments')->find()
            ->select(['requested_start', 'status'])
            ->where([
                'counselor_id' => $me,
                'requested_start >=' => $from->format('Y-m-d 00:00:00'),
                'requested_start <' => $to->format('Y-m-d 00:00:00'),
                'status IN' => [
                    AppointmentStatus::Approved->value,
                    AppointmentStatus::Pending->value,
                    AppointmentStatus::RescheduleProposed->value,
                ],
            ])
            ->all();
        $taken = [];
        foreach ($appointments as $a) {
            $key = $a->requested_start->format('Y-m-d');
            $taken[$a->requested_start->format('Y-m-d H:i:s')] = true;
            if (!isset($days[$key])) {
                continue;
            }
            if ($a->status === AppointmentStatus::Approved) {
                $days[$key]['sessions']++;
            } else {
                $days[$key]['requests']++;
            }
        }

        // Free times: future open slots that no request holds.
        $slots = $this->fetchTable('CounselorAvailability')->find()
            ->select(['start_at'])
            ->where([
                'counselor_id' => $me,
                'start_at >=' => $from->format('Y-m-d 00:00:00'),
                'start_at <' => $to->format('Y-m-d 00:00:00'),
                'start_at >' => DateTime::now(),
            ])
            ->all();
        foreach ($slots as $slot) {
            $key = $slot->start_at->format('Y-m-d');
            if (isset($days[$key]) && !isset($taken[$slot->start_at->format('Y-m-d H:i:s')])) {
                $days[$key]['free']++;
            }
        }

        return $days;
    }

    /** Link to the weekly appointments view, opened on one day. */
    protected function dayLink(DateTimeImmutable $day): string
    {
        return '/counselor/appointments?' . http_build_query([
            'week' => $day->modify('monday this week')->format('Y-m-d'),
            'day' => $day->format('Y-m-d'),
        ]);
    }

    /** Show a one-time message at the top of the next page. */
    protected function notice(string $type, string $text): void
    {
        $this->request->getSession()->write('notice', ['type' => $type, 'text' => $text]);
    }

    /**
     * Store an in-app notification for a student. The title is an English message key and the
     * details are JSON, so the text can be shown in the student's language later.
     */
    protected function notifyStudent(
        string $type,
        string $title,
        Appointment $appointment,
        ?string $note = null,
        ?string $when = null,
    ): void
    {
        $Notifications = $this->fetchTable('Notifications');
        $Notifications->save($Notifications->newEntity([
            'user_id' => $appointment->student_id,
            'type' => $type,
            'title' => $title,
            'body' => json_encode([
                'counselor' => (string)$this->Authentication->getIdentity()->get('name'),
                'when' => $when ?? $appointment->requested_start->format('Y-m-d H:i:s'),
                'reference' => $appointment->reference,
                'note' => $note,
            ], JSON_UNESCAPED_UNICODE),
            'link' => '/student/sessions/' . $appointment->id,
        ]));
    }
}
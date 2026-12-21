<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\Referral;
use App\Model\Enum\AppointmentStatus;
use App\Model\Enum\ReferralStatus;
use Cake\Event\EventInterface;
use Cake\Http\Exception\NotFoundException;
use Cake\I18n\DateTime;
use Throwable;

/**
 * Process 6.0, the student's part: a colleague has agreed to take the student's request,
 * and the student decides whether to move to the new counselor or keep the current one.
 */
class StudentReferralsController extends AppController
{
    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);

        if ($this->Authentication->getIdentity()?->get('role') !== 'student') {
            return $this->redirect('/');
        }
        $this->viewBuilder()->setLayout('student');

        return null;
    }

    /** Show the suggestion and the two choices. */
    public function view(string $id): void
    {
        $referral = $this->findMine((int)$id);
        $colleague = $this->fetchTable('Users')->get((int)$referral->to_counselor_id);

        $this->set(compact('referral', 'colleague'));
    }

    /** The student agrees: the request moves to the new counselor. */
    public function agree(string $id)
    {
        $this->request->allowMethod(['post']);

        $referral = $this->findMine((int)$id);
        $back = '/student/referrals/' . (int)$referral->id;
        $Appointments = $this->fetchTable('Appointments');
        $Referrals = $this->fetchTable('Referrals');
        $toId = (int)$referral->to_counselor_id;
        $fromId = (int)$referral->from_counselor_id;

        try {
            $outcome = $Referrals->getConnection()->transactional(
                function () use ($Appointments, $Referrals, $referral, $toId, $fromId): string {
                    if ($referral->status !== ReferralStatus::AwaitingStudent) {
                        return 'closed';
                    }
                    $locked = $Appointments->find()
                        ->where(['id' => $referral->appointment_id])
                        ->epilog('FOR UPDATE')
                        ->first();
                    if (
                        $locked === null
                        || (int)$locked->counselor_id !== $fromId
                        || $locked->status !== AppointmentStatus::Pending
                        || $locked->requested_start->isPast()
                    ) {
                        return 'closed';
                    }

                    // The new counselor must still be free at that time.
                    $busy = $Appointments->find()
                        ->where([
                            'counselor_id' => $toId,
                            'requested_start' => $locked->requested_start,
                            'status IN' => [
                                AppointmentStatus::Pending->value,
                                AppointmentStatus::Approved->value,
                                AppointmentStatus::RescheduleProposed->value,
                            ],
                        ])
                        ->count();
                    if ($busy > 0) {
                        return 'busy';
                    }

                    $locked->counselor_id = $toId;
                    $referral->status = ReferralStatus::Accepted;

                    return $Appointments->save($locked) && $Referrals->save($referral) ? 'saved' : 'failed';
                },
            );
        } catch (Throwable) {
            $outcome = 'failed';
        }

        if ($outcome !== 'saved') {
            $this->Flash->error(match ($outcome) {
                'closed' => __('This suggestion is no longer open.'),
                'busy' => __('The new counselor is no longer free at this time. Your request stays with your current counselor.'),
                default => __('Sorry, something went wrong. Please try again.'),
            });

            return $this->redirect($back);
        }

        $student = (string)$this->Authentication->getIdentity()->get('name');
        $this->notifyCounselor($toId, 'referral_moved_in', 'A referred request is now yours', $referral, [
            'student' => $student,
        ], '/counselor/appointments?appt=' . (int)$referral->appointment_id);
        $this->notifyCounselor($fromId, 'referral_completed', 'The student agreed to the referral', $referral, [
            'student' => $student,
            'other' => (string)$referral->to_counselor->name,
        ], '/counselor/appointments');

        return $this->redirect($back);
    }

    /** The student keeps the current counselor. */
    public function keep(string $id)
    {
        $this->request->allowMethod(['post']);

        $referral = $this->findMine((int)$id);
        $back = '/student/referrals/' . (int)$referral->id;
        if ($referral->status !== ReferralStatus::AwaitingStudent) {
            $this->Flash->error(__('This suggestion is no longer open.'));

            return $this->redirect($back);
        }

        $referral->status = ReferralStatus::StudentDeclined;
        if (!$this->fetchTable('Referrals')->save($referral)) {
            $this->Flash->error(__('Sorry, something went wrong. Please try again.'));

            return $this->redirect($back);
        }

        $student = (string)$this->Authentication->getIdentity()->get('name');
        $this->notifyCounselor((int)$referral->from_counselor_id, 'referral_kept', 'The student chose to stay with you', $referral, [
            'student' => $student,
        ], '/counselor/appointments?appt=' . (int)$referral->appointment_id);
        $this->notifyCounselor((int)$referral->to_counselor_id, 'referral_not_needed', 'The student stayed with their counselor', $referral, [
            'student' => $student,
        ], '/counselor');

        return $this->redirect($back);
    }

    /** One of my referrals, with the people and the request it is about (404 otherwise). */
    private function findMine(int $id): Referral
    {
        $referral = $this->fetchTable('Referrals')->find()
            ->contain(['FromCounselors', 'ToCounselors', 'Appointments'])
            ->where([
                'Referrals.id' => $id,
                'Referrals.student_id' => (int)$this->Authentication->getIdentity()->getIdentifier(),
            ])
            ->first();
        if (!$referral instanceof Referral) {
            throw new NotFoundException();
        }

        return $referral;
    }

    /** Store an in-app notification for a counselor. */
    private function notifyCounselor(int $userId, string $type, string $title, Referral $referral, array $details, string $link): void
    {
        $Notifications = $this->fetchTable('Notifications');
        $Notifications->save($Notifications->newEntity([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => json_encode($details + [
                'when' => $referral->appointment->requested_start->format('Y-m-d H:i:s'),
                'reference' => $referral->appointment->reference,
            ], JSON_UNESCAPED_UNICODE),
            'link' => $link,
        ]));
    }
}
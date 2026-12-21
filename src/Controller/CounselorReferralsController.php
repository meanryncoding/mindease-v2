<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\Appointment;
use App\Model\Entity\Referral;
use App\Model\Enum\AppointmentStatus;
use App\Model\Enum\ReferralStatus;
use Cake\Http\Exception\NotFoundException;
use Cake\I18n\DateTime;
use Throwable;

/**
 * Process 6.0, Process Counselor Referral.
 *
 * A counselor asks a colleague to take over a pending request. Only the request itself and a
 * short reason are passed on. The colleague is told (referral notice) and accepts or declines.
 * If the colleague accepts, the student is asked to agree (StudentReferralsController); only then
 * does the request move to the colleague. While a referral is open, the referring counselor
 * cannot answer the request.
 */
class CounselorReferralsController extends CounselorBaseController
{
    /** Hand one of my pending requests to a colleague. */
    public function refer(string $id)
    {
        $this->request->allowMethod(['post']);

        $me = $this->counselorId();
        $Appointments = $this->fetchTable('Appointments');
        $Referrals = $this->fetchTable('Referrals');

        $appointment = $Appointments->find()
            ->contain(['Students'])
            ->where(['Appointments.id' => (int)$id, 'Appointments.counselor_id' => $me])
            ->first();
        if (!$appointment instanceof Appointment) {
            throw new NotFoundException();
        }
        $back = '/counselor/appointments?appt=' . $appointment->id;

        if ($appointment->status !== AppointmentStatus::Pending || $appointment->requested_start->isPast()) {
            $this->notice('error', __('You can only refer a pending request whose time has not passed.'));

            return $this->redirect($back);
        }

        // The colleague must be another active counselor.
        $toId = (int)$this->request->getData('to_counselor_id');
        $colleague = $toId > 0 && $toId !== $me
            ? $this->fetchTable('Users')->find()
                ->where(['id' => $toId, 'role' => 'counselor', 'status' => 'active'])
                ->first()
            : null;
        if ($colleague === null) {
            $this->notice('error', __('Please choose another counselor.'));

            return $this->redirect($back);
        }

        $referral = $Referrals->newEntity(['reason' => trim((string)$this->request->getData('reason'))]);
        if ($referral->getErrors()) {
            $this->notice('error', (string)current(current($referral->getErrors())));

            return $this->redirect($back);
        }
        $referral->student_id = $appointment->student_id;
        $referral->from_counselor_id = $me;
        $referral->to_counselor_id = (int)$colleague->id;
        $referral->appointment_id = $appointment->id;
        $referral->status = ReferralStatus::Pending;

        try {
            $outcome = $Referrals->getConnection()->transactional(
                function () use ($Appointments, $Referrals, $appointment, $referral, $me): string {
                    // Lock the request so two quick clicks cannot create two open referrals,
                    // and check it is still mine and still waiting.
                    $locked = $Appointments->find()
                        ->where(['id' => $appointment->id])
                        ->epilog('FOR UPDATE')
                        ->first();
                    if (
                        $locked === null
                        || $locked->counselor_id !== $me
                        || $locked->status !== AppointmentStatus::Pending
                    ) {
                        return 'changed';
                    }

                    $open = $Referrals->find()
                        ->where([
                            'appointment_id' => $appointment->id,
                            'status IN' => ReferralStatus::openValues(),
                        ])
                        ->count();
                    if ($open > 0) {
                        return 'open';
                    }

                    return $Referrals->save($referral) ? 'saved' : 'failed';
                },
            );
        } catch (Throwable) {
            $outcome = 'failed';
        }

        if ($outcome !== 'saved') {
            $this->notice('error', match ($outcome) {
                'open' => __('This request has already been passed to a colleague.'),
                'changed' => __('This request was changed meanwhile. Please check it again.'),
                default => __('Sorry, something went wrong. Please try again.'),
            });

            return $this->redirect($back);
        }

        $this->notifyStudentAboutReferral(
            $referral,
            $appointment,
            'referral_offered',
            'Your request was passed to a colleague',
            (string)$colleague->name,
        );
        // Referral notice for the colleague.
        $this->notifyCounselor(
            (int)$colleague->id,
            'referral_received',
            'A colleague referred a request to you',
            $appointment,
            [
                'counselor' => (string)$this->Authentication->getIdentity()->get('name'),
                'student' => (string)$appointment->student->name,
            ],
            '/counselor#referrals',
        );
        $this->notice('success', __('The request was passed to {0}. You will be told when they answer.', (string)$colleague->name));

        return $this->redirect($back);
    }

    /** Take back a referral the colleague has not answered yet. */
    public function withdraw(string $id)
    {
        $this->request->allowMethod(['post']);

        $Referrals = $this->fetchTable('Referrals');
        $referral = $Referrals->find()
            ->contain(['ToCounselors', 'Appointments'])
            ->where(['Referrals.id' => (int)$id, 'Referrals.from_counselor_id' => $this->counselorId()])
            ->first();
        if (!$referral instanceof Referral) {
            throw new NotFoundException();
        }
        $back = '/counselor/appointments?appt=' . $referral->appointment_id;

        if (!$referral->status->isOpen()) {
            $this->notice('error', __('This referral has already been answered.'));

            return $this->redirect($back);
        }

        $referral->status = ReferralStatus::Cancelled;
        $referral->responded_at = DateTime::now();
        if (!$Referrals->save($referral)) {
            $this->notice('error', __('Sorry, something went wrong. Please try again.'));

            return $this->redirect($back);
        }

        $this->notifyStudentAboutReferral(
            $referral,
            $referral->appointment,
            'referral_withdrawn',
            'Your counselor will keep your request',
            (string)$referral->to_counselor->name,
        );
        $this->notice('success', __('The referral was withdrawn. The request is yours again.'));

        return $this->redirect($back);
    }

    /**
     * The colleague agrees to take the request. The student is then asked to agree;
     * the request stays with the referring counselor until the student answers.
     */
    public function accept(string $id)
    {
        $this->request->allowMethod(['post']);

        $me = $this->counselorId();
        $referral = $this->openReferralForMe((int)$id);
        if ($referral === null) {
            return $this->redirect('/counselor#referrals');
        }
        if ($referral->status !== ReferralStatus::Pending) {
            $this->notice('error', __('This referral has already been answered or withdrawn.'));

            return $this->redirect('/counselor#referrals');
        }
        $appointment = $referral->appointment;
        if (
            $appointment->status !== AppointmentStatus::Pending
            || $appointment->requested_start->isPast()
            || (int)$appointment->counselor_id !== (int)$referral->from_counselor_id
        ) {
            $this->notice('error', __('This request was changed meanwhile. It can no longer be taken.'));

            return $this->redirect('/counselor#referrals');
        }

        // The colleague must be free at that time.
        $busy = $this->fetchTable('Appointments')->find()
            ->where([
                'counselor_id' => $me,
                'requested_start' => $appointment->requested_start,
                'status IN' => [
                    AppointmentStatus::Pending->value,
                    AppointmentStatus::Approved->value,
                    AppointmentStatus::RescheduleProposed->value,
                ],
            ])
            ->count();
        if ($busy > 0) {
            $this->notice('error', __('You already have a session at this time, so you cannot take this request.'));

            return $this->redirect('/counselor#referrals');
        }

        $note = $this->replyNote();
        $referral->status = ReferralStatus::AwaitingStudent;
        $referral->counselor_note = $note;
        $referral->responded_at = DateTime::now();
        if (!$this->fetchTable('Referrals')->save($referral)) {
            $this->notice('error', __('Sorry, something went wrong. Please try again.'));

            return $this->redirect('/counselor#referrals');
        }

        $myName = (string)$this->Authentication->getIdentity()->get('name');
        $fromName = (string)$referral->from_counselor->name;

        // Ask the student to agree to the new counselor.
        $Notifications = $this->fetchTable('Notifications');
        $Notifications->save($Notifications->newEntity([
            'user_id' => $referral->student_id,
            'type' => 'referral_consent',
            'title' => 'Please confirm your new counselor',
            'body' => json_encode([
                'counselor' => $fromName,
                'other' => $myName,
                'when' => $appointment->requested_start->format('Y-m-d H:i:s'),
                'reference' => $appointment->reference,
                'note' => $note,
            ], JSON_UNESCAPED_UNICODE),
            'link' => '/student/referrals/' . (int)$referral->id,
        ]));
        $this->notifyCounselor(
            (int)$referral->from_counselor_id,
            'referral_accepted',
            'Your referral was accepted',
            $appointment,
            ['other' => $myName, 'student' => (string)$referral->student->name, 'note' => $note],
            '/counselor/appointments?appt=' . (int)$appointment->id,
        );
        $this->notice('success', __('Thank you. {0} has been asked to agree. You will be told when they answer.', (string)$referral->student->name));

        return $this->redirect('/counselor#referrals');
    }

    /** The colleague says no. The request goes back to the referring counselor. */
    public function decline(string $id)
    {
        $this->request->allowMethod(['post']);

        $referral = $this->openReferralForMe((int)$id);
        if ($referral === null) {
            return $this->redirect('/counselor#referrals');
        }
        if ($referral->status !== ReferralStatus::Pending) {
            $this->notice('error', __('This referral has already been answered or withdrawn.'));

            return $this->redirect('/counselor#referrals');
        }
        $note = $this->replyNote();

        $referral->status = ReferralStatus::Declined;
        $referral->counselor_note = $note;
        $referral->responded_at = DateTime::now();
        if (!$this->fetchTable('Referrals')->save($referral)) {
            $this->notice('error', __('Sorry, something went wrong. Please try again.'));

            return $this->redirect('/counselor#referrals');
        }

        $myName = (string)$this->Authentication->getIdentity()->get('name');
        $this->notifyCounselor(
            (int)$referral->from_counselor_id,
            'referral_declined',
            'Your referral was declined',
            $referral->appointment,
            ['other' => $myName, 'student' => (string)$referral->student->name, 'note' => $note],
            '/counselor/appointments?appt=' . $referral->appointment_id,
        );
        $this->notice('success', __('You declined the referral. The request went back to {0}.', (string)$referral->from_counselor->name));

        return $this->redirect('/counselor#referrals');
    }

    /**
     * A referral sent to me that I have not answered yet, with what the reply needs.
     * Shows a message and returns null when it is not (or no longer) open.
     */
    private function openReferralForMe(int $id): ?Referral
    {
        $referral = $this->fetchTable('Referrals')->find()
            ->contain(['Students', 'FromCounselors', 'Appointments'])
            ->where(['Referrals.id' => $id, 'Referrals.to_counselor_id' => $this->counselorId()])
            ->first();
        if (!$referral instanceof Referral) {
            throw new NotFoundException();
        }
        if (!$referral->status->isOpen()) {
            $this->notice('error', __('This referral has already been answered or withdrawn.'));

            return null;
        }

        return $referral;
    }

    /** The optional reply typed by the colleague, at most 500 characters. */
    private function replyNote(): ?string
    {
        $note = trim((string)$this->request->getData('counselor_note'));

        return $note === '' ? null : mb_substr($note, 0, 500);
    }

    /** Store an in-app notification for a counselor (referral notice). */
    private function notifyCounselor(
        int $userId,
        string $type,
        string $title,
        Appointment $appointment,
        array $details,
        string $link,
    ): void {
        $Notifications = $this->fetchTable('Notifications');
        $Notifications->save($Notifications->newEntity([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => json_encode($details + [
                'when' => $appointment->requested_start->format('Y-m-d H:i:s'),
                'reference' => $appointment->reference,
            ], JSON_UNESCAPED_UNICODE),
            'link' => $link,
        ]));
    }

    /** Store an in-app notification for the student. The link goes to the appointment page. */
    private function notifyStudentAboutReferral(
        Referral $referral,
        Appointment $appointment,
        string $type,
        string $title,
        string $otherCounselor,
    ): void {
        $Notifications = $this->fetchTable('Notifications');
        $Notifications->save($Notifications->newEntity([
            'user_id' => $referral->student_id,
            'type' => $type,
            'title' => $title,
            'body' => json_encode([
                'counselor' => (string)$this->Authentication->getIdentity()->get('name'),
                'other' => $otherCounselor,
                'reference' => $appointment->reference,
            ], JSON_UNESCAPED_UNICODE),
            'link' => '/student/sessions/' . $appointment->id,
        ]));
    }
}
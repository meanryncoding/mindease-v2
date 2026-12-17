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
 * A counselor asks a colleague to take over a pending request.
 *
 * Only the request itself and a short reason are passed on. The colleague accepts or declines.
 * While the colleague has not answered, the referring counselor cannot answer the request.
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
                            'status' => ReferralStatus::Pending->value,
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
<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Referral entity.
 *
 * Only the reason can be mass-assigned. Who is involved, the status and the colleague's reply
 * are set in controllers.
 *
 * @property int $id
 * @property int $student_id
 * @property int $from_counselor_id
 * @property int $to_counselor_id
 * @property int $appointment_id
 * @property string $reason
 * @property string|null $counselor_note
 * @property \App\Model\Enum\ReferralStatus $status
 * @property \Cake\I18n\DateTime|null $responded_at
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 * @property \App\Model\Entity\User $student
 * @property \App\Model\Entity\User $from_counselor
 * @property \App\Model\Entity\User $to_counselor
 * @property \App\Model\Entity\Appointment $appointment
 */
class Referral extends Entity
{
    protected array $_accessible = [
        'reason' => true,
    ];
}
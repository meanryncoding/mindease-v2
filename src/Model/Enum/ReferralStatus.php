<?php
declare(strict_types=1);

namespace App\Model\Enum;

/**
 * Life cycle of a referral: one counselor asks a colleague to take over a pending request.
 *
 * pending -> awaiting_student (the colleague agrees) | declined (the colleague says no)
 *         | cancelled (the referring counselor withdraws it)
 * awaiting_student -> accepted (the student agrees, the request moves to the colleague)
 *                   | student_declined (the student keeps their counselor) | cancelled
 */
enum ReferralStatus: string
{
    case Pending = 'pending';
    case AwaitingStudent = 'awaiting_student';
    case Accepted = 'accepted';
    case StudentDeclined = 'student_declined';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Waiting for the colleague'),
            self::AwaitingStudent => __('Waiting for the student'),
            self::Accepted => __('Accepted'),
            self::StudentDeclined => __('Student kept their counselor'),
            self::Declined => __('Declined'),
            self::Cancelled => __('Withdrawn'),
        };
    }

    /** CSS class used for the status chip. */
    public function chipClass(): string
    {
        return $this === self::Accepted ? 'chip chip-up' : 'chip';
    }

    /** True while the colleague or the student still has to answer. */
    public function isOpen(): bool
    {
        return $this === self::Pending || $this === self::AwaitingStudent;
    }

    /** Status values of referrals that are still open, for database queries. */
    public static function openValues(): array
    {
        return [self::Pending->value, self::AwaitingStudent->value];
    }
}
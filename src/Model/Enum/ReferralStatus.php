<?php
declare(strict_types=1);

namespace App\Model\Enum;

/**
 * Life cycle of a referral: one counselor asks a colleague to take over a pending request.
 *
 * pending -> accepted (the colleague takes the request) | declined (the colleague says no)
 *         | cancelled (the referring counselor withdraws it)
 */
enum ReferralStatus: string
{
    case Pending = 'pending';
    case Accepted = 'accepted';
    case Declined = 'declined';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Waiting for the colleague'),
            self::Accepted => __('Accepted'),
            self::Declined => __('Declined'),
            self::Cancelled => __('Withdrawn'),
        };
    }

    /** CSS class used for the status chip. */
    public function chipClass(): string
    {
        return $this === self::Accepted ? 'chip chip-up' : 'chip';
    }

    /** True while the colleague still has to answer. */
    public function isOpen(): bool
    {
        return $this === self::Pending;
    }
}
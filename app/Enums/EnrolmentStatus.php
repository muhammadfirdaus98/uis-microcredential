<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * The life of one enrolment. Paying again after it expires creates a new enrolment.
 */
enum EnrolmentStatus: string implements HasColor, HasLabel
{
    case PendingPayment = 'pending_payment';
    case PaymentReview = 'payment_review';
    case Active = 'active';
    case Completed = 'completed';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    /**
     * A student can only have one open enrolment per course.
     * Keep this list the same as open_course_id in the enrolments migration.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::PendingPayment, self::PaymentReview, self::Active];
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::PendingPayment => 'Not paid yet',
            self::PaymentReview => 'Payment check',
            self::Active => 'Studying',
            self::Completed => 'Completed',
            self::Expired => 'Access ended',
            self::Cancelled => 'Cancelled',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Completed => 'success',
            self::Active => 'primary',
            self::PendingPayment, self::PaymentReview => 'warning',
            self::Expired, self::Cancelled => 'gray',
        };
    }
}

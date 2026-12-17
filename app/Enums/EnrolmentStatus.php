<?php

namespace App\Enums;

/**
 * The life of one enrolment. Paying again after it expires creates a new enrolment.
 */
enum EnrolmentStatus: string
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
}

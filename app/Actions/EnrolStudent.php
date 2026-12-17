<?php

namespace App\Actions;

use App\Enums\EnrolmentStatus;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Puts a student into a course. A free course opens at once. A paid course
 * opens when Bendahari approves the payment, see ApprovePayment.
 */
class EnrolStudent
{
    public function __invoke(User $user, Course $course): Enrolment
    {
        $current = $user->enrolmentIn($course);

        if ($current?->hasAccess() || $current?->isAwaitingPayment()) {
            return $current;
        }

        // A course can be completed only once, see also EnrolmentController.
        if ($user->hasCompleted($course) || ! $course->canBeJoined()) {
            throw new LogicException('This course cannot be joined right now.');
        }

        try {
            return DB::transaction(function () use ($user, $course): Enrolment {
                // The old access ran out. Close it, because only one enrolment can be open.
                $user->enrolments()
                    ->whereBelongsTo($course)
                    ->where('status', EnrolmentStatus::Active)
                    ->where('access_until', '<=', now())
                    ->update(['status' => EnrolmentStatus::Expired]);

                // The fee is copied, so a later price change does not affect this student.
                $enrolment = new Enrolment(['course_id' => $course->id, 'fee' => $course->fee]);
                $enrolment->user()->associate($user);

                if ($course->isFree()) {
                    $enrolment->activate();
                } else {
                    $enrolment->no_refund_accepted_at = now();
                    $enrolment->save();
                }

                return $enrolment;
            });
        } catch (UniqueConstraintViolationException $exception) {
            // The button was pressed twice. The first click already did the work.
            return $user->enrolmentIn($course) ?? throw $exception;
        }
    }
}

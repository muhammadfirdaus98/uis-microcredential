<?php

namespace App\Console\Commands;

use App\Enums\EnrolmentStatus;
use App\Models\Enrolment;
use App\Notifications\AccessEnded;
use App\Notifications\AccessEndsSoon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

/**
 * Warns students 7 days and 1 day before their access ends, and closes the
 * enrolments whose time is up. Students who completed the course are left alone.
 *
 * The lessons do not wait for this: they close at the exact time by themselves,
 * see Enrolment::hasAccess().
 */
#[Signature('enrolments:expire')]
#[Description('Warn students before their course access ends, and close expired enrolments')]
class ExpireEnrolments extends Command
{
    public function handle(): int
    {
        // First 1 day, so a student never gets both emails at once after the scheduler was off.
        $warned = $this->sendWarnings(1) + $this->sendWarnings(7);
        $closed = $this->closeExpired();

        $this->info("Warned {$warned} student(s), closed {$closed} enrolment(s).");

        return self::SUCCESS;
    }

    private function sendWarnings(int $days): int
    {
        $sent = 0;

        Enrolment::query()
            ->where('status', EnrolmentStatus::Active)
            ->where('access_until', '>', now())
            ->where('access_until', '<=', now()->addDays($days))
            ->scopes(['notWarnedFor' => [$days]])
            ->withProgress()
            ->with('user')
            ->eachById(function (Enrolment $enrolment) use ($days, &$sent): void {
                // A course of one week would get "7 days left" right after the start.
                if ($enrolment->activated_at?->diffInDays($enrolment->access_until) <= $days) {
                    return;
                }

                // Only the run that really changes the row sends the email.
                $isMine = Enrolment::query()
                    ->whereKey($enrolment->id)
                    ->scopes(['notWarnedFor' => [$days]])
                    ->update(['warned_days_left' => $days]);

                if ($isMine === 1) {
                    $enrolment->user->notify(new AccessEndsSoon($enrolment, $enrolment->progressPercent()));
                    $sent++;
                }
            });

        return $sent;
    }

    private function closeExpired(): int
    {
        $closed = 0;

        Enrolment::query()
            ->where('status', EnrolmentStatus::Active)
            ->where('access_until', '<=', now())
            // An exam that is still open is scored first. The student may have passed.
            ->whereDoesntHave('quizAttempts', fn (Builder $query) => $query->scopes('inProgress'))
            ->with('user', 'course')
            ->eachById(function (Enrolment $enrolment) use (&$closed): void {
                $isMine = Enrolment::query()
                    ->whereKey($enrolment->id)
                    ->where('status', EnrolmentStatus::Active)
                    ->update(['status' => EnrolmentStatus::Expired]);

                if ($isMine === 1) {
                    $enrolment->user->notify(new AccessEnded($enrolment));
                    $closed++;
                }
            });

        return $closed;
    }
}

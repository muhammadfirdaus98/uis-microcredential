<?php

namespace App\Console\Commands;

use App\Actions\IssueCertificate;
use App\Enums\EnrolmentStatus;
use App\Models\Enrolment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * For students who finished before certificates and badges existed, or whose
 * topic became complete because a lesson was hidden or made optional.
 */
#[Signature('awards:sync')]
#[Description('Give certificates and badges that students earned but do not have yet')]
class SyncAwards extends Command
{
    public function handle(IssueCertificate $issueCertificate): int
    {
        $certificates = 0;

        Enrolment::query()
            ->where('status', EnrolmentStatus::Completed)
            ->whereDoesntHave('certificate')
            ->with('user', 'course')
            ->eachById(function (Enrolment $enrolment) use ($issueCertificate, &$certificates): void {
                $issueCertificate($enrolment);
                $certificates++;
            });

        Enrolment::query()
            ->whereIn('status', [EnrolmentStatus::Active, EnrolmentStatus::Completed])
            ->whereHas('completions')
            ->with('course.sections.activities', 'badges')
            ->eachById(function (Enrolment $enrolment): void {
                $enrolment->course->sections
                    ->whereNotIn('id', $enrolment->badges->pluck('section_id'))
                    ->each(fn ($topic) => $enrolment->awardBadge($topic));
            });

        $this->info("New certificates: {$certificates}. Badges are up to date.");

        return self::SUCCESS;
    }
}

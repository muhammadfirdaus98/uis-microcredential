<?php

namespace App\Console\Commands;

use App\Enums\EnrolmentStatus;
use App\Models\Enrolment;
use App\Models\Section;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * For students whose topic became complete because a lesson was hidden or made
 * optional. Certificates are not made here: the student confirms the name first.
 */
#[Signature('awards:sync')]
#[Description('Give badges that students earned but do not have yet')]
class SyncAwards extends Command
{
    public function handle(): int
    {
        Enrolment::query()
            ->whereIn('status', [EnrolmentStatus::Active, EnrolmentStatus::Completed])
            ->whereHas('completions')
            ->with('course.sections.activities', 'badges')
            ->eachById(function (Enrolment $enrolment): void {
                $enrolment->course->sections
                    ->whereNotIn('id', $enrolment->badges->pluck('section_id'))
                    ->each(fn (Section $topic) => $enrolment->awardBadge($topic));
            });

        $this->info('Badges are up to date.');

        return self::SUCCESS;
    }
}

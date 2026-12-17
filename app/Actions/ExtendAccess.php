<?php

namespace App\Actions;

use App\Enums\EnrolmentStatus;
use App\Models\Enrolment;
use App\Notifications\AccessExtended;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Gives a student more time, for example after being sick. Also opens an
 * enrolment again that has ended, with all progress. Returns false when the
 * student completed the course or enrolled again in the meantime.
 */
class ExtendAccess
{
    public function __invoke(Enrolment $enrolment, CarbonInterface $until): bool
    {
        return DB::transaction(function () use ($enrolment, $until): bool {
            $enrolment = Enrolment::query()->lockForUpdate()->findOrFail($enrolment->id);

            if (! $enrolment->canBeExtended()) {
                return false;
            }

            $enrolment->status = EnrolmentStatus::Active;
            $enrolment->access_until = $until->toImmutable();
            $enrolment->warned_days_left = null; // warn again before the new date
            $enrolment->save();

            $enrolment->user->notify((new AccessExtended($enrolment))->afterCommit());

            return true;
        });
    }
}

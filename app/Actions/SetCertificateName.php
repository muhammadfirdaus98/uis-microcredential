<?php

namespace App\Actions;

use App\Models\Certificate;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Saves the full name of a student, also on certificates they already have.
 */
class SetCertificateName
{
    public function __invoke(User $user, string $name): void
    {
        DB::transaction(function () use ($user, $name): void {
            $user->studentProfile()->updateOrCreate([], ['certificate_name' => $name]);
            $user->unsetRelation('studentProfile');

            Certificate::query()
                ->whereRelation('enrolment', 'user_id', $user->id)
                ->update(['student_name' => $name]);
        });
    }
}

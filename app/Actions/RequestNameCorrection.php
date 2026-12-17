<?php

namespace App\Actions;

use App\Enums\NameRequestStatus;
use App\Enums\UserRole;
use App\Models\NameRequest;
use App\Models\User;
use App\Notifications\NameCorrectionRequested;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * The name is locked, so an admin checks the new one first.
 */
class RequestNameCorrection
{
    public function __invoke(User $user, string $newName): NameRequest
    {
        $request = DB::transaction(function () use ($user, $newName): NameRequest {
            // One open request per student, also after a double click.
            User::query()->lockForUpdate()->findOrFail($user->id);

            $request = $user->nameRequests()->where('status', NameRequestStatus::Pending)->firstOrNew();
            $request->old_name = $user->certificateName();
            $request->new_name = $newName;
            $request->save();

            return $request;
        });

        // Changing an open request does not send another email.
        if ($request->wasRecentlyCreated) {
            Notification::send(
                User::query()->where('role', UserRole::Admin)->whereNotNull('email_verified_at')->get(),
                new NameCorrectionRequested($request),
            );
        }

        return $request;
    }
}

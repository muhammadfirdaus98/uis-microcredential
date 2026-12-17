<?php

namespace App\Actions;

use App\Enums\EnrolmentStatus;
use App\Enums\NameRequestStatus;
use App\Models\NameRequest;
use App\Models\User;
use App\Notifications\NameCorrectionReviewed;
use Illuminate\Support\Facades\DB;

/**
 * An admin approves or rejects a new name. Returns false when someone else
 * already did.
 */
class ReviewNameRequest
{
    public function __construct(
        private SetCertificateName $setName,
        private IssueCertificate $issueCertificate,
    ) {}

    public function approve(NameRequest $request, User $admin): bool
    {
        return $this->review($request, $admin, function (NameRequest $request): void {
            $request->status = NameRequestStatus::Approved;
            $request->save();

            ($this->setName)($request->user, $request->new_name);

            // The student already said that this name is correct, so the certificates
            // that were waiting for it can be made now.
            $request->user->enrolments()
                ->where('status', EnrolmentStatus::Completed)
                ->get()
                ->each(fn ($enrolment) => ($this->issueCertificate)($enrolment));
        });
    }

    public function reject(NameRequest $request, User $admin, string $reason): bool
    {
        return $this->review($request, $admin, function (NameRequest $request) use ($reason): void {
            $request->status = NameRequestStatus::Rejected;
            $request->reject_reason = $reason;
            $request->save();
        });
    }

    /**
     * @param  callable(NameRequest): void  $decide
     */
    private function review(NameRequest $request, User $admin, callable $decide): bool
    {
        return DB::transaction(function () use ($request, $admin, $decide): bool {
            $request = NameRequest::query()->lockForUpdate()->find($request->id);

            if (! $request?->isPending()) {
                return false;
            }

            $request->reviewed_by = $admin->id;
            $request->reviewed_at = now();
            $decide($request);

            $request->user->notify((new NameCorrectionReviewed($request))->afterCommit());

            return true;
        });
    }
}

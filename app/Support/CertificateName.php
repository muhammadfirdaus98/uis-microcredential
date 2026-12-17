<?php

namespace App\Support;

use App\Enums\NameRequestStatus;
use App\Models\NameRequest;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * The rules for the full name that is printed on a certificate.
 */
class CertificateName
{
    /**
     * Letters only, so nobody types an IC number here. Names such as
     * "Siti Nur'ain A/P Raju @ Maria" are fine.
     *
     * @return list<string>
     */
    public static function rules(): array
    {
        return ['required', 'string', 'min:2', 'max:100', "regex:/^\\p{Latin}[\\p{Latin}\\p{M}\\s.,'’‘`\\/@()-]*$/u"];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'certificate_name.required' => __('Type your full name.'),
            'certificate_name.regex' => __('Use only the letters in your name, without numbers.'),
        ];
    }

    public static function clean(mixed $name): mixed
    {
        return is_string($name) ? Str::squish($name) : $name;
    }

    /**
     * What the student pages need to show the name and the form.
     *
     * @return array{current: string|null, canEdit: bool, requested: string|null, rejectReason: string|null}
     */
    public static function summary(User $user): array
    {
        $request = NameRequest::query()->whereBelongsTo($user)->latest('id')->first();

        return [
            'current' => $user->studentProfile?->certificate_name,
            'canEdit' => $user->canEditCertificateName(),
            'requested' => $request?->isPending() ? $request->new_name : null,
            'rejectReason' => $request?->status === NameRequestStatus::Rejected && $request->reviewed_at?->gt(now()->subMonth()) ? $request->reject_reason : null,
        ];
    }
}

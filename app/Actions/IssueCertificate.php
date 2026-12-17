<?php

namespace App\Actions;

use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Enrolment;
use App\Notifications\CertificateReady;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gives a student the certificate for a completed course, once, after the name
 * is confirmed. Returns null when there is nothing to give.
 */
class IssueCertificate
{
    // No 0, O, 1 or I, because people mix them up when they type the code.
    private const string CODE_LETTERS = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public function __invoke(Enrolment $enrolment): ?Certificate
    {
        return DB::transaction(function () use ($enrolment): ?Certificate {
            $enrolment = Enrolment::query()->lockForUpdate()->findOrFail($enrolment->id);
            $certificate = $enrolment->certificate;

            if (! $enrolment->needsCertificate()) {
                return $certificate?->isValid() ? $certificate : null;
            }

            // A cancelled one comes back here when the student passed the exam again.
            $certificate ??= $this->newCertificate($enrolment);

            $certificate->student_name = $enrolment->user->certificateName();
            $certificate->course_title = $enrolment->course->title;
            $certificate->certificate_template_id = CertificateTemplate::current()?->id;
            $certificate->issued_at = now();
            $certificate->restoreValidity();

            $enrolment->user->notify((new CertificateReady($certificate))->afterCommit());

            return $certificate;
        });
    }

    private function newCertificate(Enrolment $enrolment): Certificate
    {
        $certificate = new Certificate;
        $certificate->enrolment_id = $enrolment->id;
        $certificate->verify_code = $this->newCode();

        // The number is made from the id, so two students can never get the same one.
        $certificate->serial_no = (string) Str::uuid();
        $certificate->student_name = $enrolment->user->certificateName();
        $certificate->course_title = $enrolment->course->title;
        $certificate->issued_at = now();
        $certificate->save();

        $year = now()->timezone('Asia/Kuala_Lumpur')->year;
        $certificate->serial_no = sprintf('UIS-MC-%d-%05d', $year, $certificate->id);

        return $certificate;
    }

    private function newCode(): string
    {
        $code = '';

        for ($i = 0; $i < 12; $i++) {
            $code .= self::CODE_LETTERS[random_int(0, strlen(self::CODE_LETTERS) - 1)];
        }

        return $code;
    }
}

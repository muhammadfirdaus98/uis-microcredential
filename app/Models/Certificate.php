<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Issued once, after the student passes the final exam. It never expires, but
 * an admin can cancel one that was issued by mistake.
 *
 * @property int $id
 * @property int $enrolment_id
 * @property int|null $certificate_template_id
 * @property string $serial_no
 * @property string $verify_code
 * @property string $student_name
 * @property string $course_title
 * @property CarbonImmutable $issued_at
 * @property CarbonImmutable|null $revoked_at
 * @property string|null $revoke_reason
 * @property int|null $revoked_by
 */
#[Fillable(['student_name', 'course_title'])]
class Certificate extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Enrolment, $this>
     */
    public function enrolment(): BelongsTo
    {
        return $this->belongsTo(Enrolment::class);
    }

    /**
     * @return BelongsTo<CertificateTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(CertificateTemplate::class, 'certificate_template_id');
    }

    public function isValid(): bool
    {
        return $this->revoked_at === null;
    }

    public function cancel(string $reason, ?User $by = null): void
    {
        $this->revoked_at = now();
        $this->revoke_reason = $reason;
        $this->revoked_by = $by?->id;
        $this->save();
    }

    public function restoreValidity(): void
    {
        $this->revoked_at = null;
        $this->revoke_reason = null;
        $this->revoked_by = null;
        $this->save();
    }

    /**
     * The address in the QR code. Always the official address from APP_URL.
     */
    public function verifyUrl(): string
    {
        return self::verifyUrlFor($this->verify_code);
    }

    public static function verifyUrlFor(string $code): string
    {
        return rtrim(config()->string('app.url'), '/').route('verify.show', ['code' => self::formatCode($code)], absolute: false);
    }

    /**
     * In groups of four, so it is easy to read and type: ABCD-EFGH-JKLM.
     */
    public static function formatCode(string $code): string
    {
        return implode('-', str_split($code, 4));
    }
}

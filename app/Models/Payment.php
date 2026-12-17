<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $enrolment_id
 * @property string $amount
 * @property PaymentMethod $method
 * @property string|null $receipt_path
 * @property string|null $receipt_hash
 * @property PaymentStatus $status
 * @property int|null $reviewed_by
 * @property CarbonImmutable|null $reviewed_at
 * @property string|null $reject_reason
 * @property CarbonImmutable|null $created_at
 *
 * status and the review fields are not fillable on purpose: only Bendahari or
 * the payment gateway may confirm a payment.
 */
#[Fillable(['enrolment_id', 'amount', 'method', 'receipt_path', 'receipt_hash'])]
class Payment extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'method' => 'manual',
        'status' => 'pending',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'reviewed_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isWaiting(): bool
    {
        return $this->status === PaymentStatus::Submitted;
    }

    /**
     * Whether the same file was already sent for another enrolment.
     */
    public function hasReusedReceipt(): bool
    {
        return $this->receipt_hash !== null && self::query()
            ->where('receipt_hash', $this->receipt_hash)
            ->where('enrolment_id', '!=', $this->enrolment_id)
            ->exists();
    }
}

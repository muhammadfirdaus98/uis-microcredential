<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Pending and Failed are for online payments, Submitted and Rejected for receipts.
 */
enum PaymentStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Submitted = 'submitted';
    case Verified = 'verified';
    case Rejected = 'rejected';
    case Failed = 'failed';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Submitted => 'Waiting',
            self::Verified => 'Approved',
            self::Rejected => 'Rejected',
            self::Failed => 'Failed',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Submitted => 'warning',
            self::Verified => 'success',
            self::Rejected, self::Failed => 'danger',
        };
    }
}

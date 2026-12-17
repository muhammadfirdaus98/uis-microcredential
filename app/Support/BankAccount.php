<?php

namespace App\Support;

/**
 * Where students transfer the course fee, see config/payment.php.
 */
final readonly class BankAccount
{
    private function __construct(
        public string $bankName,
        public string $accountName,
        public string $accountNumber,
    ) {}

    /**
     * Null until all three details are filled in.
     */
    public static function current(): ?self
    {
        $details = config()->array('payment.bank');

        if (blank($details['name']) || blank($details['account_name']) || blank($details['account_number'])) {
            return null;
        }

        return new self((string) $details['name'], (string) $details['account_name'], (string) $details['account_number']);
    }
}

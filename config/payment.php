<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Bank Account
    |--------------------------------------------------------------------------
    |
    | Students transfer the course fee to this account. It is set in the .env
    | file and not in the admin panel, so nobody with a stolen login can send
    | the money somewhere else. Paid courses stay closed until it is filled in.
    |
    */

    'bank' => [
        'name' => env('PAYMENT_BANK_NAME'),
        'account_name' => env('PAYMENT_ACCOUNT_NAME'),
        'account_number' => env('PAYMENT_ACCOUNT_NUMBER'),
    ],

];

<?php

namespace App\Enums;

/**
 * Manual = the student uploads a receipt. Online = payment gateway.
 */
enum PaymentMethod: string
{
    case Manual = 'manual';
    case Online = 'online';
}

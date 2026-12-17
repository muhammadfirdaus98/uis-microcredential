<?php

namespace App\Enums;

/**
 * An attempt is scored by the server when it is submitted.
 */
enum AttemptStatus: string
{
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
}

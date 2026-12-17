<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * What a lecturer does in one particular course.
 */
enum CourseStaffRole: string implements HasLabel
{
    case Coordinator = 'coordinator';
    case Instructor = 'instructor';

    public function getLabel(): string
    {
        return match ($this) {
            self::Coordinator => 'Coordinator',
            self::Instructor => 'Instructor',
        };
    }
}

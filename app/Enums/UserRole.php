<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Everyone registers as a student. An admin gives out the other roles.
 */
enum UserRole: string implements HasColor, HasLabel
{
    case Student = 'student';
    case Lecturer = 'lecturer';
    case Finance = 'finance';
    case Admin = 'admin';

    public function getLabel(): string
    {
        return match ($this) {
            self::Student => 'Student',
            self::Lecturer => 'Lecturer',
            self::Finance => 'Bendahari',
            self::Admin => 'Admin (PP / ID)',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Student => 'gray',
            self::Lecturer => 'info',
            self::Finance => 'warning',
            self::Admin => 'success',
        };
    }
}

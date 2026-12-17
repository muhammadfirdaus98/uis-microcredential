<?php

namespace App\Enums;

use BackedEnum;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * What a topic can hold. A heading is not a lesson: it starts a sub-section,
 * and groups everything below it until the next heading.
 */
enum ActivityType: string implements HasColor, HasIcon, HasLabel
{
    case Heading = 'heading';
    case Video = 'video';
    case Pdf = 'pdf';
    case Reading = 'reading';
    case Quiz = 'quiz';

    public function getLabel(): string
    {
        return match ($this) {
            self::Heading => 'Sub-section heading',
            self::Video => 'Video (YouTube)',
            self::Pdf => 'Notes (PDF)',
            self::Reading => 'Notes (text)',
            self::Quiz => 'Quiz',
        };
    }

    public function getIcon(): BackedEnum
    {
        return match ($this) {
            self::Heading => Heroicon::OutlinedBars3BottomLeft,
            self::Video => Heroicon::OutlinedPlayCircle,
            self::Pdf => Heroicon::OutlinedDocumentArrowDown,
            self::Reading => Heroicon::OutlinedDocumentText,
            self::Quiz => Heroicon::OutlinedClipboardDocumentCheck,
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Heading => 'gray',
            self::Video => 'danger',
            self::Pdf => 'info',
            self::Reading => 'success',
            self::Quiz => 'warning',
        };
    }
}

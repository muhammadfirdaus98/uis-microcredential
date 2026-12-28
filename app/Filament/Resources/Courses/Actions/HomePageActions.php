<?php

namespace App\Filament\Resources\Courses\Actions;

use App\Enums\CourseStatus;
use App\Models\Course;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Choose the course on the large card of the home page. Admin only.
 */
class HomePageActions
{
    /**
     * @return array<Action>
     */
    public static function make(): array
    {
        return [
            Action::make('feature')
                ->label('Show large on home page')
                ->icon(Heroicon::OutlinedStar)
                ->color('gray')
                ->authorize('publish')
                ->visible(fn (Course $record): bool => $record->status === CourseStatus::Published && ! $record->isFeatured())
                ->requiresConfirmation()
                ->modalDescription(function (): string {
                    $current = Course::query()->whereNotNull('featured_at')->value('title');

                    return $current
                        ? "This replaces \"{$current}\" on the large card."
                        : 'This course gets the large card at the top of the course section.';
                })
                ->action(function (Course $record): void {
                    $record->feature();

                    Notification::make()->success()->title('Now large on the home page')->send();
                }),

            Action::make('unfeature')
                ->label('Remove from large card')
                ->icon(Heroicon::Star)
                ->color('gray')
                ->authorize('publish')
                ->visible(fn (Course $record): bool => $record->isFeatured())
                ->requiresConfirmation()
                ->modalDescription('The home page shows the newest course large again.')
                ->action(function (Course $record): void {
                    $record->unfeature();

                    Notification::make()->success()->title('Removed from the large card')->send();
                }),
        ];
    }
}

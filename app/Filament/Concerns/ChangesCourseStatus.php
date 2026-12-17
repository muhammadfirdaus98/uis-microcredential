<?php

namespace App\Filament\Concerns;

use App\Enums\CourseStatus;
use App\Models\Course;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * The publish, unpublish and archive buttons on the course pages. Admin only.
 */
trait ChangesCourseStatus
{
    /**
     * @return array<Action>
     */
    protected function getCourseStatusActions(): array
    {
        return [
            Action::make('publish')
                ->icon(Heroicon::OutlinedRocketLaunch)
                ->color('success')
                ->authorize('publish')
                ->visible(fn (Course $record): bool => $record->status !== CourseStatus::Published)
                ->requiresConfirmation()
                ->modalDescription('Students will see this course and can enrol. Lecturers can no longer change it.')
                ->action(function (Course $record): void {
                    $problems = $record->publishingProblems();

                    if ($problems !== []) {
                        $list = collect($problems)->map(fn (string $problem): string => '<li>'.e($problem).'</li>')->implode('');

                        Notification::make()
                            ->danger()
                            ->title('Not ready to publish')
                            ->body(new HtmlString("<ul>{$list}</ul>"))
                            ->persistent()
                            ->send();

                        return;
                    }

                    $record->publish(auth()->user());

                    Notification::make()->success()->title('Course published')->send();
                }),

            Action::make('unpublish')
                ->label('Back to draft')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray')
                ->authorize('publish')
                ->visible(fn (Course $record): bool => $record->status !== CourseStatus::Draft)
                ->requiresConfirmation()
                ->modalDescription('New students can no longer find this course. Students already enrolled keep their access.')
                ->action(fn (Course $record) => $this->setCourseStatus($record, CourseStatus::Draft)),

            Action::make('archive')
                ->icon(Heroicon::OutlinedArchiveBox)
                ->color('warning')
                ->authorize('publish')
                ->visible(fn (Course $record): bool => $record->status === CourseStatus::Published)
                ->requiresConfirmation()
                ->modalDescription('Use this when the course is no longer offered. Students already enrolled keep their access.')
                ->action(fn (Course $record) => $this->setCourseStatus($record, CourseStatus::Archived)),
        ];
    }

    private function setCourseStatus(Course $course, CourseStatus $status): void
    {
        $course->status = $status;
        $course->save();

        Notification::make()->success()->title("Course is now: {$status->getLabel()}")->send();
    }
}

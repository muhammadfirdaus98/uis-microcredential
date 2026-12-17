<?php

namespace App\Filament\Resources\Quizzes\Pages;

use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\Quizzes\QuizResource;
use App\Models\Quiz;
use Filament\Resources\Pages\EditRecord;

/**
 * @method Quiz getRecord()
 */
class EditQuiz extends EditRecord
{
    protected static string $resource = QuizResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->activity->title;
    }

    /**
     * @return array<string>
     */
    public function getBreadcrumbs(): array
    {
        $section = $this->getRecord()->activity->section;

        return [
            CourseResource::getUrl() => 'Courses',
            CourseResource::contentUrl($section->course) => $section->course->title,
            $section->title,
            $this->getTitle(),
        ];
    }
}

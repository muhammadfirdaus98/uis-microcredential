<?php

namespace App\Filament\Resources\Quizzes\Pages;

use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\Quizzes\QuizResource;
use App\Models\Quiz;
use Filament\Resources\Pages\ViewRecord;

/**
 * @method Quiz getRecord()
 */
class ViewQuiz extends ViewRecord
{
    protected static string $resource = QuizResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->activity->title;
    }

    public function getSubheading(): ?string
    {
        return $this->getRecord()->isLocked()
            ? 'Students have already attempted this quiz, so it can no longer be changed. To edit it after a test run, delete the test attempts under Results.'
            : null;
    }

    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Questions';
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

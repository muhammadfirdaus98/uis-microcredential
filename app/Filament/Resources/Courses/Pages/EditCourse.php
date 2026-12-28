<?php

namespace App\Filament\Resources\Courses\Pages;

use App\Filament\Concerns\ChangesCourseStatus;
use App\Filament\Resources\Courses\Actions\HomePageActions;
use App\Filament\Resources\Courses\CourseResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCourse extends EditRecord
{
    use ChangesCourseStatus;

    protected static string $resource = CourseResource::class;

    /**
     * Show the form as the first tab, next to Sections, Outcomes and Lecturers.
     */
    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        return true;
    }

    public function getContentTabLabel(): ?string
    {
        return 'Details';
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->getCourseStatusActions(),
            ...HomePageActions::make(),
            DeleteAction::make(),
        ];
    }
}

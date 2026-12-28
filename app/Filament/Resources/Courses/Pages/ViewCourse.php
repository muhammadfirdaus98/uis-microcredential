<?php

namespace App\Filament\Resources\Courses\Pages;

use App\Filament\Concerns\ChangesCourseStatus;
use App\Filament\Resources\Courses\Actions\HomePageActions;
use App\Filament\Resources\Courses\CourseResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCourse extends ViewRecord
{
    use ChangesCourseStatus;

    protected static string $resource = CourseResource::class;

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
            EditAction::make(),
        ];
    }
}

<?php

namespace App\Filament\Resources\Courses\Pages;

use App\Filament\Resources\Courses\CourseResource;
use App\Models\Course;
use Filament\Resources\Pages\CreateRecord;

/**
 * @method Course getRecord()
 */
class CreateCourse extends CreateRecord
{
    protected static string $resource = CourseResource::class;

    protected static bool $canCreateAnother = false;

    /**
     * Go straight to the Content tab, where the topics are added.
     */
    protected function getRedirectUrl(): string
    {
        return CourseResource::contentUrl($this->getRecord());
    }
}

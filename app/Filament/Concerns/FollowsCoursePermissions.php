<?php

namespace App\Filament\Concerns;

use App\Models\Course;
use App\Models\Section;

/**
 * Makes the lists inside a course read-only for anyone who may not change the
 * course, for example a lecturer after the course is published.
 */
trait FollowsCoursePermissions
{
    public function isReadOnly(): bool
    {
        $owner = $this->getOwnerRecord();
        $course = $owner instanceof Section ? $owner->course : $owner;

        return parent::isReadOnly()
            || ! $course instanceof Course
            || ! auth()->user()->can('update', $course);
    }
}

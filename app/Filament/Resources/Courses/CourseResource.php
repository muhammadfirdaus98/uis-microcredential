<?php

namespace App\Filament\Resources\Courses;

use App\Enums\UserRole;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Filament\Resources\Courses\Pages\ViewCourse;
use App\Filament\Resources\Courses\RelationManagers\BadgesRelationManager;
use App\Filament\Resources\Courses\RelationManagers\OutcomesRelationManager;
use App\Filament\Resources\Courses\RelationManagers\SectionsRelationManager;
use App\Filament\Resources\Courses\RelationManagers\StaffRelationManager;
use App\Filament\Resources\Courses\RelationManagers\StudentsRelationManager;
use App\Filament\Resources\Courses\Schemas\CourseForm;
use App\Filament\Resources\Courses\Tables\CoursesTable;
use App\Models\Course;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return CourseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CoursesTable::configure($table);
    }

    /**
     * Lecturers only see the courses they are assigned to.
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()
            ->unless(
                $user->hasRole(UserRole::Admin),
                fn (Builder $query) => $query->whereHas('staff', fn (Builder $query) => $query->whereKey($user->id)),
            );
    }

    public static function getRelations(): array
    {
        return [
            SectionsRelationManager::class,
            OutcomesRelationManager::class,
            BadgesRelationManager::class,
            StaffRelationManager::class,
            StudentsRelationManager::class,
        ];
    }

    /**
     * The Content tab of a course: editable when the user may change it.
     */
    public static function contentUrl(Course $course): string
    {
        $page = auth()->user()->can('update', $course) ? 'edit' : 'view';

        return static::getUrl($page, ['record' => $course, 'relation' => 0]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourses::route('/'),
            'create' => CreateCourse::route('/create'),
            'view' => ViewCourse::route('/{record}'),
            'edit' => EditCourse::route('/{record}/edit'),
        ];
    }
}

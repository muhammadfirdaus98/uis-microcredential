<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Enums\CourseStaffRole;
use App\Enums\UserRole;
use App\Filament\Concerns\FollowsCoursePermissions;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who teaches the course. Only an admin sees this tab (UserPolicy::viewAny).
 */
class StaffRelationManager extends RelationManager
{
    use FollowsCoursePermissions;

    protected static string $relationship = 'staff';

    protected static ?string $title = 'Lecturers';

    protected static ?string $modelLabel = 'lecturer';

    protected static ?string $inverseRelationship = 'taughtCourses';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('email'),
                TextColumn::make('pivot.role')->label('Role in this course')->badge(),
            ])
            ->paginated(false)
            ->emptyStateDescription('Give a user the Lecturer role under Users first, then add them here.')
            ->headerActions([
                AttachAction::make()
                    ->label('Add lecturer')
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['name', 'email'])
                    ->recordSelectOptionsQuery(fn (Builder $query): Builder => $query->where('users.role', UserRole::Lecturer))
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Select::make('role')
                            ->label('Role in this course')
                            ->options(CourseStaffRole::class)
                            ->default(CourseStaffRole::Instructor)
                            ->selectablePlaceholder(false)
                            ->required(),
                    ]),
            ])
            ->recordActions([
                DetachAction::make()->label('Remove'),
            ]);
    }
}

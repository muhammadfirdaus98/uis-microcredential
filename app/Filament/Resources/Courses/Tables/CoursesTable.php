<?php

namespace App\Filament\Resources\Courses\Tables;

use App\Enums\CourseStatus;
use App\Filament\Resources\Courses\Actions\HomePageActions;
use App\Filament\Resources\Courses\CourseResource;
use App\Models\Course;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CoursesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->searchable()->sortable(),
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->description(fn (Course $record): ?string => match (true) {
                        ! $record->isFeatured() => null,
                        $record->status === CourseStatus::Published => 'Large on the home page',
                        default => 'Large on the home page once it is published',
                    }),
                TextColumn::make('status')->badge(),
                TextColumn::make('fee')->money('MYR', locale: 'ms_MY')->sortable(),
                TextColumn::make('duration_weeks')
                    ->label('Access')
                    ->suffix(' weeks')
                    ->placeholder('No limit')
                    ->toggleable(),
                TextColumn::make('enrolments_count')
                    ->label('Students')
                    ->counts('enrolments')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options(CourseStatus::class),
            ])
            // Open the editor directly. Only people who cannot edit get the read-only page.
            ->recordUrl(fn (Course $record): string => CourseResource::contentUrl($record))
            ->recordActions([
                ViewAction::make()->hidden(fn (Course $record): bool => auth()->user()->can('update', $record)),
                EditAction::make(),
                ActionGroup::make(HomePageActions::make()),
            ]);
    }
}

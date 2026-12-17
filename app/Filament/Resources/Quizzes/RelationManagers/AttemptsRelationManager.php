<?php

namespace App\Filament\Resources\Quizzes\RelationManagers;

use App\Actions\DeleteQuizAttempt;
use App\Enums\UserRole;
use App\Filament\Resources\Quizzes\Pages\ViewQuiz;
use App\Models\QuizAttempt;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Who took the quiz, and the scores.
 */
class AttemptsRelationManager extends RelationManager
{
    protected static string $relationship = 'attempts';

    protected static ?string $title = 'Results';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        // The quiz can only be edited before the first attempt, so there is nothing to show there.
        return $pageClass === ViewQuiz::class && auth()->user()->can('view', $ownerRecord);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('enrolment.user'))
            ->columns([
                TextColumn::make('enrolment.user.name')->label('Student')->searchable(),
                TextColumn::make('enrolment.user.email')->label('Email')->searchable(),
                TextColumn::make('attempt_no')->label('Attempt'),
                TextColumn::make('score')->suffix('%')->placeholder('In progress')->sortable(),
                IconColumn::make('passed')->boolean(),
                TextColumn::make('submitted_at')->label('Submitted')->dateTime('j M Y, g:i A')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                TernaryFilter::make('passed'),
            ])
            ->emptyStateHeading('No attempts yet')
            ->recordActions([
                Action::make('deleteAttempt')
                    ->label('Delete')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->authorize(fn (): bool => auth()->user()->hasRole(UserRole::Admin))
                    ->requiresConfirmation()
                    ->modalHeading('Delete this attempt?')
                    ->modalDescription('Use this for test attempts, or to give a student one more try. The answers and the score are removed. If it was a pass, the student must pass again.')
                    ->action(fn (QuizAttempt $record, DeleteQuizAttempt $delete) => $delete($record)),
            ]);
    }
}

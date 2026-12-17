<?php

namespace App\Filament\Resources\Quizzes;

use App\Filament\Resources\Quizzes\Pages\EditQuiz;
use App\Filament\Resources\Quizzes\Pages\ViewQuiz;
use App\Filament\Resources\Quizzes\RelationManagers\AttemptsRelationManager;
use App\Filament\Resources\Quizzes\Schemas\QuizForm;
use App\Models\Quiz;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;

/**
 * Opened from the Content tab of a course, so it has no menu item and no list page of its own.
 */
class QuizResource extends Resource
{
    protected static ?string $model = Quiz::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static bool $isGloballySearchable = false;

    public static function form(Schema $schema): Schema
    {
        return QuizForm::configure($schema);
    }

    public static function getRelations(): array
    {
        return [
            AttemptsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'view' => ViewQuiz::route('/{record}'),
            'edit' => EditQuiz::route('/{record}/edit'),
        ];
    }
}

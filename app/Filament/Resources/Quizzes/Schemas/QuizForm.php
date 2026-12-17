<?php

namespace App\Filament\Resources\Quizzes\Schemas;

use App\Models\Quiz;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class QuizForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Settings')
                    ->columns(2)
                    ->schema([
                        Toggle::make('is_final_exam')
                            ->label('This is the final exam')
                            ->helperText('Passing it gives the student the certificate. Each course has one.')
                            ->rule(fn (Quiz $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                if ($value && self::otherFinalExamExists($record)) {
                                    $fail('This course already has a final exam.');
                                }
                            })
                            ->inline(false),
                        TextInput::make('pass_mark')
                            ->suffix('%')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(100)
                            ->required(),
                        TextInput::make('time_limit_minutes')
                            ->label('Time limit')
                            ->suffix('minutes')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(600)
                            ->helperText('Leave empty for no limit.'),
                        TextInput::make('max_attempts')
                            ->label('Attempts allowed')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(100)
                            ->helperText('Leave empty for unlimited attempts.'),
                    ]),

                Repeater::make('questions')
                    ->relationship('questions')
                    ->orderColumn('sort_order')
                    ->defaultItems(0)
                    ->addActionLabel('Add question')
                    ->collapsible()
                    ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                    ->columns(4)
                    ->schema([
                        Textarea::make('question')
                            ->required()
                            ->rows(2)
                            ->maxLength(2000)
                            ->columnSpan(3),
                        TextInput::make('marks')
                            ->numeric()
                            ->minValue(0.5)
                            ->maxValue(100)
                            ->default(1)
                            ->required(),
                        Repeater::make('options')
                            ->label('Answers')
                            ->helperText('Turn on the one correct answer. For true or false, add two answers.')
                            // is_correct is hidden on the model so students never receive it.
                            // This form is the one place that needs it.
                            ->relationship('options', fn (Builder $query): Builder => $query->afterQuery(
                                fn (Collection $options): Collection => $options->makeVisible('is_correct'),
                            ))
                            ->orderColumn('sort_order')
                            ->defaultItems(2)
                            ->minItems(2)
                            ->maxItems(6)
                            ->addActionLabel('Add answer')
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (collect(is_array($value) ? $value : [])->where('is_correct', true)->count() !== 1) {
                                    $fail('Choose exactly one correct answer.');
                                }
                            })
                            ->table([
                                TableColumn::make('Answer'),
                                TableColumn::make('Correct')->width('7rem'),
                            ])
                            ->columnSpanFull()
                            ->schema([
                                TextInput::make('option_text')
                                    ->required()
                                    ->maxLength(1000),
                                Toggle::make('is_correct')
                                    ->fixIndistinctState(),
                            ]),
                    ]),
            ]);
    }

    private static function otherFinalExamExists(Quiz $quiz): bool
    {
        $courseId = $quiz->activity->section->course_id;

        return Quiz::query()
            ->whereKeyNot($quiz->getKey())
            ->where('is_final_exam', true)
            ->whereHas('activity.section', fn (Builder $query) => $query->where('course_id', $courseId))
            ->exists();
    }
}

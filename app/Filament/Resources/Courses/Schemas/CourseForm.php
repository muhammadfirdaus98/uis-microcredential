<?php

namespace App\Filament\Resources\Courses\Schemas;

use App\Models\Course;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class CourseForm
{
    public static function configure(Schema $schema): Schema
    {
        // Disabled fields are never saved, so a lecturer cannot change them.
        $locked = fn (): bool => ! auth()->user()->can('manageSettings', Course::class);

        return $schema
            ->columns(1)
            ->components([
                Section::make('Course details')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->disabled($locked)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, Get $get, Set $set, ?string $state): void {
                                if ($operation === 'create' && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Web address')
                            ->helperText('Used in the course link. Avoid changing it after publishing.')
                            ->required()
                            ->alphaDash()
                            ->maxLength(255)
                            ->unique()
                            ->disabled($locked),
                        TextInput::make('code')
                            ->label('Course code')
                            ->placeholder('MC1')
                            ->required()
                            ->maxLength(20)
                            ->unique()
                            ->disabled($locked),
                        Textarea::make('description')
                            ->rows(5)
                            ->maxLength(5000)
                            ->columnSpanFull(),
                        FileUpload::make('cover_image')
                            ->image()
                            ->disk('public')
                            ->visibility('public')
                            ->directory('course-covers')
                            ->maxSize(10240)
                            // The browser makes it smaller before the upload, so the course list stays fast.
                            ->automaticallyResizeImagesMode('contain')
                            ->automaticallyResizeImagesToWidth('1600')
                            ->automaticallyResizeImagesToHeight('1600')
                            ->automaticallyUpscaleImagesWhenResizing(false)
                            ->helperText('Up to 10 MB. Large images are made smaller automatically.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Fee and access')
                    ->columns(2)
                    ->disabled($locked)
                    ->schema([
                        TextInput::make('fee')
                            ->prefix('RM')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(999999)
                            ->default(0)
                            ->required(),
                        TextInput::make('learning_hours')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(1000),
                        TextInput::make('duration_weeks')
                            ->label('Access time')
                            ->suffix('weeks')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(260)
                            ->helperText('Starts when the payment is verified. Leave empty if access never expires.'),
                        Toggle::make('enrolment_open')
                            ->label('Open for enrolment')
                            ->helperText('Turn off to stop new students while the course stays visible.')
                            ->default(true)
                            ->inline(false),
                    ]),

            ]);
    }
}

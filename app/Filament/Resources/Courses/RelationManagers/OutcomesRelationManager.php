<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Filament\Concerns\FollowsCoursePermissions;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class OutcomesRelationManager extends RelationManager
{
    use FollowsCoursePermissions;

    protected static string $relationship = 'outcomes';

    protected static ?string $title = 'Learning outcomes';

    protected static ?string $modelLabel = 'learning outcome';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('code')
                    ->placeholder('CLO 1')
                    ->required()
                    ->maxLength(20)
                    ->unique(modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('course_id', $this->getOwnerRecord()->getKey())),
                Textarea::make('description')->required()->rows(3)->maxLength(2000),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('code')
            ->columns([
                TextColumn::make('code'),
                TextColumn::make('description')->wrap(),
            ])
            ->defaultSort('code')
            ->paginated(false)
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}

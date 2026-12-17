<?php

namespace App\Filament\Resources\Users;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use App\Notifications\StaffInvitation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/**
 * Students register themselves. An admin adds Bendahari and lecturers here.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('name')
                    ->label('Full name')
                    ->required()
                    ->maxLength(255)
                    ->visibleOn('create'),
                TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->mutateStateForValidationUsing(fn (?string $state): string => Str::lower((string) $state))
                    ->dehydrateStateUsing(fn (string $state): string => Str::lower($state))
                    ->unique()
                    ->validationMessages(['unique' => 'This person already has an account. Close this, find them in the list and choose "Change role".'])
                    ->helperText('They get an email to choose their own password.')
                    ->visibleOn('create'),
                Select::make('role')
                    // Admins are made by the developer, so Admin is never an option here.
                    ->options(fn (string $operation): array => collect([UserRole::Lecturer, UserRole::Finance, UserRole::Student])
                        ->reject(fn (UserRole $role): bool => $operation === 'create' && $role === UserRole::Student)
                        ->mapWithKeys(fn (UserRole $role): array => [$role->value => $role->getLabel()])
                        ->all())
                    ->required()
                    ->selectablePlaceholder(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('role')->badge(),
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (User $record): string => match (true) {
                        $record->needsPassword() => 'Invited',
                        $record->hasVerifiedEmail() => 'Active',
                        default => 'Email not verified',
                    })
                    ->color(fn (string $state): string => $state === 'Active' ? 'success' : 'gray'),
                TextColumn::make('created_at')->label('Registered')->date()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('role')->options(UserRole::class),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Change role')
                    ->modalHeading(fn (User $record): string => "Change role: {$record->name}")
                    ->fillForm(fn (User $record): array => ['role' => $record->role->value])
                    // role is not fillable, so it must be set explicitly.
                    ->using(function (User $record, array $data): User {
                        $record->role = UserRole::from($data['role']);
                        $record->save();

                        // Someone who used Google as a student needs a password as staff.
                        if ($record->needsPassword()) {
                            $record->notify(new StaffInvitation);
                        }

                        return $record;
                    }),
                Action::make('invite')
                    ->label('Invite again')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->authorize('update')
                    ->visible(fn (User $record): bool => $record->needsPassword())
                    ->requiresConfirmation()
                    ->modalDescription(fn (User $record): string => "Send a new link to {$record->email}. It works for 7 days.")
                    ->successNotificationTitle('Invitation sent')
                    ->action(function (User $record, Action $action): void {
                        $record->notify(new StaffInvitation);
                        $action->success();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}

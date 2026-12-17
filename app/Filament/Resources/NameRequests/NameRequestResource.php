<?php

namespace App\Filament\Resources\NameRequests;

use App\Actions\ReviewNameRequest;
use App\Enums\NameRequestStatus;
use App\Filament\Resources\NameRequests\Pages\ListNameRequests;
use App\Models\NameRequest;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Students who want another name on their certificate.
 */
class NameRequestResource extends Resource
{
    protected static ?string $model = NameRequest::class;

    protected static ?string $modelLabel = 'name correction';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 4;

    /**
     * How many names are waiting, shown in the menu.
     */
    public static function getNavigationBadge(): ?string
    {
        $waiting = NameRequest::query()->where('status', NameRequestStatus::Pending)->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('user', 'reviewer'))
            ->columns([
                TextColumn::make('old_name')->label('Name now')->searchable()->wrap()->description(fn (NameRequest $record): string => $record->user->email),
                TextColumn::make('new_name')->label('New name')->searchable()->wrap()->weight('bold'),
                TextColumn::make('created_at')->label('Sent')->dateTime('j M Y, g:i A')->sortable(),
                TextColumn::make('status')->badge()->tooltip(fn (NameRequest $record): ?string => $record->reject_reason),
                TextColumn::make('reviewer.name')->label('Checked by')->placeholder('-'),
            ])
            ->defaultSort('created_at')
            ->emptyStateHeading('Nothing to check')
            ->recordActions([
                self::approveAction(),
                self::rejectAction(),
            ]);
    }

    private static function approveAction(): Action
    {
        return Action::make('approve')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->authorize('review')
            ->requiresConfirmation()
            ->modalHeading('Is this the same person?')
            ->modalDescription(fn (NameRequest $record): string => "{$record->old_name} becomes {$record->new_name}, also on certificates this student already has. A small correction is fine. A completely different name may be another person.")
            ->modalSubmitActionLabel('Yes, approve')
            ->action(fn (NameRequest $record, ReviewNameRequest $review) => self::showResult(
                $review->approve($record, auth()->user()),
                'Name corrected. The student gets an email.',
            ));
    }

    private static function rejectAction(): Action
    {
        return Action::make('reject')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->authorize('review')
            ->modalDescription('The old name stays. The student gets this reason by email.')
            ->modalSubmitActionLabel('Reject')
            ->schema([
                Textarea::make('reason')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('For example: this is the name of another person.'),
            ])
            ->action(fn (NameRequest $record, array $data, ReviewNameRequest $review) => self::showResult(
                $review->reject($record, auth()->user(), $data['reason']),
                'Request rejected. The student gets an email.',
            ));
    }

    private static function showResult(bool $isDone, string $message): void
    {
        $notification = Notification::make();

        $isDone
            ? $notification->success()->title($message)->send()
            : $notification->warning()->title('This request is already closed.')->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNameRequests::route('/'),
        ];
    }
}

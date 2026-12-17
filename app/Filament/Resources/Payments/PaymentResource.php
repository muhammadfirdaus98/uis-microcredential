<?php

namespace App\Filament\Resources\Payments;

use App\Enums\PaymentStatus;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Pages\ViewPayment;
use App\Models\Payment;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Bendahari's page. A payment is never edited or deleted, only approved or rejected.
 */
class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 2;

    /**
     * How many receipts are waiting, shown in the menu.
     */
    public static function getNavigationBadge(): ?string
    {
        $waiting = Payment::query()->where('status', PaymentStatus::Submitted)->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Callout::make('This receipt was used before')
                    ->description('The same file was also sent for another enrolment. Check the bank statement carefully.')
                    ->danger()
                    ->visible(fn (Payment $record): bool => $record->hasReusedReceipt()),

                Section::make('Payment')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('enrolment.user.name')->label('Student'),
                        TextEntry::make('enrolment.user.email')->label('Email')->copyable(),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('enrolment.course.title')->label('Course'),
                        TextEntry::make('amount')->money('MYR', locale: 'ms_MY')->label('Amount to receive'),
                        TextEntry::make('reference')
                            ->label('Transfer reference')
                            ->state(fn (Payment $record): string => $record->enrolment->paymentReference())
                            ->copyable(),
                        TextEntry::make('created_at')->label('Receipt sent')->dateTime('j M Y, g:i A'),
                        TextEntry::make('reviewer.name')->label('Checked by')->placeholder('-'),
                        TextEntry::make('reviewed_at')->label('Checked on')->dateTime('j M Y, g:i A')->placeholder('-'),
                        TextEntry::make('reject_reason')
                            ->columnSpanFull()
                            ->visible(fn (Payment $record): bool => filled($record->reject_reason)),
                    ]),

                Section::make('Receipt')
                    ->schema([
                        View::make('filament.receipt'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('enrolment.user', 'enrolment.course'))
            ->columns([
                TextColumn::make('created_at')->label('Sent')->dateTime('j M Y, g:i A')->sortable(),
                TextColumn::make('enrolment.user.name')->label('Student')->searchable()->description(fn (Payment $record): string => $record->enrolment->user->email),
                TextColumn::make('enrolment.course.title')->label('Course')->searchable()->wrap(),
                TextColumn::make('reference')->state(fn (Payment $record): string => $record->enrolment->paymentReference()),
                TextColumn::make('amount')->money('MYR', locale: 'ms_MY')->sortable(),
                TextColumn::make('status')->badge(),
            ])
            ->defaultSort('created_at')
            ->emptyStateHeading('No payments here');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayments::route('/'),
            'view' => ViewPayment::route('/{record}'),
        ];
    }
}

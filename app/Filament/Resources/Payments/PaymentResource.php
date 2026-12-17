<?php

namespace App\Filament\Resources\Payments;

use App\Enums\PaymentStatus;
use App\Enums\UserRole;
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

                // Without this, the missing buttons look like a mistake.
                Callout::make('Waiting for Bendahari')
                    ->description(fn (): string => auth()->user()->hasRole(UserRole::Finance)
                        ? 'This is your own payment, so another Bendahari must approve or reject it.'
                        : 'Only Bendahari can approve or reject this payment.')
                    ->info()
                    ->visible(fn (Payment $record): bool => $record->isWaiting() && ! auth()->user()->can('review', $record)),

                Section::make('Payment')
                    ->columns(3)
                    ->schema([
                        TextEntry::make('certificate_name')
                            ->label('Full name of the student')
                            ->state(fn (Payment $record): string => $record->enrolment->user->certificateName()),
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
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('enrolment.user.studentProfile', 'enrolment.course'))
            ->columns([
                TextColumn::make('created_at')->label('Sent')->dateTime('j M Y, g:i A')->sortable(),
                TextColumn::make('enrolment.user.studentProfile.certificate_name')
                    ->label('Student')
                    ->placeholder(fn (Payment $record): string => $record->enrolment->user->name)
                    ->description(fn (Payment $record): string => $record->enrolment->user->email)
                    ->searchable(['certificate_name']),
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

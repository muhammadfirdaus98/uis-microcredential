<?php

namespace App\Filament\Resources\Certificates;

use App\Actions\SetCertificateName;
use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Models\Certificate;
use App\Support\CertificateName;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Every certificate that was issued. The system makes them, so there is no "New".
 */
class CertificateResource extends Resource
{
    protected static ?string $model = Certificate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 3;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('enrolment.user'))
            ->columns([
                TextColumn::make('serial_no')->label('Number')->searchable()->copyable(),
                TextColumn::make('student_name')->label('Student')->searchable()->description(fn (Certificate $record): string => $record->enrolment->user->email),
                TextColumn::make('course_title')->label('Course')->searchable()->wrap(),
                TextColumn::make('issued_at')->label('Issued')->date('j M Y')->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (Certificate $record): string => $record->isValid() ? 'Valid' : 'Cancelled')
                    ->color(fn (string $state): string => $state === 'Valid' ? 'success' : 'danger')
                    ->tooltip(fn (Certificate $record): ?string => $record->revoke_reason),
            ])
            ->defaultSort('issued_at', 'desc')
            ->filters([
                TernaryFilter::make('revoked_at')->label('Cancelled')->nullable(),
            ])
            ->emptyStateHeading('No certificates yet')
            ->emptyStateDescription('A student gets one after passing the final exam and checking the name.')
            ->recordActions([
                Action::make('open')
                    ->label('Open PDF')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->url(fn (Certificate $record): string => route('certificates.show', $record))
                    ->openUrlInNewTab(),
                ActionGroup::make([
                    self::correctNameAction(),
                    self::cancelAction(),
                    self::restoreAction(),
                ]),
            ]);
    }

    private static function correctNameAction(): Action
    {
        return Action::make('correctName')
            ->label('Correct the name')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->authorize('update')
            ->modalDescription('This changes the name on all certificates of this student. The numbers and QR codes stay the same. Ask the student to download the certificate again.')
            ->fillForm(fn (Certificate $record): array => $record->only('student_name'))
            ->schema([
                TextInput::make('student_name')->label('Full name')->required()->rules(CertificateName::rules())->validationMessages(['regex' => 'Use only the letters in the name, without numbers.']),
            ])
            ->action(fn (Certificate $record, array $data, SetCertificateName $setName) => $setName($record->enrolment->user, CertificateName::clean($data['student_name'])));
    }

    private static function cancelAction(): Action
    {
        return Action::make('cancelCertificate')
            ->label('Cancel certificate')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->authorize('update')
            ->visible(fn (Certificate $record): bool => $record->isValid())
            ->modalDescription('The student can no longer download it, and the verify page will say that it is not valid.')
            ->modalSubmitActionLabel('Cancel certificate')
            ->schema([
                TextInput::make('reason')->helperText('Only staff can see this.')->required()->maxLength(255),
            ])
            ->action(fn (Certificate $record, array $data) => $record->cancel($data['reason'], auth()->user()));
    }

    private static function restoreAction(): Action
    {
        return Action::make('restoreCertificate')
            ->label('Make valid again')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->authorize('update')
            ->visible(fn (Certificate $record): bool => ! $record->isValid())
            ->requiresConfirmation()
            ->modalDescription(fn (Certificate $record): string => "It was cancelled because: {$record->revoke_reason}")
            ->action(fn (Certificate $record) => $record->restoreValidity());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCertificates::route('/'),
        ];
    }
}

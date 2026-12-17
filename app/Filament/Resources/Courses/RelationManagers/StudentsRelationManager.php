<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Actions\ExtendAccess;
use App\Enums\EnrolmentStatus;
use App\Enums\UserRole;
use App\Models\Enrolment;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Who takes the course and how far they are. Only an admin sees this tab.
 */
class StudentsRelationManager extends RelationManager
{
    private const string TIMEZONE = 'Asia/Kuala_Lumpur';

    protected static string $relationship = 'enrolments';

    protected static ?string $title = 'Students';

    protected static ?string $modelLabel = 'student';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()->hasRole(UserRole::Admin);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->scopes('withProgress')->with('user.studentProfile'))
            ->columns([
                TextColumn::make('user.studentProfile.certificate_name')
                    ->label('Name on certificate')
                    ->placeholder(fn (Enrolment $record): string => $record->user->name)
                    ->description(fn (Enrolment $record): string => $record->user->email)
                    ->searchable(['certificate_name'])
                    ->wrap(),
                TextColumn::make('user.email')->label('Email')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')->badge(),
                TextColumn::make('progress')->state(fn (Enrolment $record): string => $record->progressPercent().'%'),
                TextColumn::make('activated_at')->label('Started')->date('j M Y')->placeholder('-')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('access_until')->label('Access ends')->date('j M Y')->placeholder('-')->sortable(),
                TextColumn::make('completed_at')->label('Completed')->date('j M Y')->placeholder('-')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->options(EnrolmentStatus::class),
            ])
            ->emptyStateHeading('No students yet')
            ->recordActions([
                $this->extendAction(),
            ]);
    }

    private function extendAction(): Action
    {
        $tomorrow = fn (): CarbonImmutable => CarbonImmutable::now(self::TIMEZONE)->addDay()->startOfDay();

        // "Extend" never makes the time shorter.
        $earliest = fn (Enrolment $record): CarbonImmutable => $tomorrow()->max(
            ($record->access_until ?? $tomorrow())->timezone(self::TIMEZONE)->addDay()->startOfDay(),
        );

        return Action::make('extendAccess')
            ->label('Extend access')
            ->icon(Heroicon::OutlinedClock)
            ->authorize(fn (): bool => auth()->user()->hasRole(UserRole::Admin))
            ->visible(fn (Enrolment $record): bool => $record->canBeExtended())
            ->modalDescription('The student keeps all progress and gets an email. If the access has ended, the course opens again without a new payment.')
            ->modalSubmitActionLabel('Extend')
            ->schema([
                DatePicker::make('until')
                    ->label('Access until the end of')
                    ->timezone(self::TIMEZONE)
                    ->default(fn (Enrolment $record): string => $earliest($record)->addDays(13)->toDateString())
                    ->minDate($earliest)
                    ->maxDate(fn (): CarbonImmutable => $tomorrow()->addYears(2))
                    ->required(),
            ])
            ->action(function (Enrolment $record, array $data, ExtendAccess $extend): void {
                $until = CarbonImmutable::parse($data['until'], self::TIMEZONE)->endOfDay()->utc();

                $extend($record, $until)
                    ? Notification::make()->success()->title('Access extended. The student gets an email.')->send()
                    : Notification::make()->warning()->title('This enrolment can no longer be extended.')->send();
            });
    }
}

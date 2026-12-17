<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Filament\Concerns\FollowsCoursePermissions;
use App\Models\CertificateTemplate;
use App\Models\Section;
use App\Support\BadgeImage;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * One badge per topic, uploaded by the lecturer or an admin. The certificate
 * needs no work here: it is made from the template of the admin.
 */
class BadgesRelationManager extends RelationManager
{
    use FollowsCoursePermissions;

    protected static string $relationship = 'sections';

    protected static ?string $title = 'Certificate & badges';

    public function table(Table $table): Table
    {
        $hasTemplate = CertificateTemplate::current() !== null;

        return $table
            ->heading('Badges')
            ->description($hasTemplate
                ? 'A student gets the badge after finishing the topic. The certificate is made automatically after the final exam.'
                : 'A student gets the badge after finishing the topic. There is no certificate template yet, please ask an admin to add one.')
            ->columns([
                ImageColumn::make('badge_path')->label('Badge')->disk('public')->imageHeight(72)->placeholder('No badge'),
                TextColumn::make('title')->label('Topic')->wrap(),
            ])
            ->paginated(false)
            ->emptyStateHeading('No topics yet')
            ->emptyStateDescription('Add topics in the Content tab first.')
            ->headerActions([
                Action::make('previewCertificate')
                    ->label('Preview certificate')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->visible($hasTemplate)
                    ->url(fn (): string => route('courses.certificate-preview', $this->getOwnerRecord()))
                    ->openUrlInNewTab(),
            ])
            ->recordActions([
                Action::make('uploadBadge')
                    ->label(fn (Section $record): string => $record->badge_path === null ? 'Upload badge' : 'Change badge')
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->authorize('update')
                    ->hidden($this->isReadOnly())
                    ->modalHeading(fn (Section $record): string => "Badge for: {$record->title}")
                    ->modalSubmitActionLabel('Save')
                    ->fillForm(fn (Section $record): array => $record->only('badge_path'))
                    ->schema([
                        FileUpload::make('badge_path')
                            ->label('Picture')
                            ->image()
                            ->acceptedFileTypes(['image/png', 'image/jpeg'])
                            ->disk('public')
                            ->visibility('public')
                            ->directory('badges')
                            ->maxSize(2048)
                            ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if ($value instanceof TemporaryUploadedFile && ($problem = BadgeImage::problemWith((string) $value->get())) !== null) {
                                    $fail($problem);
                                }
                            })
                            ->helperText('PNG or JPG, up to 2 MB. Big pictures are made smaller automatically. Remove the picture to have no badge.'),
                    ])
                    ->action(function (Section $record, array $data): void {
                        $path = $data['badge_path'] ?? null;

                        if ($path !== null && $path !== $record->badge_path) {
                            $path = BadgeImage::shrink($path);
                        }

                        $record->update(['badge_path' => $path]);
                    }),
            ]);
    }
}

<?php

namespace App\Filament\Resources\CertificateTemplates;

use App\Filament\Resources\CertificateTemplates\Pages\ManageCertificateTemplates;
use App\Models\CertificateTemplate;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * The certificate design, uploaded by ID. One design is used for every course.
 */
class CertificateTemplateResource extends Resource
{
    protected static ?string $model = CertificateTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        $percent = fn (string $name, string $label, float $default): TextInput => TextInput::make($name)
            ->label($label)
            ->numeric()
            ->minValue(0)
            ->maxValue(95)
            ->step(0.1)
            ->suffix('%')
            ->default($default)
            ->required();

        return $schema
            ->columns(1)
            ->components([
                TextInput::make('name')->required()->maxLength(255)->placeholder('UIS 2026'),
                FileUpload::make('image_path')
                    ->label('Design')
                    ->helperText('A4 landscape JPG in RGB, at least 2000 pixels wide, up to 5 MB. Put the logo, the fixed text and the signature in the picture. Leave the student name, course title and date empty, because the system prints those.')
                    ->disk('local')
                    ->directory('certificate-templates')
                    ->visibility('private')
                    ->acceptedFileTypes(['image/jpeg'])
                    ->maxSize(5120)
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if ($value instanceof TemporaryUploadedFile && ($problem = self::problemWith($value)) !== null) {
                            $fail($problem);
                        }
                    })
                    ->required()
                    ->disabled(fn (?CertificateTemplate $record): bool => $record?->isUsed() ?? false)
                    ->hint(fn (?CertificateTemplate $record): ?string => $record?->isUsed() ? 'Already on issued certificates. Add a new template to change the design.' : null),
                Section::make('Position of the text')
                    ->description('These numbers fit the UIS design. Change them only for a different design, then check with Preview.')
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        $percent('name_top', 'Student name, from the top', 45.5),
                        $percent('title_top', 'Course title, from the top', 65.5),
                        ColorPicker::make('title_color')->label('Course title color')->default('#10490c')->hexColor()->required(),
                        Toggle::make('show_qr')->label('Print the QR code')->helperText('The number and the code are always printed.')->default(true)->inline(false),
                        $percent('qr_left', 'QR code and number, from the left', 4.3),
                        $percent('qr_top', 'QR code and number, from the top', 79.8),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable(),
                IconColumn::make('is_current')->label('In use')->boolean(),
                TextColumn::make('certificates_count')->counts('certificates')->label('Issued certificates'),
                TextColumn::make('created_at')->label('Added')->date('j M Y'),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('No template yet')
            ->emptyStateDescription('Students can download their certificate after you add one.')
            ->recordActions([
                Action::make('preview')
                    ->icon(Heroicon::OutlinedEye)
                    ->authorize('view')
                    ->url(fn (CertificateTemplate $record): string => route('certificate-templates.preview', $record))
                    ->openUrlInNewTab(),
                Action::make('makeCurrent')
                    ->label('Use this one')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->authorize('update')
                    ->visible(fn (CertificateTemplate $record): bool => ! $record->is_current)
                    ->requiresConfirmation()
                    ->modalDescription('New certificates will use this design. Certificates that students already have do not change.')
                    ->action(fn (CertificateTemplate $record) => $record->makeCurrent()),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    /**
     * Reads the file itself, because its name can say anything.
     */
    private static function problemWith(TemporaryUploadedFile $file): ?string
    {
        $size = @getimagesizefromstring((string) $file->get());

        return match (true) {
            $size === false || $size[2] !== IMAGETYPE_JPEG => 'This is not a JPG picture.',
            $size[0] < 2000 => "The picture is {$size[0]} pixels wide. It needs at least 2000 to print sharply.",
            abs($size[0] / $size[1] - 297 / 210) > 0.03 => 'The picture is not A4 landscape.',
            ($size['channels'] ?? 3) !== 3 => 'Save the picture in RGB. Colors for print (CMYK) look wrong on screen.',
            default => null,
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCertificateTemplates::route('/'),
        ];
    }
}

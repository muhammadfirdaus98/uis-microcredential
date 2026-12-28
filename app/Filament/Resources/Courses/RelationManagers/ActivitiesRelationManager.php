<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Enums\ActivityType;
use App\Filament\Concerns\FollowsCoursePermissions;
use App\Filament\Resources\Quizzes\QuizResource;
use App\Models\Activity;
use App\Models\Section;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\Size;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Attributes\On;

/**
 * The list of activities inside one topic card on the Content tab.
 *
 * @method Section getOwnerRecord()
 */
class ActivitiesRelationManager extends RelationManager
{
    use FollowsCoursePermissions;

    protected static string $relationship = 'activities';

    /** 1 GB. PHP and the web server must allow this too, see config/livewire.php. */
    private const int MAX_VIDEO_KB = 1024 * 1024;

    // The topic card is already loaded, so do not show a second loading step.
    protected static bool $isLazy = false;

    public function form(Schema $schema): Schema
    {
        $is = fn (ActivityType ...$types) => fn (Get $get): bool => in_array($get('type'), $types, true);
        $isVideoFrom = fn (string $source) => fn (Get $get): bool => $get('type') === ActivityType::Video && $get('video_source') === $source;

        return $schema
            ->columns(1)
            ->components([
                Select::make('type')
                    ->options(ActivityType::class)
                    ->required()
                    ->live()
                    ->helperText('A sub-section heading groups everything below it, until the next heading.')
                    ->disabledOn('edit'),
                TextInput::make('title')->required()->maxLength(255),

                RichEditor::make('description')
                    ->helperText('Tell students what this is for, how long it takes and what to look out for.')
                    ->disableToolbarButtons(['attachFiles'])
                    ->maxLength(20000)
                    ->visible($is(ActivityType::Video, ActivityType::Pdf, ActivityType::Quiz)),

                FileUpload::make('file_path')
                    ->label('PDF')
                    ->disk('local') // private: only enrolled students may open it
                    ->directory('notes')
                    ->acceptedFileTypes(['application/pdf'])
                    ->maxSize(10240)
                    ->downloadable()
                    ->helperText('Notes, slides or infographics, saved as PDF. Up to 10 MB.')
                    ->required()
                    ->visible($is(ActivityType::Pdf)),

                // Not saved. The lesson has either a link or a file, see onlyOneVideo().
                Radio::make('video_source')
                    ->label('Where is the video?')
                    ->options(['youtube' => 'On YouTube', 'upload' => 'Upload a file'])
                    ->descriptions([
                        'youtube' => 'Best for most videos. YouTube adjusts the quality to the internet speed of each student.',
                        'upload' => 'Stored on our server. Everyone gets the same quality, so slow internet has to wait longer.',
                    ])
                    ->default('youtube')
                    ->afterStateHydrated(fn (Radio $component, ?Activity $record) => $component->state($record?->video_path === null ? 'youtube' : 'upload'))
                    ->live()
                    ->required()
                    ->dehydrated(false)
                    ->visible($is(ActivityType::Video)),

                FileUpload::make('video_path')
                    ->label('Video file')
                    ->disk('local') // private: only enrolled students may open it
                    ->directory('videos')
                    ->acceptedFileTypes(['video/mp4', 'video/webm'])
                    ->maxSize(self::MAX_VIDEO_KB)
                    ->moveFiles() // copying 1 GB would be slow
                    ->previewable(false) // a preview downloads the whole video again
                    ->downloadable()
                    ->helperText('MP4 (H.264) or WebM, up to 1 GB. Keep this window open until the upload is finished.')
                    ->required()
                    ->visible($isVideoFrom('upload')),

                TextInput::make('video_url')
                    ->label('YouTube link')
                    ->url()
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (Activity::youtubeId($value) === null) {
                            $fail('Paste the link of one YouTube video, starting with https://');
                        }
                    })
                    ->placeholder('https://www.youtube.com/watch?v=...')
                    ->helperText('Set the video to Unlisted on YouTube. A podcast can be added the same way.')
                    ->maxLength(255)
                    ->required()
                    ->visible($isVideoFrom('youtube')),

                RichEditor::make('body')
                    ->label('Text')
                    ->disableToolbarButtons(['attachFiles'])
                    ->required()
                    ->visible($is(ActivityType::Reading)),

                Toggle::make('is_required')
                    ->label('Students must finish this to complete the course')
                    ->default(true)
                    ->visible($is(ActivityType::Video, ActivityType::Pdf, ActivityType::Reading, ActivityType::Quiz)),
            ]);
    }

    public function table(Table $table): Table
    {
        $isHeading = fn (Activity $record): bool => $record->type === ActivityType::Heading;

        return $table
            ->heading(null)
            ->modelLabel('activity')
            ->recordTitleAttribute('title')
            ->columns([
                Split::make([
                    IconColumn::make('type')->grow(false),
                    Stack::make([
                        TextColumn::make('title')
                            ->wrap()
                            ->weight(FontWeight::SemiBold)
                            ->size(fn (Activity $record): TextSize => $isHeading($record) ? TextSize::Large : TextSize::Small),
                        TextColumn::make('description')->html()->wrap()->color('gray')->extraAttributes(['class' => 'fi-prose']),
                        TextColumn::make('notes')
                            ->badge()
                            ->color('gray')
                            ->state(fn (Activity $record): array => $this->getBadges($record)),
                    ])->space(1),
                ]),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->reorderRecordsTriggerAction(fn (Action $action, bool $isReordering): Action => $action
                ->button()
                ->size(Size::Small)
                ->label($isReordering ? 'Finish ordering' : 'Change order'))
            ->paginated(false)
            ->emptyStateHeading('Nothing in this topic yet')
            ->emptyStateDescription('Add a video, notes or a quiz.')
            ->headerActions([
                CreateAction::make()
                    ->label('Add activity')
                    ->icon(Heroicon::OutlinedPlus)
                    ->link()
                    ->mutateDataUsing(fn (array $data): array => [
                        ...self::onlyOneVideo($data),
                        'is_required' => $data['is_required'] ?? false, // headings have no such switch
                        'sort_order' => $this->getOwnerRecord()->activities()->max('sort_order') + 1,
                    ])
                    ->after(function (Activity $record): void {
                        if ($record->type === ActivityType::Quiz) {
                            $record->quiz()->create();
                        }
                    }),
            ])
            ->recordActions([
                Action::make('questions')
                    ->label(fn (Activity $record): string => $record->quiz?->isLocked() ? 'Results' : 'Questions')
                    ->icon(Heroicon::OutlinedListBullet)
                    ->visible(fn (Activity $record): bool => $record->quiz !== null)
                    ->url(fn (Activity $record): string => $this->getQuizUrl($record)),
                ViewAction::make()->visible(fn (): bool => $this->isReadOnly()),
                EditAction::make()->mutateDataUsing(fn (array $data): array => self::onlyOneVideo($data)),
                ActionGroup::make([
                    Action::make('toggleVisibility')
                        ->label(fn (Activity $record): string => $record->is_visible ? 'Hide from students' : 'Show to students')
                        ->icon(fn (Activity $record): Heroicon => $record->is_visible ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedEye)
                        ->authorize('update')
                        ->hidden(fn (Activity $record): bool => $this->isReadOnly() || $isHeading($record))
                        ->action(fn (Activity $record) => $record->update(['is_visible' => ! $record->is_visible])),
                    $this->moveToTopicAction(),
                    DeleteAction::make(),
                ]),
            ]);
    }

    /**
     * Hidden fields are not in the data, so this clears the link when a file
     * was uploaded, and the file when a link was pasted.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function onlyOneVideo(array $data): array
    {
        return [...$data, 'video_url' => $data['video_url'] ?? null, 'video_path' => $data['video_path'] ?? null];
    }

    private function getQuizUrl(Activity $activity): string
    {
        if ($activity->quiz?->isLocked()) {
            return QuizResource::getUrl('view', ['record' => $activity->quiz, 'relation' => 0]);
        }

        return QuizResource::getUrl(
            auth()->user()->can('update', $activity->quiz) ? 'edit' : 'view',
            ['record' => $activity->quiz],
        );
    }

    #[On('activity-moved')]
    public function refreshAfterMove(): void
    {
        // Receiving the event is enough: Livewire renders the list again.
    }

    private function moveToTopicAction(): Action
    {
        return Action::make('moveToTopic')
            ->label('Move to another topic')
            ->modalSubmitActionLabel('Move')
            ->icon(Heroicon::OutlinedArrowRightCircle)
            ->authorize('update')
            ->hidden(fn (): bool => $this->isReadOnly() || $this->getOtherTopics() === [])
            ->schema([
                Select::make('section_id')
                    ->label('Topic')
                    ->options(fn (): array => $this->getOtherTopics())
                    ->required(),
            ])
            ->action(function (Activity $record, array $data): void {
                $topic = $this->getOwnerRecord()->course->sections()->whereKey($data['section_id'])->firstOrFail();

                $record->update([
                    'section_id' => $topic->id,
                    'sort_order' => $topic->activities()->max('sort_order') + 1,
                ]);

                // The other topic is its own list on the page, so it must load again too.
                $this->dispatch('activity-moved');
            });
    }

    /**
     * @return array<int, string>
     */
    private function getOtherTopics(): array
    {
        return $this->getOwnerRecord()->course->sections()
            ->whereKeyNot($this->getOwnerRecord()->id)
            ->pluck('title', 'id')
            ->all();
    }

    /**
     * @return list<string>
     */
    private function getBadges(Activity $activity): array
    {
        return array_values(array_filter([
            $activity->is_visible ? null : 'Hidden from students',
            $activity->type === ActivityType::Quiz ? 'Questions: '.($activity->quiz?->questions()->count() ?? 0) : null,
            $activity->quiz?->is_final_exam ? 'Final exam' : null,
            $activity->is_required || $activity->type === ActivityType::Heading ? null : 'Optional',
        ]));
    }
}

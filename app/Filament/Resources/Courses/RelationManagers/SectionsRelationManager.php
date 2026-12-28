<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use App\Filament\Concerns\FollowsCoursePermissions;
use App\Models\Course;
use App\Models\Section;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmptyState;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section as TopicCard;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;

/**
 * The Content tab: every topic with its activities on one page, like Moodle.
 * A topic is a Section in the code.
 *
 * @method Course getOwnerRecord()
 */
class SectionsRelationManager extends RelationManager
{
    use FollowsCoursePermissions;

    protected static string $relationship = 'sections';

    protected static ?string $title = 'Content';

    protected string $view = 'filament.course-content';

    public function content(Schema $schema): Schema
    {
        return $schema->components($this->getTopicCards());
    }

    public function render(): View
    {
        // Build the cards again, so a topic that was just added or moved shows at once.
        $this->cacheSchema('content');

        return parent::render();
    }

    /**
     * @return array<TopicCard|EmptyState|Actions>
     */
    private function getTopicCards(): array
    {
        $topics = $this->getOwnerRecord()->sections()->get();

        $cards = $topics
            ->map(fn (Section $topic, int $index): TopicCard => TopicCard::make($topic->title)
                ->key("topic-{$topic->id}")
                ->collapsible()
                ->headerActions([
                    $this->editTopicAction($topic),
                    ActionGroup::make([
                        $this->moveTopicAction($topic, 'up')->hidden($this->isReadOnly() || $index === 0),
                        $this->moveTopicAction($topic, 'down')->hidden($this->isReadOnly() || $index === $topics->count() - 1),
                        $this->deleteTopicAction($topic),
                    ])->visible(! $this->isReadOnly()),
                ])
                ->schema([
                    Html::make('<div class="fi-prose">'.Str::sanitizeHtml((string) $topic->intro).'</div>')
                        ->visible(filled(strip_tags((string) $topic->intro))), // an empty editor saves <p></p>
                    Livewire::make(ActivitiesRelationManager::class, [
                        'ownerRecord' => $topic,
                        'pageClass' => $this->getPageClass(),
                    ])->key("activities-{$topic->id}"),
                ]))
            ->all();

        if ($cards === []) {
            $cards[] = EmptyState::make('No topics yet')
                ->description('Add the first topic, then fill it with videos, notes and quizzes.')
                ->icon(Heroicon::OutlinedRectangleStack);
        }

        return [...$cards, Actions::make([$this->addTopicAction()])->key('topic-actions')];
    }

    /**
     * @return array<TextInput|RichEditor|FileUpload>
     */
    private function getTopicFields(): array
    {
        return [
            TextInput::make('title')->required()->maxLength(255)->placeholder('Topic 1: ...'),
            RichEditor::make('intro')
                ->label('Introduction')
                ->helperText('Shown at the top of the topic, and to everyone on the public course page. For example, what students can do after it. Do not put private links here.')
                ->disableToolbarButtons(['attachFiles'])
                ->maxLength(20000),
            FileUpload::make('image_path')
                ->label('Picture')
                ->image()
                ->disk('public')
                ->visibility('public')
                ->directory('topic-images')
                ->maxSize(10240)
                // It is shown small, so the browser makes it smaller before the upload.
                ->automaticallyResizeImagesMode('contain')
                ->automaticallyResizeImagesToWidth('800')
                ->automaticallyResizeImagesToHeight('800')
                ->automaticallyUpscaleImagesWhenResizing(false)
                ->helperText('Optional, and best in 16:9 without text. The course page shows the pictures when every topic has one.'),
        ];
    }

    private function addTopicAction(): Action
    {
        return Action::make('addTopic')
            ->icon(Heroicon::OutlinedPlus)
            ->authorize('create', Section::class)
            ->hidden($this->isReadOnly())
            ->modalSubmitActionLabel('Add topic')
            ->schema($this->getTopicFields())
            ->action(function (array $data): void {
                $sections = $this->getOwnerRecord()->sections();

                $sections->create([...$data, 'sort_order' => $sections->max('sort_order') + 1]);
            });
    }

    private function editTopicAction(Section $topic): Action
    {
        return Action::make("editTopic{$topic->id}")
            ->label('Edit topic')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->link()
            ->authorize('update', $topic)
            ->hidden($this->isReadOnly())
            ->fillForm($topic->only('title', 'intro', 'image_path'))
            ->modalSubmitActionLabel('Save')
            ->schema($this->getTopicFields())
            ->action(fn (array $data) => $topic->update($data));
    }

    private function moveTopicAction(Section $topic, string $direction): Action
    {
        return Action::make("moveTopic{$topic->id}{$direction}")
            ->label("Move {$direction}")
            ->icon($direction === 'up' ? Heroicon::OutlinedArrowUp : Heroicon::OutlinedArrowDown)
            ->authorize('update', $topic)
            ->action(fn () => $this->moveTopic($topic, $direction === 'up' ? -1 : 1));
    }

    private function moveTopic(Section $topic, int $step): void
    {
        $ids = $this->getOwnerRecord()->sections()->pluck('id')->all();
        $from = array_search($topic->id, $ids, true);
        $to = (int) $from + $step;

        if ($from === false || ! isset($ids[$to])) {
            return;
        }

        [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

        foreach ($ids as $order => $id) {
            Section::query()->whereKey($id)->update(['sort_order' => $order + 1]);
        }
    }

    private function deleteTopicAction(Section $topic): Action
    {
        return Action::make("deleteTopic{$topic->id}")
            ->label('Delete topic')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->authorize('delete', $topic)
            ->hidden($this->isReadOnly())
            ->requiresConfirmation()
            ->modalHeading("Delete \"{$topic->title}\"?")
            ->modalDescription('This also deletes every activity and question inside it. It cannot be undone.')
            ->action(fn () => $topic->delete());
    }
}

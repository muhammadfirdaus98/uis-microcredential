<?php

use App\Enums\CourseStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Filament\Resources\Courses\Pages\ViewCourse;
use App\Filament\Resources\Courses\RelationManagers\ActivitiesRelationManager;
use App\Filament\Resources\Courses\RelationManagers\OutcomesRelationManager;
use App\Filament\Resources\Courses\RelationManagers\SectionsRelationManager;
use App\Filament\Resources\Courses\RelationManagers\StaffRelationManager;
use App\Filament\Resources\Quizzes\Pages\EditQuiz;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use Filament\Actions\Exceptions\ActionNotResolvableException;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');

    $this->admin = staffUser(UserRole::Admin);
    $this->lecturer = staffUser(UserRole::Lecturer);

    $this->course = Course::create([
        'code' => 'MC1',
        'title' => 'Psychological First Aid',
        'slug' => 'psychological-first-aid',
        'fee' => 50,
    ]);
    $this->course->staff()->attach($this->lecturer, ['role' => 'coordinator']);
});

function staffUser(UserRole $role): User
{
    $user = User::factory()->create();
    $user->role = $role;
    $user->save();

    return $user;
}

/**
 * Adds everything a course needs before it can be published.
 */
function completeCourse(Course $course): Quiz
{
    $section = $course->sections()->create(['title' => 'Module 1']);
    $quiz = $section->activities()->create(['type' => 'quiz', 'title' => 'Final exam'])
        ->quiz()->create(['is_final_exam' => true]);
    $question = $quiz->questions()->create(['question' => '1 + 1 = 2?']);
    $question->options()->create(['option_text' => 'True', 'is_correct' => true, 'sort_order' => 1]);
    $question->options()->create(['option_text' => 'False', 'sort_order' => 2]);

    return $quiz;
}

/**
 * A button on a topic card, or the "Add topic" button.
 */
function topicAction(string $name, ?Section $topic = null): TestAction
{
    return TestAction::make($name)->schemaComponent($topic ? "topic-{$topic->id}" : 'topic-actions', schema: 'content');
}

/**
 * Forbidden topic buttons are left out of the page, so they cannot be called.
 */
function expectNoTopicAction(Testable $page, string $name, Section $topic): void
{
    expect(fn () => $page->callAction(topicAction($name, $topic)))->toThrow(ActionNotResolvableException::class);
}

function contentTab(Course $course): Testable
{
    return Livewire::test(SectionsRelationManager::class, ['ownerRecord' => $course, 'pageClass' => EditCourse::class]);
}

function activityList(Section $topic): Testable
{
    return Livewire::test(ActivitiesRelationManager::class, ['ownerRecord' => $topic, 'pageClass' => EditCourse::class]);
}

function attempt(Quiz $quiz): void
{
    $course = $quiz->activity->section->course;
    $enrolment = Enrolment::create(['user_id' => User::factory()->create()->id, 'course_id' => $course->id, 'fee' => 50]);
    QuizAttempt::create(['quiz_id' => $quiz->id, 'enrolment_id' => $enrolment->id, 'attempt_no' => 1]);
}

// ---------------------------------------------------------------- entering the panel

test('guests are sent to the normal login page', function () {
    $this->get('/admin')->assertRedirect(route('login'));
});

test('staff return to the panel after using the normal login page', function () {
    $this->get('/admin/courses')->assertRedirect(route('login'));

    $this->post(route('login.store'), ['email' => $this->admin->email, 'password' => 'password'])
        ->assertRedirect(url('/admin/courses'));
});

test('students and unverified staff cannot enter the panel', function () {
    $unverified = staffUser(UserRole::Admin);
    $unverified->email_verified_at = null;
    $unverified->save();

    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    $this->actingAs($unverified)->get('/admin')->assertForbidden();
});

test('staff can enter the panel', function (UserRole $role) {
    $this->actingAs(staffUser($role))->get('/admin')->assertOk();
})->with([[UserRole::Admin], [UserRole::Lecturer], [UserRole::Finance]]);

test('a link from the react side loads the panel as a full page', function () {
    $this->actingAs($this->admin)
        ->get('/admin', ['X-Inertia' => 'true'])
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', url('/admin'));
});

test('staff names are not sent to an outside avatar website', function () {
    $this->actingAs($this->admin)->get('/admin')->assertOk()->assertDontSee('ui-avatars.com');
});

test('every page opens for an admin', function () {
    $quiz = completeCourse($this->course);
    $section = $quiz->activity->section;
    $this->actingAs($this->admin);

    foreach ([
        '/admin/courses', '/admin/courses/create', '/admin/users',
        "/admin/courses/{$this->course->id}", "/admin/courses/{$this->course->id}/edit",
        "/admin/quizzes/{$quiz->id}", "/admin/quizzes/{$quiz->id}/edit",
    ] as $url) {
        $this->get($url)->assertOk();
    }
});

// ---------------------------------------------------------------- courses

test('an admin can create a course', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateCourse::class)
        ->fillForm([
            'title' => 'Tadabbur Surah Al-Fatihah',
            'slug' => 'tadabbur-surah-al-fatihah',
            'code' => 'MC2',
            'fee' => 30,
            'duration_weeks' => 8,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $course = Course::firstWhere('code', 'MC2');
    expect($course->status)->toBe(CourseStatus::Draft)
        ->and($course->duration_weeks)->toBe(8)
        ->and($course->enrolment_open)->toBeTrue();
});

test('a course code can only be used once', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateCourse::class)
        ->fillForm(['title' => 'Other', 'slug' => 'other', 'code' => 'MC1', 'fee' => 1])
        ->call('create')
        ->assertHasFormErrors(['code']);
});

test('an unfinished course cannot be published', function () {
    $this->actingAs($this->admin);

    Livewire::test(EditCourse::class, ['record' => $this->course->id])
        ->callAction('publish')
        ->assertNotified('Not ready to publish');

    expect($this->course->fresh()->status)->toBe(CourseStatus::Draft);
});

test('a finished course can be published, archived and put back to draft', function () {
    completeCourse($this->course);
    $this->actingAs($this->admin);
    $page = Livewire::test(EditCourse::class, ['record' => $this->course->id]);

    $page->callAction('publish')->assertNotified('Course published');
    expect($this->course->fresh()->status)->toBe(CourseStatus::Published)
        ->and($this->course->fresh()->published_by)->toBe($this->admin->id);

    $page->callAction('archive');
    expect($this->course->fresh()->status)->toBe(CourseStatus::Archived);

    $page->callAction('unpublish');
    expect($this->course->fresh()->status)->toBe(CourseStatus::Draft);
});

// ---------------------------------------------------------------- lecturers

test('a lecturer only sees their own courses', function () {
    $other = $this->course->replicate()->fill(['code' => 'MC9', 'slug' => 'mc9', 'title' => 'Other']);
    $other->save();

    $this->actingAs($this->lecturer);

    Livewire::test(ListCourses::class)
        ->assertCanSeeTableRecords([$this->course])
        ->assertCanNotSeeTableRecords([$other]);

    $this->get("/admin/courses/{$other->id}/edit")->assertNotFound();
    $this->get('/admin/users')->assertForbidden();
    $this->get('/admin/courses/create')->assertForbidden();
});

test('a lecturer can edit the description but not the fee, and cannot publish', function () {
    completeCourse($this->course);
    $this->actingAs($this->lecturer);

    Livewire::test(EditCourse::class, ['record' => $this->course->id])
        ->assertActionHidden('publish')
        ->set('data.description', 'New description')
        ->set('data.fee', 1)
        ->set('data.code', 'HACK')
        ->call('save')
        ->assertHasNoFormErrors();

    $course = $this->course->fresh();
    expect($course->description)->toBe('New description')
        ->and($course->fee)->toBe('50.00')
        ->and($course->code)->toBe('MC1');
});

test('a lecturer cannot change a published course or its content', function () {
    $quiz = completeCourse($this->course);
    $section = $quiz->activity->section;
    $this->course->publish($this->admin);
    $this->actingAs($this->lecturer);

    $this->get("/admin/courses/{$this->course->id}")->assertOk();
    $this->get("/admin/courses/{$this->course->id}/edit")->assertForbidden();
    $this->get("/admin/quizzes/{$quiz->id}/edit")->assertForbidden();

    $content = contentTab($this->course->fresh())->assertSee('Module 1')->assertDontSee('Add topic');
    expectNoTopicAction($content, "editTopic{$section->id}", $section);
    expectNoTopicAction($content, "deleteTopic{$section->id}", $section);
    Livewire::test(ActivitiesRelationManager::class, ['ownerRecord' => $section->fresh(), 'pageClass' => EditCourse::class])
        ->assertActionHidden(TestAction::make('create')->table())
        ->assertActionHidden(TestAction::make('edit')->table($quiz->activity));
});

test('a page left open before publishing cannot change the course afterwards', function () {
    completeCourse($this->course);
    $this->actingAs($this->lecturer);
    $page = Livewire::test(EditCourse::class, ['record' => $this->course->id]);

    $this->course->fresh()->publish($this->admin);

    // Both steps are refused: typing in the old page, and pressing save.
    (clone $page)->set('data.description', 'Too late')->assertForbidden();
    $page->call('save')->assertForbidden();
    expect($this->course->fresh()->description)->not->toBe('Too late');
});

test('a lecturer cannot open another course\'s content by its address', function () {
    $quiz = completeCourse($this->course);
    $this->actingAs(staffUser(UserRole::Lecturer));

    $this->get("/admin/quizzes/{$quiz->id}")->assertForbidden();
});

test('an admin can add a lecturer to a course', function () {
    $new = staffUser(UserRole::Lecturer);
    $this->actingAs($this->admin);

    Livewire::test(StaffRelationManager::class, ['ownerRecord' => $this->course, 'pageClass' => EditCourse::class])
        ->callAction(TestAction::make('attach')->table(), ['recordId' => $new->id, 'role' => 'instructor'])
        ->assertHasNoActionErrors();

    expect($this->course->isTaughtBy($new))->toBeTrue()
        ->and($this->course->staff()->find($new->id)->pivot->role->value)->toBe('instructor');
});

// ---------------------------------------------------------------- content

test('sections and learning outcomes can be added', function () {
    $this->actingAs($this->lecturer);
    $args = ['ownerRecord' => $this->course, 'pageClass' => EditCourse::class];

    foreach (['Module 1', 'Module 2'] as $title) {
        contentTab($this->course)
            ->callAction(topicAction('addTopic'), ['title' => $title, 'intro' => '<p>Intro</p>'])
            ->assertHasNoActionErrors()
            ->assertSee($title);
    }
    Livewire::test(OutcomesRelationManager::class, $args)
        ->callAction(TestAction::make('create')->table(), ['code' => 'CLO 1', 'description' => 'Explain'])
        ->assertHasNoActionErrors();

    expect($this->course->sections()->pluck('title')->all())->toBe(['Module 1', 'Module 2'])
        ->and($this->course->outcomes()->count())->toBe(1);
});

test('each kind of activity can be added', function () {
    Storage::fake('local');
    $section = $this->course->sections()->create(['title' => 'Module 1']);
    $this->actingAs($this->lecturer);

    $add = fn (array $data) => Livewire::test(ActivitiesRelationManager::class, ['ownerRecord' => $section, 'pageClass' => EditCourse::class])
        ->callAction(TestAction::make('create')->table(), $data);

    $add(['type' => 'pdf', 'title' => 'Slides', 'file_path' => UploadedFile::fake()->create('a.pdf', 100, 'application/pdf')])->assertHasNoActionErrors();
    $add(['type' => 'video', 'title' => 'Video', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ'])->assertHasNoActionErrors();
    $add(['type' => 'reading', 'title' => 'Reading', 'body' => '<p>Hello</p>'])->assertHasNoActionErrors();
    $add(['type' => 'quiz', 'title' => 'Quiz'])->assertHasNoActionErrors();

    $activities = $section->activities()->get();
    expect($activities->pluck('title')->all())->toBe(['Slides', 'Video', 'Reading', 'Quiz'])
        ->and($activities[2]->body)->toContain('Hello')
        ->and($activities[3]->quiz)->not->toBeNull();
    Storage::disk('local')->assertExists($activities[0]->file_path);
});

test('an activity can be edited without losing its content', function () {
    Storage::fake('local');
    Storage::disk('local')->put('slides/a.pdf', 'pdf');
    $section = $this->course->sections()->create(['title' => 'Module 1']);
    $content = [
        'pdf' => ['file_path' => 'slides/a.pdf'],
        'video' => ['video_url' => 'https://youtu.be/dQw4w9WgXcQ'],
        'reading' => ['body' => '<p>Hello</p>'],
    ];
    $this->actingAs($this->lecturer);

    foreach ($content as $type => $fields) {
        $activity = $section->activities()->create(['type' => $type, 'title' => 'Old', ...$fields]);

        Livewire::test(ActivitiesRelationManager::class, ['ownerRecord' => $section, 'pageClass' => EditCourse::class])
            ->callAction(TestAction::make('edit')->table($activity), ['title' => 'New'])
            ->assertHasNoActionErrors();

        expect($activity->fresh()->title)->toBe('New')
            ->and($activity->fresh()->type->value)->toBe($type)
            ->and($activity->fresh()->only(array_keys($fields)))->toBe($fields);
    }
});

test('the content tab has a place to draw its dialogs', function () {
    $this->actingAs($this->lecturer);

    // Without it, the topic buttons do nothing in the browser.
    contentTab($this->course)->assertSeeHtml('wire:partial="action-modals"');
});

test('topics can be edited, moved and deleted, but not by a lecturer after publishing', function () {
    $quiz = completeCourse($this->course);
    $first = $quiz->activity->section;
    $second = $this->course->sections()->create(['title' => 'Module 2', 'sort_order' => 5]);
    $second->activities()->create(['type' => 'reading', 'title' => 'Text', 'body' => 'x']);
    $third = $this->course->sections()->create(['title' => 'Module 3', 'sort_order' => 6]);
    $titles = fn (): array => $this->course->sections()->pluck('title')->all();
    $this->actingAs($this->lecturer);
    $page = contentTab($this->course);

    $page->callAction(topicAction("editTopic{$second->id}", $second), ['title' => 'Module 2b']);
    $page->callAction(topicAction("moveTopic{$second->id}up", $second));
    $page->callAction(topicAction("deleteTopic{$third->id}", $third));
    expect($titles())->toBe(['Module 2b', 'Module 1']);

    $page->assertActionHidden(topicAction("moveTopic{$second->id}up", $second)); // already the first
    $this->course->fresh()->publish($this->admin);

    $page->call('$refresh')->assertDontSee('Add topic');
    expectNoTopicAction($page, "moveTopic{$second->id}down", $second);
    activityList($first)->call('reorderTable', [$quiz->activity->id])->assertActionHidden(TestAction::make('create')->table());
});

test('activities can be reordered, hidden and moved to another topic', function () {
    $one = $this->course->sections()->create(['title' => 'Topic 1', 'sort_order' => 1]);
    $two = $this->course->sections()->create(['title' => 'Topic 2', 'sort_order' => 2]);
    [$a, $b] = [
        $one->activities()->create(['type' => 'reading', 'title' => 'A', 'body' => 'a', 'sort_order' => 1]),
        $one->activities()->create(['type' => 'reading', 'title' => 'B', 'body' => 'b', 'sort_order' => 2]),
    ];
    $this->actingAs($this->lecturer);
    $list = activityList($one);

    $list->call('reorderTable', [$b->id, $a->id]);
    expect($one->activities()->pluck('title')->all())->toBe(['B', 'A']);

    $list->callAction(TestAction::make('toggleVisibility')->table($a));
    expect($a->fresh()->is_visible)->toBeFalse();
    $list->assertSee('Hidden from students');

    $list->callAction(TestAction::make('moveToTopic')->table($a), ['section_id' => $two->id])
        ->assertHasNoActionErrors()
        ->assertDispatched('activity-moved');
    expect($a->fresh()->section_id)->toBe($two->id);
});

test('an activity cannot be moved into another course', function () {
    $topic = $this->course->sections()->create(['title' => 'Topic 1']);
    $this->course->sections()->create(['title' => 'Topic 2']);
    $activity = $topic->activities()->create(['type' => 'reading', 'title' => 'A', 'body' => 'a']);
    $other = $this->course->replicate()->fill(['code' => 'MC9', 'slug' => 'mc9']);
    $other->save();
    $foreign = $other->sections()->create(['title' => 'Other']);
    $this->actingAs($this->lecturer);

    activityList($topic)
        ->callAction(TestAction::make('moveToTopic')->table($activity), ['section_id' => $foreign->id])
        ->assertHasActionErrors(['section_id']);
    expect($activity->fresh()->section_id)->toBe($topic->id);
});

test('a heading is saved without counting for the progress', function () {
    $topic = $this->course->sections()->create(['title' => 'Topic 1']);
    $this->actingAs($this->lecturer);

    activityList($topic)
        ->callAction(TestAction::make('create')->table(), ['type' => 'heading', 'title' => 'Bahan Bacaan & Tontonan'])
        ->assertHasNoActionErrors();

    expect($topic->activities()->sole()->is_required)->toBeFalse();
});

test('a course with only hidden or empty content cannot be published', function () {
    $quiz = completeCourse($this->course);
    $quiz->activity->update(['is_visible' => false]);

    expect($this->course->publishingProblems())->toHaveCount(2);
});

test('only youtube links and pdf slides are accepted', function () {
    Storage::fake('local');
    $section = $this->course->sections()->create(['title' => 'Module 1']);
    $this->actingAs($this->lecturer);
    $args = ['ownerRecord' => $section, 'pageClass' => EditCourse::class];

    Livewire::test(ActivitiesRelationManager::class, $args)
        ->callAction(TestAction::make('create')->table(), ['type' => 'video', 'title' => 'Video', 'video_url' => 'https://evil.example/watch?v=dQw4w9WgXcQ'])
        ->assertHasActionErrors(['video_url']);
    Livewire::test(ActivitiesRelationManager::class, $args)
        ->callAction(TestAction::make('create')->table(), ['type' => 'pdf', 'title' => 'Slides', 'file_path' => UploadedFile::fake()->create('a.exe', 10)])
        ->assertHasActionErrors(['file_path']);
});

test('a video can be uploaded instead of a youtube link, and old files are deleted', function () {
    $disk = Storage::fake('local');
    $section = $this->course->sections()->create(['title' => 'Module 1']);
    $this->actingAs($this->lecturer);
    $list = fn () => Livewire::test(ActivitiesRelationManager::class, ['ownerRecord' => $section, 'pageClass' => EditCourse::class]);
    $video = fn (string $name, int $kb = 50_000, string $type = 'video/mp4') => UploadedFile::fake()->create($name, $kb, $type);
    $upload = fn (UploadedFile $file) => $list()->callAction(TestAction::make('create')->table(), [
        'type' => 'video', 'title' => 'Video', 'video_source' => 'upload', 'video_path' => $file,
    ]);

    $upload($video('a.avi', type: 'video/x-msvideo'))->assertHasActionErrors(['video_path']);
    $upload($video('a.mp4'))->assertHasNoActionErrors();

    $activity = $section->activities()->sole();
    $first = $activity->video_path;
    expect($activity->video_url)->toBeNull();
    $disk->assertExists($first);

    // Saving without a change keeps the file.
    $list()->callAction(TestAction::make('edit')->table($activity), ['title' => 'New'])->assertHasNoActionErrors();
    expect($activity->fresh()->video_path)->toBe($first);
    $disk->assertExists($first);

    $list()->callAction(TestAction::make('edit')->table($activity), ['video_source' => 'youtube', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ'])->assertHasNoActionErrors();
    expect($activity->fresh()->only('video_path', 'video_url'))->toBe(['video_path' => null, 'video_url' => 'https://youtu.be/dQw4w9WgXcQ']);
    $disk->assertMissing($first);

    // Deleting the whole course deletes the files too.
    $disk->put('videos/b.mp4', 'video');
    $activity->fresh()->update(['video_url' => null, 'video_path' => 'videos/b.mp4']);
    $this->course->delete();
    $disk->assertMissing('videos/b.mp4');
});

test('uploads can be 10 MB for a cover and 1 GB for a video', function () {
    expect(config('livewire.temporary_file_upload.rules'))->toContain('max:1048576');

    Storage::fake('public');
    $this->actingAs($this->admin);
    $cover = fn (int $kb) => Livewire::test(EditCourse::class, ['record' => $this->course->getRouteKey()])
        ->fillForm(['cover_image' => UploadedFile::fake()->image('cover.jpg')->size($kb)])
        ->call('save');

    $cover(10_240)->assertHasNoFormErrors();
    $cover(10_241)->assertHasFormErrors(['cover_image']);
});

test('activities with student records cannot be deleted', function () {
    $quiz = completeCourse($this->course);
    $activity = $quiz->activity;
    $this->actingAs($this->admin);

    expect($this->admin->can('delete', $activity))->toBeTrue();
    attempt($quiz);

    Livewire::test(ActivitiesRelationManager::class, ['ownerRecord' => $activity->section, 'pageClass' => EditCourse::class])
        ->assertActionHidden(TestAction::make('delete')->table($activity));
    expectNoTopicAction(contentTab($this->course), "deleteTopic{$activity->section_id}", $activity->section);
});

// ---------------------------------------------------------------- quizzes

test('opening and saving a quiz keeps the correct answers', function () {
    $quiz = completeCourse($this->course);
    $this->actingAs($this->lecturer);

    Livewire::test(EditQuiz::class, ['record' => $quiz->id])
        ->fillForm(['pass_mark' => 70])
        ->call('save')
        ->assertHasNoFormErrors();

    $options = $quiz->fresh()->questions->first()->options;
    expect($quiz->fresh()->pass_mark)->toBe(70)
        ->and($options->pluck('option_text')->all())->toBe(['True', 'False'])
        ->and($options->map->is_correct->all())->toBe([true, false]);
});

test('a question needs exactly one correct answer', function (array $correct, bool $valid) {
    $quiz = completeCourse($this->course);
    $this->actingAs($this->lecturer);

    $page = Livewire::test(EditQuiz::class, ['record' => $quiz->id])
        ->set('data.questions', [[
            'question' => 'New question', 'marks' => 1,
            'options' => [
                ['option_text' => 'A', 'is_correct' => $correct[0]],
                ['option_text' => 'B', 'is_correct' => $correct[1]],
            ],
        ]])
        ->call('save');

    $valid ? $page->assertHasNoFormErrors() : expect($page->errors()->isNotEmpty())->toBeTrue();
    expect($quiz->fresh()->questions->first()->question)->toBe($valid ? 'New question' : '1 + 1 = 2?');
})->with([
    'none' => [[false, false], false],
    'two' => [[true, true], false],
    'one' => [[false, true], true],
]);

test('a course can only have one final exam', function () {
    $quiz = completeCourse($this->course);
    $second = $quiz->activity->section->activities()->create(['type' => 'quiz', 'title' => 'Quiz 2'])->quiz()->create();
    $this->actingAs($this->admin);

    Livewire::test(EditQuiz::class, ['record' => $second->id])
        ->fillForm(['is_final_exam' => true])
        ->call('save')
        ->assertHasFormErrors(['is_final_exam']);
});

test('a quiz is locked after the first attempt, even for an admin', function () {
    $quiz = completeCourse($this->course);
    attempt($quiz);
    $this->actingAs($this->admin);

    $this->get("/admin/quizzes/{$quiz->id}/edit")->assertForbidden();
    $this->get("/admin/quizzes/{$quiz->id}")->assertOk()->assertSee('can no longer be changed');
});

// ---------------------------------------------------------------- users

test('an admin can change a role, but not their own', function () {
    $student = User::factory()->create();
    $this->actingAs($this->admin);

    Livewire::test(ManageUsers::class)
        ->callAction(TestAction::make('edit')->table($student), ['role' => 'lecturer'])
        ->assertHasNoActionErrors();

    Livewire::test(ManageUsers::class)
        ->assertActionHidden(TestAction::make('edit')->table($this->admin));

    expect($student->fresh()->role)->toBe(UserRole::Lecturer);
});

test('a topic can have a picture, and an old picture is deleted', function () {
    $disk = Storage::fake('public');
    $this->actingAs($this->lecturer);
    contentTab($this->course)
        ->callAction(topicAction('addTopic'), ['title' => 'Topic 1', 'image_path' => UploadedFile::fake()->image('a.jpg')])
        ->assertHasNoActionErrors();

    $topic = $this->course->sections()->sole();
    $first = $topic->image_path;
    $disk->assertExists($first);

    // Saving without a change keeps the picture.
    contentTab($this->course)->callAction(topicAction("editTopic{$topic->id}", $topic), ['title' => 'New'])->assertHasNoActionErrors();
    expect($topic->fresh()->only('title', 'image_path'))->toBe(['title' => 'New', 'image_path' => $first]);
    $disk->assertExists($first);

    $disk->put('topic-images/b.jpg', 'image');
    $topic->fresh()->update(['image_path' => 'topic-images/b.jpg']);
    $disk->assertMissing($first);

    $topic->fresh()->delete();
    $disk->assertMissing('topic-images/b.jpg');
});

// ---------------------------------------------------------------- home page

test('the admin chooses the large course of the home page', function () {
    $this->actingAs($this->admin);
    $edit = fn () => Livewire::test(EditCourse::class, ['record' => $this->course->getRouteKey()]);

    // Only a published course can be chosen.
    $edit()->assertActionHidden('feature')->assertActionHidden('unfeature');

    $this->course->forceFill(['status' => 'published'])->save();
    $edit()->callAction('feature')->assertHasNoActionErrors();
    expect($this->course->fresh()->isFeatured())->toBeTrue();

    $edit()->assertActionHidden('feature')->callAction('unfeature');
    expect($this->course->fresh()->isFeatured())->toBeFalse();
});

test('a lecturer cannot choose the large course', function () {
    $this->course->forceFill(['status' => 'published'])->save();

    $this->actingAs($this->lecturer);
    Livewire::test(ViewCourse::class, ['record' => $this->course->getRouteKey()])->assertActionHidden('feature');
});

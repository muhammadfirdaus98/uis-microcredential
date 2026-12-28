<?php

use App\Enums\EnrolmentStatus;
use App\Models\Activity;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->withoutVite();
    $this->student = User::factory()->create();
    $this->course = publishedCourse();
});

/**
 * A free, published course with one of each activity.
 *
 * @param  array<string, mixed>  $attributes
 */
function publishedCourse(array $attributes = []): Course
{
    $code = 'MC'.(Course::count() + 1);
    $course = new Course([
        'code' => $code,
        'title' => "Course {$code}",
        'slug' => strtolower($code),
        'fee' => 0,
        'duration_weeks' => 8,
        ...$attributes,
    ]);
    $course->status = 'published';
    $course->save();

    $first = $course->sections()->create(['title' => 'Module 1', 'sort_order' => 1]);
    $first->activities()->create(['type' => 'video', 'title' => 'Video', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'sort_order' => 1]);
    $first->activities()->create(['type' => 'reading', 'title' => 'Reading', 'body' => '<p>Secret text</p><script>alert(1)</script>', 'sort_order' => 2]);
    $second = $course->sections()->create(['title' => 'Module 2', 'sort_order' => 2]);
    $second->activities()->create(['type' => 'pdf', 'title' => 'Slides', 'file_path' => 'slides/a.pdf', 'sort_order' => 1]);
    $second->activities()->create(['type' => 'quiz', 'title' => 'Final exam', 'sort_order' => 2])->quiz()->create(['is_final_exam' => true]);

    return $course;
}

function activityOf(Course $course, string $type): Activity
{
    return $course->activities()->where('type', $type)->firstOrFail();
}

function startCourse(User $user, Course $course): Enrolment
{
    $enrolment = Enrolment::create(['user_id' => $user->id, 'course_id' => $course->id, 'fee' => 0]);
    $enrolment->activate();

    return $enrolment;
}

// ---------------------------------------------------------------- course list and course page

test('visitors see published courses only', function () {
    publishedCourse(['title' => 'Hidden draft'])->forceFill(['status' => 'draft'])->save();
    publishedCourse(['title' => 'Old one'])->forceFill(['status' => 'archived'])->save();

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('courses/index')
        ->has('courses', 1)
        ->where('courses.0.title', 'Course MC1')
        ->where('courseCount', 1));

    $this->get('/courses')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('courses/browse')
        ->has('courses.data', 1)
        ->where('courses.data.0.title', 'Course MC1')
        ->where('courses.data.0.myStatus', null));

    $this->get('/courses/mc2')->assertNotFound();
    $this->get('/courses/mc3')->assertNotFound();
});

test('the home page shows the newest course large and three more', function () {
    foreach (range(2, 5) as $number) {
        publishedCourse(['description' => "Line one\n\n".str_repeat('word ', 60)])
            ->forceFill(['published_at' => now()->addMinutes($number)])
            ->save();
    }
    Course::firstWhere('slug', 'mc5')->staff()->attach(User::factory()->create(['name' => 'Dr. Aminah']), ['role' => 'coordinator']);

    $this->travel(1)->hours();
    $page = $this->get('/')->assertOk();

    expect(array_column($page->inertiaProps('courses'), 'slug'))->toBe(['mc5', 'mc4', 'mc3', 'mc2'])
        ->and($page->inertiaProps('courseCount'))->toBe(5)
        ->and($page->inertiaProps('featuredLecturers'))->toBe(['Dr. Aminah'])
        ->and($page->inertiaProps('courses.0.summary'))->toStartWith('Line one word')->toEndWith('word…')
        ->and(mb_strlen($page->inertiaProps('courses.0.summary')))->toBeLessThanOrEqual(161);
});

test('the course that the admin chose is large on the home page', function () {
    $newest = publishedCourse(['title' => 'Newest']);
    $newest->forceFill(['published_at' => now()->addDay()])->save();
    $titles = fn () => array_column($this->get('/')->assertOk()->inertiaProps('courses'), 'title');

    expect($titles())->toBe(['Newest', 'Course MC1']);

    $this->course->feature();
    expect($titles())->toBe(['Course MC1', 'Newest']);

    // One at a time.
    $newest->feature();
    expect($titles())->toBe(['Newest', 'Course MC1'])
        ->and($this->course->fresh()->isFeatured())->toBeFalse();

    // A course that is not published is never shown.
    $this->course->fresh()->feature();
    $this->course->fresh()->forceFill(['status' => 'draft'])->save();
    expect($titles())->toBe(['Newest']);
});

test('the home page shows the first learning outcomes of the large course', function () {
    $this->course->outcomes()->delete();
    expect($this->get('/')->assertOk()->inertiaProps('featuredOutcomes'))->toBe([]);

    foreach (['One', 'Two', 'Three', 'Four'] as $order => $text) {
        $this->course->outcomes()->create(['code' => 'CLO'.($order + 1), 'description' => $text]);
    }
    expect(array_column($this->get('/')->assertOk()->inertiaProps('featuredOutcomes'), 'description'))->toBe(['One', 'Two', 'Three']);
});

test('the home page opens without any course', function () {
    $this->course->forceFill(['status' => 'draft'])->save();

    $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('courses', 0)
        ->has('featuredLecturers', 0)
        ->where('courseCount', 0));
});

test('courses can be searched', function () {
    publishedCourse(['title' => 'Tadabbur']);

    $titles = fn (string $query) => collect($this->get("/courses?{$query}")->assertOk()->inertiaProps('courses.data'))->pluck('title')->all();

    expect($titles('search=tadab'))->toBe(['Tadabbur'])
        ->and($titles('search=mc1'))->toBe(['Course MC1'])
        ->and($titles('search=nothing'))->toBe([])
        ->and($titles('search[]=x'))->toHaveCount(2);
});

test('the course cards show the first learning outcomes', function () {
    foreach (range(1, 5) as $number) {
        $this->course->outcomes()->create(['code' => "CLO {$number}", 'description' => "Outcome {$number}"]);
    }
    publishedCourse(['title' => 'Without outcomes']);

    $courses = $this->get('/courses')->assertOk()->inertiaProps('courses.data');

    expect(array_column($courses[0]['outcomes'], 'code'))->toBe(['CLO 1', 'CLO 2', 'CLO 3'])
        ->and($courses[0]['outcomes'][0]['description'])->toBe('Outcome 1')
        ->and($courses[0]['outcomeCount'])->toBe(5)
        ->and($courses[1]['outcomes'])->toBe([])
        ->and($courses[1]['outcomeCount'])->toBe(0);
});

test('courses can be filtered by price and sorted', function () {
    publishedCourse(['title' => 'Expensive', 'fee' => 160])->forceFill(['published_at' => now()->addDay()])->save();
    publishedCourse(['title' => 'Affordable', 'fee' => 50])->forceFill(['published_at' => now()->addDays(2)])->save();
    $this->course->forceFill(['published_at' => now()])->save();

    $slugs = fn (string $query) => collect($this->get("/courses?{$query}")->assertOk()->inertiaProps('courses.data'))->pluck('slug')->all();

    expect($slugs('price=free'))->toBe(['mc1'])
        ->and($slugs('price=paid'))->toBe(['mc3', 'mc2'])
        ->and($slugs('sort=fee'))->toBe(['mc1', 'mc3', 'mc2'])
        ->and($slugs('sort=newest'))->toBe(['mc3', 'mc2', 'mc1'])
        ->and($slugs('price=paid&sort=fee&search=exp'))->toBe(['mc2'])
        ->and($slugs('price[]=free&sort=wrong'))->toBe(['mc3', 'mc1', 'mc2']);
});

test('students browse and search the courses inside the student area', function () {
    publishedCourse(['title' => 'Tadabbur']);
    publishedCourse(['title' => 'Hidden draft'])->forceFill(['status' => 'draft'])->save();

    $this->actingAs($this->student)->get('/courses')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('courses/browse')
        ->has('courses.data', 2));

    $this->get('/courses?search=tadab')->assertInertia(fn (Assert $page) => $page
        ->has('courses.data', 1)
        ->where('courses.data.0.title', 'Tadabbur')
        ->where('search', 'tadab'));
});

test('the course cards show where the student is, and the fee when they can enrol', function () {
    $status = fn (string $url = '/courses') => $this->get($url)->assertOk()->inertiaProps($url === '/' ? 'courses.0.myStatus' : 'courses.data.0.myStatus');
    $enrolment = Enrolment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'fee' => 50]);

    expect($status('/'))->toBeNull();

    $this->actingAs(User::factory()->create());
    expect($status())->toBeNull();

    $this->actingAs($this->student);
    expect($status())->toBe('pending_payment');

    $enrolment->activate();
    expect($status())->toBe('active')->and($status('/'))->toBe('active');

    $this->travel(9)->weeks();
    expect($status())->toBeNull();
    $enrolment->forceFill(['status' => 'expired'])->save();
    expect($status())->toBeNull();

    // Still completed after the access ends, also with a newer enrolment.
    $enrolment->forceFill(['status' => 'completed'])->save();
    Enrolment::create(['user_id' => $this->student->id, 'course_id' => $this->course->id, 'fee' => 50])->forceFill(['status' => 'cancelled'])->save();
    expect($status())->toBe('completed');
});

test('the course page shows the lecturers of this course, without their email', function () {
    $this->get('/courses/mc1')->assertInertia(fn (Assert $page) => $page->where('course.lecturers', []));

    foreach (['Ahmad' => 'instructor', 'Zainab' => 'coordinator'] as $name => $role) {
        $this->course->staff()->attach(User::factory()->create(['name' => $name, 'email' => "{$name}@uis.test"]), ['role' => $role]);
    }

    $this->get('/courses/mc1')
        ->assertInertia(fn (Assert $page) => $page->where('course.lecturers', [
            ['name' => 'Zainab', 'isCoordinator' => true],
            ['name' => 'Ahmad', 'isCoordinator' => false],
        ]))
        ->assertDontSee('uis.test');
});

test('the public page does not leak lesson content', function () {
    activityOf($this->course, 'video')->update(['description' => 'Inside info']);
    activityOf($this->course, 'pdf')->update(['title' => 'Hidden notes', 'is_visible' => false]);

    $this->get('/courses/mc1')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('courses/show')->has('course.topics', 2)->where('enrolment', null))
        ->assertDontSee('Secret text')->assertDontSee('dQw4w9WgXcQ')->assertDontSee('slides/a.pdf')
        ->assertDontSee('Inside info')->assertDontSee('Hidden notes');
});

test('the course page shows the introduction of each topic, and pictures when every topic has one', function () {
    [$one, $two] = $this->course->sections;
    $one->update(['intro' => '<p>After this topic you can</p><script>bad()</script>', 'image_path' => 'topic-images/one.jpg']);
    $two->update(['intro' => '<p></p>']);
    $topics = fn () => $this->get('/courses/mc1')->assertOk()->inertiaProps('course.topics');

    expect($topics()[0]['intro'])->toContain('After this topic')->not->toContain('script')
        ->and($topics()[1]['intro'])->toBeNull()
        ->and(array_column($topics(), 'imageUrl'))->toBe([null, null]);

    $two->update(['image_path' => 'topic-images/two.jpg']);
    expect($topics()[0]['imageUrl'])->toEndWith('storage/topic-images/one.jpg')
        ->and($topics()[1]['imageUrl'])->toEndWith('storage/topic-images/two.jpg');
});

// ---------------------------------------------------------------- enrolling

test('a visitor logs in first and then comes back to the enrolment page', function () {
    $this->get('/courses/mc1/enrol')->assertRedirect(route('login'));

    $this->post(route('login.store'), ['email' => $this->student->email, 'password' => 'password'])
        ->assertRedirect(url('/courses/mc1/enrol'));
});

test('a student must verify their email first', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->post('/courses/mc1/enrol', ['certificate_name' => 'Nur Aisyah', 'age_confirmed' => '1'])
        ->assertRedirect(route('verification.notice'));

    expect(Enrolment::count())->toBe(0);
});

test('a student can enrol in a free course', function () {
    $this->freezeSecond();

    $this->actingAs($this->student)->post('/courses/mc1/enrol', ['certificate_name' => 'Nur Aisyah', 'age_confirmed' => '1'])->assertRedirect('/learn/mc1');

    $enrolment = $this->student->enrolmentIn($this->course);
    expect($enrolment->status)->toBe(EnrolmentStatus::Active)
        ->and($enrolment->access_until->equalTo(now()->addWeeks(8)))->toBeTrue()
        ->and($this->student->fresh()->hasConfirmedAge())->toBeTrue();
});

test('access never ends when the course has no time limit', function () {
    $this->course->update(['duration_weeks' => null]);

    $this->actingAs($this->student)->post('/courses/mc1/enrol', ['certificate_name' => 'Nur Aisyah', 'age_confirmed' => '1']);

    expect($this->student->enrolmentIn($this->course)->access_until)->toBeNull();
});

test('the student must be 18 or above, and is only asked once', function () {
    $this->actingAs($this->student);

    $this->post('/courses/mc1/enrol')->assertSessionHasErrors('age_confirmed');
    expect(Enrolment::count())->toBe(0);

    $this->post('/courses/mc1/enrol', ['certificate_name' => 'Nur Aisyah', 'age_confirmed' => '1'])->assertSessionHasNoErrors();

    publishedCourse();
    $this->actingAs($this->student->fresh());
    $this->get('/courses/mc2/enrol')->assertInertia(fn (Assert $page) => $page->where('needsAgeConfirmation', false));
    $this->post('/courses/mc2/enrol')->assertRedirect('/learn/mc2');
});

test('pressing enrol twice creates one enrolment', function () {
    $this->actingAs($this->student);
    $this->post('/courses/mc1/enrol', ['certificate_name' => 'Nur Aisyah', 'age_confirmed' => '1'])->assertRedirect('/learn/mc1');
    $this->post('/courses/mc1/enrol', ['certificate_name' => 'Nur Aisyah', 'age_confirmed' => '1'])->assertRedirect('/learn/mc1');

    expect(Enrolment::count())->toBe(1);
});

test('paid, closed and hidden courses cannot be joined for free', function () {
    publishedCourse(['fee' => 50]);
    publishedCourse(['enrolment_open' => false]);
    publishedCourse()->forceFill(['status' => 'draft'])->save();
    $this->actingAs($this->student);

    foreach (['mc2', 'mc3', 'mc4'] as $slug) {
        $this->get("/courses/{$slug}/enrol")->assertRedirect("/courses/{$slug}");
        $this->post("/courses/{$slug}/enrol", ['certificate_name' => 'Nur Aisyah', 'age_confirmed' => '1', 'no_refund_accepted' => '1'])->assertRedirect("/courses/{$slug}");
    }

    expect(Enrolment::count())->toBe(0);
});

test('after the access ends the student can enrol again and starts from zero', function () {
    $old = startCourse($this->student, $this->course);
    $old->completions()->create(['activity_id' => activityOf($this->course, 'video')->id, 'completed_at' => now()]);
    $this->travel(9)->weeks();
    $this->actingAs($this->student)->get('/learn/mc1')->assertRedirect(route('dashboard'));

    $this->post('/courses/mc1/enrol', ['certificate_name' => 'Nur Aisyah', 'age_confirmed' => '1'])->assertRedirect('/learn/mc1');

    $new = $this->student->enrolmentIn($this->course);
    expect($new->is($old))->toBeFalse()
        ->and($new->completions()->count())->toBe(0)
        ->and($old->fresh()->status)->toBe(EnrolmentStatus::Expired);

    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->has('enrolments', 1)->where('enrolments.0.hasAccess', true));
});

// ---------------------------------------------------------------- learning

test('only enrolled students can open lessons and files', function () {
    Storage::fake('local')->put('slides/a.pdf', 'pdf');
    $pdf = activityOf($this->course, 'pdf');
    $urls = ['/learn/mc1', "/learn/mc1/topics/{$pdf->section_id}", "/learn/mc1/{$pdf->id}", "/learn/mc1/{$pdf->id}/file"];

    foreach ($urls as $url) {
        $this->get($url)->assertRedirect(route('login'));
    }

    $this->actingAs($this->student);
    foreach ($urls as $url) {
        $this->get($url)->assertRedirect('/courses/mc1');
    }
    $this->post("/learn/mc1/{$pdf->id}/complete")->assertRedirect('/courses/mc1');

    startCourse($this->student, $this->course);
    $this->get("/learn/mc1/{$pdf->id}/file")->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertStreamedContent('pdf');

    $this->travel(9)->weeks();
    foreach ($urls as $url) {
        $this->get($url)->assertRedirect(route('dashboard'));
    }
});

test('a student cannot reach another course through their own course', function () {
    Storage::fake('local')->put('slides/a.pdf', 'pdf');
    $pdf = activityOf(publishedCourse(), 'pdf');
    startCourse($this->student, $this->course);
    $this->actingAs($this->student);

    $this->get("/learn/mc1/{$pdf->id}")->assertNotFound();
    $this->get("/learn/mc1/topics/{$pdf->section_id}")->assertNotFound();
    $this->get("/learn/mc1/{$pdf->id}/file")->assertNotFound();
    $this->post("/learn/mc1/{$pdf->id}/complete")->assertNotFound();
});

test('a lesson shows its content, with unsafe html removed', function () {
    startCourse($this->student, $this->course);
    $this->actingAs($this->student);

    $this->get('/learn/mc1/'.activityOf($this->course, 'reading')->id)->assertInertia(fn (Assert $page) => $page
        ->component('learn/show')
        ->where('lesson.body', fn (string $body) => str_contains($body, 'Secret text') && ! str_contains($body, 'script')));

    $this->get('/learn/mc1/'.activityOf($this->course, 'video')->id)->assertInertia(fn (Assert $page) => $page
        ->where('lesson.youtubeId', 'dQw4w9WgXcQ'));
});

test('an uploaded video is private and sent in small parts', function () {
    $size = 5 * 1024 * 1024;
    Storage::fake('local')->put('videos/a.mp4', str_repeat('v', $size));
    $video = activityOf($this->course, 'video');
    $video->update(['video_url' => null, 'video_path' => 'videos/a.mp4']);
    $url = "/learn/mc1/{$video->id}/file";

    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($this->student)->get($url)->assertRedirect();

    startCourse($this->student, $this->course);
    $this->get("/learn/mc1/{$video->id}")
        ->assertInertia(fn (Assert $page) => $page->where('lesson.hasVideoFile', true)->where('lesson.youtubeId', null))
        ->assertDontSee('videos/a.mp4');

    $part = 4 * 1024 * 1024;
    $this->get($url, ['Range' => 'bytes=0-'])->assertStatus(206)->assertHeader('Content-Range', 'bytes 0-'.($part - 1)."/{$size}");
    $this->get($url, ['Range' => "bytes={$part}-"])->assertStatus(206)->assertHeader('Content-Range', "bytes {$part}-".($size - 1)."/{$size}");
    $this->get($url, ['Range' => 'bytes=10-19'])->assertStatus(206)->assertHeader('Content-Range', "bytes 10-19/{$size}");
});

test('each new topic opens with its introduction, then the lessons follow', function () {
    startCourse($this->student, $this->course);
    [$one, $two] = $this->course->sections->all();
    $one->update(['intro' => '<p>After this topic you can</p><script>bad()</script>']);
    [$video, $reading, $pdf, $quiz] = ['video', 'reading', 'pdf', 'quiz'];
    $id = fn (string $type) => activityOf($this->course, $type)->id;
    $this->actingAs($this->student);

    $this->get('/learn/mc1')->assertRedirect("/learn/mc1/topics/{$one->id}");
    $this->get("/learn/mc1/topics/{$one->id}")->assertInertia(fn (Assert $page) => $page
        ->component('learn/topic')
        ->where('topic.intro', fn (string $html) => str_contains($html, 'After this') && ! str_contains($html, 'script'))
        ->where('startUrl', "/learn/mc1/{$id($video)}")
        ->where('isStarted', false));

    $this->post("/learn/mc1/{$id($video)}/complete")->assertRedirect("/learn/mc1/{$id($reading)}");
    $this->post("/learn/mc1/{$id($video)}/complete"); // twice is harmless
    $this->get('/learn/mc1')->assertRedirect("/learn/mc1/{$id($reading)}");
    $this->post("/learn/mc1/{$id($reading)}/complete")->assertRedirect("/learn/mc1/topics/{$two->id}");
    $this->get("/learn/mc1/{$id($pdf)}")->assertInertia(fn (Assert $page) => $page
        ->where('progress', 50)
        ->where('previousUrl', "/learn/mc1/{$id($reading)}")
        ->where('nextUrl', "/learn/mc1/{$id($quiz)}"));
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('enrolments.0.progress', 50));
});

test('headings group the lessons below them and are not lessons themselves', function () {
    $topic = $this->course->sections()->create(['title' => 'Module 3', 'sort_order' => 3]);
    $add = fn (string $type, string $title, int $order, bool $visible = true) => $topic->activities()->create([
        'type' => $type, 'title' => $title, 'sort_order' => $order, 'is_visible' => $visible, 'is_required' => $type !== 'heading',
    ]);
    $add('reading', 'Before', 1);
    $heading = $add('heading', 'Bahan Bacaan', 2);
    $add('reading', 'Inside', 3);
    $add('heading', 'Empty heading', 4);
    $add('reading', 'Hidden one', 5, visible: false);
    startCourse($this->student, $this->course);

    $this->actingAs($this->student)->get("/learn/mc1/topics/{$topic->id}")->assertInertia(fn (Assert $page) => $page
        ->has('topic.groups', 2)
        ->where('topic.groups.0.title', null)->where('topic.groups.0.lessons.0.title', 'Before')
        ->where('topic.groups.1.title', 'Bahan Bacaan')->where('topic.groups.1.lessons.0.title', 'Inside'));
    $this->get("/learn/mc1/{$heading->id}")->assertNotFound();
    $this->post("/learn/mc1/{$heading->id}/complete")->assertNotFound();
});

test('hidden activities cannot be opened and do not count for the progress', function () {
    Storage::fake('local')->put('slides/a.pdf', 'pdf');
    startCourse($this->student, $this->course);
    $pdf = activityOf($this->course, 'pdf');
    $pdf->update(['is_visible' => false]);
    $this->actingAs($this->student);

    $this->get("/learn/mc1/{$pdf->id}")->assertNotFound();
    $this->get("/learn/mc1/{$pdf->id}/file")->assertNotFound();
    $this->post("/learn/mc1/{$pdf->id}/complete")->assertNotFound();

    $this->post('/learn/mc1/'.activityOf($this->course, 'video')->id.'/complete');
    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('enrolments.0.progress', 33)); // 1 of 3
});

test('a quiz cannot be ticked as done', function () {
    $enrolment = startCourse($this->student, $this->course);

    $this->actingAs($this->student)
        ->post('/learn/mc1/'.activityOf($this->course, 'quiz')->id.'/complete')
        ->assertForbidden();

    expect($enrolment->completions()->count())->toBe(0);
});

test('enrolled students keep their course after it is archived', function () {
    startCourse($this->student, $this->course);
    $this->course->forceFill(['status' => 'archived'])->save();
    $this->actingAs($this->student);

    $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->has('enrolments', 1)->where('enrolments.0.courseIsPublic', false));
    $this->get('/learn/mc1/'.activityOf($this->course, 'video')->id)->assertOk();
});

test('students only see their own courses', function () {
    startCourse(User::factory()->create(), $this->course);

    $this->actingAs($this->student)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->has('enrolments', 0));
});

// ---------------------------------------------------------------- other rules

test('an account with course records cannot be deleted', function () {
    startCourse($this->student, $this->course);

    $this->actingAs($this->student)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasErrors('password');

    $this->assertAuthenticated();
    expect($this->student->fresh())->not->toBeNull();
});

test('youtube links are recognised', function (string $url, ?string $id) {
    expect(Activity::youtubeId($url))->toBe($id);
})->with([
    ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://www.youtube.com/watch?app=desktop&v=dQw4w9WgXcQ&t=10s', 'dQw4w9WgXcQ'],
    ['https://youtu.be/dQw4w9WgXcQ?si=abc', 'dQw4w9WgXcQ'],
    ['https://www.youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
    ['https://www.youtube.com/@uis', null],
    ['https://www.youtube.com/playlist?list=PL123', null],
    ['https://evil.example/watch?v=dQw4w9WgXcQ', null],
    ['javascript:alert(1)//youtu.be/dQw4w9WgXcQ', null],
]);

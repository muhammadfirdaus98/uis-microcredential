<?php

use App\Actions\DeleteQuizAttempt;
use App\Enums\EnrolmentStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Filament\Resources\CertificateTemplates\Pages\ManageCertificateTemplates;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ViewCourse;
use App\Filament\Resources\Courses\RelationManagers\BadgesRelationManager;
use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\TopicBadge;
use App\Models\User;
use App\Notifications\CertificateReady;
use App\Support\BadgeImage;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Storage::fake('local');
    Storage::fake('public');
    Notification::fake();
    Filament::setCurrentPanel('admin');

    $this->course = new Course(['code' => 'MC1', 'title' => 'Programming', 'slug' => 'mc1', 'fee' => 0, 'duration_weeks' => 8]);
    $this->course->status = 'published';
    $this->course->save();

    $this->topic = $this->course->sections()->create(['title' => 'Topic 1', 'badge_path' => 'badges/one.png', 'sort_order' => 1]);
    $this->lesson = $this->topic->activities()->create(['type' => 'reading', 'title' => 'Text', 'body' => 'x', 'sort_order' => 1]);
    $this->optional = $this->topic->activities()->create(['type' => 'reading', 'title' => 'More', 'body' => 'x', 'is_required' => false, 'sort_order' => 2]);

    $this->examTopic = $this->course->sections()->create(['title' => 'Topic 2', 'sort_order' => 2]);
    $this->exam = $this->examTopic->activities()->create(['type' => 'quiz', 'title' => 'Exam', 'sort_order' => 1])->quiz()->create(['pass_mark' => 50, 'is_final_exam' => true]);
    $question = $this->exam->questions()->create(['question' => '1 + 1?', 'marks' => 1]);
    $this->right = $question->options()->create(['option_text' => '2', 'is_correct' => true]);
    $question->options()->create(['option_text' => '3']);

    $this->student = User::factory()->create(['name' => 'Nur Aisyah']);
    $this->enrolment = new Enrolment(['course_id' => $this->course->id, 'fee' => 0]);
    $this->enrolment->user()->associate($this->student)->activate();
});

function staffMember(UserRole $role): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role])->save();

    return $user;
}

/**
 * Passes the exam and says that the name is correct.
 */
function finishCourse(bool $confirmName = true): void
{
    $test = test();
    $exam = "/learn/mc1/{$test->exam->activity_id}/attempts";

    $test->actingAs($test->student)->post("/learn/mc1/{$test->lesson->id}/complete");
    $test->post($exam);
    $attempt = $test->exam->attempts()->latest('id')->firstOrFail();
    $test->post("{$exam}/{$attempt->id}/submit", ['answers' => [$test->right->question_id => $test->right->id]]);

    if ($confirmName) {
        $test->post("/enrolments/{$test->enrolment->id}/certificate")->assertRedirect('/certificates');
    }
}

/**
 * The start of a real JPG file, which is all that is needed to read its size.
 */
function jpg(int $width = 3508, int $height = 2481, int $channels = 3): string
{
    return "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00"
        ."\xFF\xC0".pack('nCnnC', 8 + 3 * $channels, 8, $height, $width, $channels).str_repeat("\x01\x11\x00", $channels)."\xFF\xD9";
}

function template(array $attributes = []): CertificateTemplate
{
    Storage::disk('local')->put('certificate-templates/t.jpg', jpg());

    return CertificateTemplate::create(['name' => 'UIS', 'image_path' => 'certificate-templates/t.jpg', ...$attributes])->refresh();
}

test('passing the final exam gives one certificate and one email', function () {
    template()->makeCurrent();
    finishCourse();

    $certificate = Certificate::sole();
    expect($certificate->only(['student_name', 'course_title']))->toBe(['student_name' => 'Nur Aisyah', 'course_title' => 'Programming'])
        ->and($certificate->serial_no)->toMatch('/^UIS-MC-\d{4}-\d{5}$/')
        ->and($certificate->verify_code)->toMatch('/^[2-9A-HJ-NP-Z]{12}$/')
        ->and($certificate->template->name)->toBe('UIS');

    $this->enrolment->refresh()->complete();
    $this->artisan('awards:sync')->assertSuccessful();

    expect(Certificate::count())->toBe(1);
    Notification::assertSentToTimes($this->student, CertificateReady::class, 1);
});

test('the name on the certificate does not change with the profile', function () {
    finishCourse();
    $this->student->update(['name' => 'Someone Else']);
    $this->course->update(['title' => 'New title']);

    expect(Certificate::sole()->student_name)->toBe('Nur Aisyah')->and(Certificate::sole()->course_title)->toBe('Programming');
});

test('the student opens the pdf, also after the access ended', function () {
    template()->makeCurrent();
    finishCourse();
    $this->travel(1)->years();

    $response = $this->get(route('certificates.show', Certificate::sole()))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($response->getContent())->toStartWith('%PDF');

    $this->get(route('certificates.index'))->assertInertia(fn ($page) => $page
        ->component('certificates/index')->has('certificates', 1)->has('badges', 1)->where('badges.0.title', 'Topic 1'));
});

test('nobody else opens the pdf', function () {
    template()->makeCurrent();
    finishCourse();
    $url = route('certificates.show', Certificate::sole());

    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    $this->actingAs(staffMember(UserRole::Lecturer))->get($url)->assertForbidden();
    $this->actingAs(staffMember(UserRole::Finance))->get($url)->assertForbidden();
    $this->actingAs(staffMember(UserRole::Admin))->get($url)->assertOk();

    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));
});

test('without a template the student is told to wait, and later it works', function () {
    finishCourse();
    $url = route('certificates.show', Certificate::sole());

    $this->get($url)->assertRedirect(route('certificates.index'));

    $template = template();
    $template->makeCurrent();
    $this->get($url)->assertOk();
    expect(Certificate::sole()->certificate_template_id)->toBe($template->id);
});

test('an issued certificate keeps its design when the template changes', function () {
    $old = template();
    $old->makeCurrent();
    finishCourse();

    $new = template(['name' => 'New']);
    $new->makeCurrent();
    $this->get(route('certificates.show', Certificate::sole()))->assertOk();

    expect(Certificate::sole()->certificate_template_id)->toBe($old->id)
        ->and(CertificateTemplate::where('is_current', true)->pluck('id')->all())->toBe([$new->id]);
});

test('anyone can check a certificate with its code', function () {
    finishCourse();
    auth()->logout();
    $code = Certificate::sole()->verify_code;

    $this->get('/verify?code='.urlencode(strtolower(chunk_split($code, 4, ' '))))->assertRedirect(route('verify.show', Certificate::formatCode($code)));
    $this->get(Certificate::sole()->verifyUrl())->assertInertia(fn ($page) => $page
        ->component('verify')
        ->where('certificate.studentName', 'Nur Aisyah')
        ->where('certificate.isValid', true)
        ->missing('certificate.id')->missing('certificate.email'));
});

test('a wrong code or the number does not show a name', function (string $code) {
    finishCourse();

    $this->get("/verify/{$code}")->assertOk()->assertInertia(fn ($page) => $page->where('certificate', null));
})->with(['AAAA-AAAA-AAAA', 'UIS-MC-2026-00001', '%', '---']);

test('the number is not the code', function () {
    finishCourse();
    $serial = Certificate::sole()->serial_no;

    // A number that does not exist gets the same answer, so nobody learns anything from it.
    foreach ([$serial, 'UIS-MC-2026-99999'] as $number) {
        $this->followingRedirects()->get('/verify?code='.$number)->assertInertia(fn ($page) => $page
            ->where('code', $number)
            ->where('isNumber', true)
            ->where('certificate', null));
    }
});

test('an admin cancels a certificate and makes it valid again', function () {
    template()->makeCurrent();
    finishCourse();
    $certificate = Certificate::sole();
    $admin = staffMember(UserRole::Admin);

    $this->actingAs($admin);
    Livewire::test(ListCertificates::class)
        ->callAction(TestAction::make('cancelCertificate')->table($certificate), ['reason' => 'Wrong person'])
        ->assertHasNoFormErrors();

    expect($certificate->refresh()->isValid())->toBeFalse()->and($certificate->revoked_by)->toBe($admin->id);
    $this->get($certificate->verifyUrl())->assertInertia(fn ($page) => $page->where('certificate.isValid', false))->assertDontSee('Wrong person');
    $this->actingAs($this->student)->get(route('certificates.show', $certificate))->assertForbidden();

    $this->actingAs($admin);
    Livewire::test(ListCertificates::class)->callAction(TestAction::make('restoreCertificate')->table($certificate));
    expect($certificate->refresh()->isValid())->toBeTrue();
});

test('an admin corrects a name without changing the number', function () {
    finishCourse();
    $certificate = Certificate::sole();
    $this->actingAs(staffMember(UserRole::Admin));

    Livewire::test(ListCertificates::class)
        ->callAction(TestAction::make('correctName')->table($certificate), ['student_name' => 'Nur Aisyah binti Ahmad']);

    expect($certificate->fresh()->student_name)->toBe('Nur Aisyah binti Ahmad')->and($certificate->fresh()->serial_no)->toBe($certificate->serial_no);
});

test('deleting the passed exam cancels the certificate, and passing again brings it back', function () {
    template()->makeCurrent();
    finishCourse();
    $serial = Certificate::sole()->serial_no;

    app(DeleteQuizAttempt::class)($this->exam->attempts()->sole());

    expect(Certificate::sole()->isValid())->toBeFalse()
        ->and($this->enrolment->refresh()->status)->toBe(EnrolmentStatus::Active)
        ->and($this->enrolment->badges()->pluck('section_id')->all())->toBe([$this->topic->id]);

    finishCourse();

    expect(Certificate::sole()->isValid())->toBeTrue()->and(Certificate::sole()->serial_no)->toBe($serial);
});

test('a badge needs every required lesson of the topic', function () {
    $second = $this->topic->activities()->create(['type' => 'reading', 'title' => 'Second', 'body' => 'x', 'sort_order' => 3]);
    $this->actingAs($this->student);

    $this->post("/learn/mc1/{$this->lesson->id}/complete");
    expect(TopicBadge::count())->toBe(0);

    $this->post("/learn/mc1/{$second->id}/complete");
    $this->post("/learn/mc1/{$this->optional->id}/complete");
    expect(TopicBadge::sole()->section_id)->toBe($this->topic->id);

    $this->get("/learn/mc1/topics/{$this->topic->id}")->assertInertia(fn ($page) => $page->where('topic.badge.isEarned', true));
});

test('a badge without a picture is not shown until there is one', function () {
    finishCourse();

    $this->get(route('certificates.index'))->assertInertia(fn ($page) => $page->has('badges', 1));
    $this->examTopic->update(['badge_path' => 'badges/two.png']);
    $this->get(route('certificates.index'))->assertInertia(fn ($page) => $page->has('badges', 2));
});

test('students get a badge for a topic that became complete later', function () {
    $this->enrolment->completions()->create(['activity_id' => $this->lesson->id, 'completed_at' => now()]);
    $this->enrolment->forceFill(['status' => EnrolmentStatus::Completed, 'completed_at' => now()])->save();

    $this->artisan('awards:sync')->assertSuccessful();

    expect(TopicBadge::count())->toBe(1)->and(Certificate::count())->toBe(0);
});

test('a lecturer adds badges to their own draft course only', function () {
    $lecturer = staffMember(UserRole::Lecturer);
    $this->course->staff()->attach($lecturer, ['role' => 'instructor']);
    $this->actingAs($lecturer);
    $tab = fn (string $page) => Livewire::test(BadgesRelationManager::class, ['ownerRecord' => $this->course->refresh(), 'pageClass' => $page]);

    $tab(ViewCourse::class)->assertOk()->assertActionHidden(TestAction::make('uploadBadge')->table($this->topic));

    $this->course->forceFill(['status' => 'draft'])->save();
    $tab(EditCourse::class)
        ->callAction(TestAction::make('uploadBadge')->table($this->examTopic), ['badge_path' => UploadedFile::fake()->createWithContent('badge.jpg', jpg(800, 800))])
        ->assertHasNoFormErrors();

    expect($this->examTopic->fresh()->badge_path)->toStartWith('badges/');
});

test('a badge must really be a png or jpg', function (string $name, string $content) {
    $this->actingAs(staffMember(UserRole::Admin));

    Livewire::test(BadgesRelationManager::class, ['ownerRecord' => $this->course, 'pageClass' => EditCourse::class])
        ->callAction(TestAction::make('uploadBadge')->table($this->examTopic), ['badge_path' => UploadedFile::fake()->createWithContent($name, $content)])
        ->assertHasFormErrors(['badge_path']);
})->with([
    'svg' => ['badge.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
    'svg with a png name' => ['badge.png', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
    'far too large' => ['badge.jpg', fn () => jpg(20000, 20000)],
]);

test('a big badge becomes small, also when a jpg has a png name', function (string $type) {
    $image = imagecreatetruecolor(2000, 1000);
    imagesavealpha($image, true);
    imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
    ob_start();
    $type === 'png' ? imagepng($image) : imagejpeg($image);
    Storage::disk('public')->put('badges/big.png', ob_get_clean());

    $path = BadgeImage::shrink('badges/big.png');
    $small = imagecreatefromstring(Storage::disk('public')->get($path));

    expect($path)->toEndWith(".{$type}")->and([imagesx($small), imagesy($small)])->toBe([800, 400]);
    Storage::disk('public')->assertMissing('badges/big.png');

    if ($type === 'png') {
        expect(imagecolorsforindex($small, imagecolorat($small, 5, 5))['alpha'])->toBe(127);
    }
})->with(['png', 'jpg'])->skip(! extension_loaded('gd'), 'Needs the GD extension.');

test('the course preview is for the staff of that course', function () {
    template()->makeCurrent();
    $url = route('courses.certificate-preview', $this->course);
    $lecturer = staffMember(UserRole::Lecturer);

    $this->actingAs($this->student)->get($url)->assertForbidden();
    $this->actingAs($lecturer)->get($url)->assertForbidden();
    $this->course->staff()->attach($lecturer, ['role' => 'instructor']);
    $this->get($url)->assertOk();
});

test('only an admin manages templates and certificates', function (UserRole $role) {
    $template = template();
    $this->actingAs(staffMember($role));

    $this->get('/admin/certificate-templates')->assertForbidden();
    $this->get('/admin/certificates')->assertForbidden();
    $this->get(route('certificate-templates.preview', $template))->assertForbidden();
})->with([UserRole::Lecturer, UserRole::Finance, UserRole::Student]);

test('an admin uploads a template, and the first one is used at once', function () {
    $this->actingAs(staffMember(UserRole::Admin));
    $upload = fn (string $name) => Livewire::test(ManageCertificateTemplates::class)
        ->callAction(CreateAction::class, ['name' => $name, 'image_path' => UploadedFile::fake()->createWithContent('a.jpg', jpg())])
        ->assertHasNoFormErrors();

    $upload('First');
    $upload('Second');

    expect(CertificateTemplate::current()->name)->toBe('First');
    Storage::disk('local')->assertExists(CertificateTemplate::current()->image_path);
    $this->get(route('certificate-templates.preview', CertificateTemplate::current()))->assertOk()->assertHeader('Content-Type', 'application/pdf');

    Livewire::test(ManageCertificateTemplates::class)
        ->callAction(TestAction::make('makeCurrent')->table(CertificateTemplate::firstWhere('name', 'Second')));
    expect(CertificateTemplate::current()->name)->toBe('Second');
});

test('a picture that would print badly is refused', function (string $content) {
    $this->actingAs(staffMember(UserRole::Admin));

    Livewire::test(ManageCertificateTemplates::class)
        ->callAction(CreateAction::class, ['name' => 'X', 'image_path' => UploadedFile::fake()->createWithContent('a.jpg', $content)])
        ->assertHasFormErrors(['image_path']);

    expect(CertificateTemplate::count())->toBe(0);
})->with([
    'too small' => fn () => jpg(1754, 1240),
    'portrait' => fn () => jpg(2481, 3508),
    'print colors' => fn () => jpg(channels: 4),
    'not a picture' => fn () => '<?php echo 1;',
]);

test('a template on issued certificates cannot be deleted', function () {
    $old = template();
    $old->makeCurrent();
    finishCourse();
    template(['name' => 'New'])->makeCurrent();
    $this->actingAs(staffMember(UserRole::Admin));

    Livewire::test(ManageCertificateTemplates::class)->assertActionHidden(TestAction::make(DeleteAction::class)->table($old));
});

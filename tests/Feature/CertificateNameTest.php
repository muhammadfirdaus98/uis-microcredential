<?php

use App\Actions\EnrolStudent;
use App\Actions\ExtendAccess;
use App\Enums\EnrolmentStatus;
use App\Enums\NameRequestStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Courses\Pages\ViewCourse;
use App\Filament\Resources\Courses\RelationManagers\StudentsRelationManager;
use App\Filament\Resources\NameRequests\Pages\ListNameRequests;
use App\Filament\Resources\Payments\Pages\ViewPayment;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\NameRequest;
use App\Models\User;
use App\Notifications\AccessExtended;
use App\Notifications\CertificateReady;
use App\Notifications\CourseCompleted;
use App\Notifications\NameCorrectionRequested;
use App\Notifications\NameCorrectionReviewed;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    Notification::fake();
    Filament::setCurrentPanel('admin');

    $this->course = new Course(['code' => 'MC1', 'title' => 'Programming', 'slug' => 'mc1', 'fee' => 0, 'duration_weeks' => 8]);
    $this->course->status = 'published';
    $this->course->save();

    $topic = $this->course->sections()->create(['title' => 'Topic 1']);
    $this->lesson = $topic->activities()->create(['type' => 'reading', 'title' => 'Text', 'body' => 'x']);
    $this->exam = $topic->activities()->create(['type' => 'quiz', 'title' => 'Exam'])->quiz()->create(['pass_mark' => 50, 'is_final_exam' => true, 'time_limit_minutes' => 30]);
    $question = $this->exam->questions()->create(['question' => '1 + 1?', 'marks' => 1]);
    $this->right = $question->options()->create(['option_text' => '2', 'is_correct' => true]);

    $this->student = User::factory()->create(['name' => 'ninja99']);
    $this->admin = User::factory()->create();
    $this->admin->forceFill(['role' => UserRole::Admin])->save();
});

function enrolAs(string $name = 'Nur Aisyah binti Ahmad'): Enrolment
{
    $test = test();
    $test->actingAs($test->student)
        ->post('/courses/mc1/enrol', ['certificate_name' => $name, 'age_confirmed' => '1'])
        ->assertSessionHasNoErrors();
    $test->student->refresh();

    return Enrolment::query()->latest('id')->firstOrFail();
}

function finishedEnrolment(): Enrolment
{
    $enrolment = enrolAs();
    $enrolment->complete();

    return $enrolment;
}

function studentsTab()
{
    return Livewire::test(StudentsRelationManager::class, ['ownerRecord' => test()->course, 'pageClass' => ViewCourse::class]);
}

test('the full name is asked once when enrolling, and then it is locked', function () {
    $this->actingAs($this->student)->post('/courses/mc1/enrol', ['age_confirmed' => '1'])->assertSessionHasErrors('certificate_name');
    $this->get('/courses/mc1/enrol')->assertInertia(fn ($page) => $page->where('certificateName.canEdit', true)->where('certificateName.current', null));

    enrolAs('  Nur   Aisyah binti Ahmad ');
    expect($this->student->certificateName())->toBe('Nur Aisyah binti Ahmad')->and($this->student->name)->toBe('ninja99');

    $second = $this->course->replicate(['slug', 'code']);
    $second->fill(['slug' => 'mc2', 'code' => 'MC2'])->save();
    $this->get('/courses/mc2/enrol')->assertInertia(fn ($page) => $page->where('certificateName.canEdit', false));
    $this->post('/courses/mc2/enrol', ['certificate_name' => 'My Friend'])->assertRedirect('/learn/mc2');

    expect($this->student->fresh()->certificateName())->toBe('Nur Aisyah binti Ahmad');
});

test('names of all kinds are accepted', function (string $name) {
    enrolAs($name);

    expect($this->student->certificateName())->toBe($name);
})->with(["Siti Nur'ain binti Abd. Rahman", 'Raju A/L Muthu', 'Tan Mei-Ling @ Maria', 'José Núñez', 'Lee (Li) Wei']);

test('an ic number or nonsense is not a name', function (mixed $name) {
    $this->actingAs($this->student)
        ->post('/courses/mc1/enrol', ['certificate_name' => $name, 'age_confirmed' => '1'])
        ->assertSessionHasErrors('certificate_name');

    expect(Enrolment::count())->toBe(0);
})->with(['010203-10-1234', 'Ali 010203101234', 'A', '   ', '<b>Ali</b>', [['x']], str_repeat('a', 101)]);

test('the certificate is made only after the student confirms the name', function () {
    $enrolment = finishedEnrolment();
    $this->artisan('awards:sync')->assertSuccessful();
    expect(Certificate::count())->toBe(0);

    $this->get('/certificates')->assertInertia(fn ($page) => $page
        ->has('waiting', 1)->where('waiting.0.courseTitle', 'Programming')->where('certificateName.current', 'Nur Aisyah binti Ahmad'));

    $this->post("/enrolments/{$enrolment->id}/certificate")->assertRedirect('/certificates');
    $this->post("/enrolments/{$enrolment->id}/certificate");

    expect(Certificate::sole()->student_name)->toBe('Nur Aisyah binti Ahmad');
    Notification::assertSentToTimes($this->student, CertificateReady::class, 1);
    $this->get('/certificates')->assertInertia(fn ($page) => $page->has('waiting', 0)->has('certificates', 1));
});

test('only the student gets the certificate, and only after passing', function () {
    $enrolment = enrolAs();
    $this->post("/enrolments/{$enrolment->id}/certificate");
    expect(Certificate::count())->toBe(0);

    $enrolment->complete();
    $this->actingAs(User::factory()->create())->post("/enrolments/{$enrolment->id}/certificate")->assertNotFound();
    expect(Certificate::count())->toBe(0);
});

test('a student cannot bring back a cancelled certificate', function () {
    $enrolment = finishedEnrolment();
    $this->post("/enrolments/{$enrolment->id}/certificate");
    $this->travel(1)->days();
    Certificate::sole()->cancel('False name', $this->admin);

    $this->post("/enrolments/{$enrolment->id}/certificate");
    $this->put('/certificate-name', ['certificate_name' => 'Nur Aisyah']);
    $this->actingAs($this->admin);
    Livewire::test(ListNameRequests::class)->callAction(TestAction::make('approve')->table(NameRequest::sole()));

    expect(Certificate::sole()->isValid())->toBeFalse();
});

test('the reminder email is only for students who did not confirm yet', function () {
    $enrolment = finishedEnrolment();
    Notification::assertSentTo($this->student, CourseCompleted::class, function (CourseCompleted $mail) {
        expect($mail->delay)->not->toBeNull()->and((string) $mail->toMail($this->student)->render())->toContain('/certificates');

        return $mail->shouldSend($this->student, 'mail');
    });

    $this->post("/enrolments/{$enrolment->id}/certificate");
    expect((new CourseCompleted($enrolment->fresh()))->shouldSend($this->student, 'mail'))->toBeFalse();
});

test('a locked name changes only after an admin approves it, and then the certificate is made', function () {
    $enrolment = finishedEnrolment();
    $this->put('/certificate-name', ['certificate_name' => 'Nur Aisyah binti Ahmed'])->assertSessionHasNoErrors();
    $this->put('/certificate-name', ['certificate_name' => 'Nur Aisyah binti Muhamad']);

    $request = NameRequest::sole();
    expect($request->new_name)->toBe('Nur Aisyah binti Muhamad')->and($this->student->fresh()->certificateName())->toBe('Nur Aisyah binti Ahmad');
    Notification::assertSentToTimes($this->admin, NameCorrectionRequested::class, 1);

    $this->post("/enrolments/{$enrolment->id}/certificate");
    expect(Certificate::count())->toBe(0);

    $this->actingAs($this->admin);
    Livewire::test(ListNameRequests::class)
        ->assertCanSeeTableRecords([$request])
        ->callAction(TestAction::make('approve')->table($request))
        ->assertNotified();

    expect(Certificate::sole()->student_name)->toBe('Nur Aisyah binti Muhamad')
        ->and($this->student->fresh()->certificateName())->toBe('Nur Aisyah binti Muhamad')
        ->and($request->fresh()->reviewed_by)->toBe($this->admin->id);
    Notification::assertSentTo($this->student, NameCorrectionReviewed::class, fn ($mail) => str_contains((string) $mail->toMail($this->student)->render(), 'Nur Aisyah binti Muhamad'));
    expect((string) (new NameCorrectionRequested($request))->toMail($this->admin)->render())->toContain('/admin/name-requests');
});

test('an approved name also changes a certificate that was already made, with the same number', function () {
    $enrolment = finishedEnrolment();
    $this->post("/enrolments/{$enrolment->id}/certificate");
    $serial = Certificate::sole()->serial_no;

    $this->put('/certificate-name', ['certificate_name' => 'Nur Aisyah']);
    $this->actingAs($this->admin);
    Livewire::test(ListNameRequests::class)->callAction(TestAction::make('approve')->table(NameRequest::sole()));

    expect(Certificate::sole()->only('student_name', 'serial_no'))->toBe(['student_name' => 'Nur Aisyah', 'serial_no' => $serial]);
});

test('after a rejected name the old name stays and the student can confirm it', function () {
    $enrolment = finishedEnrolment();
    $this->put('/certificate-name', ['certificate_name' => 'My Friend']);

    $this->actingAs($this->admin);
    Livewire::test(ListNameRequests::class)
        ->callAction(TestAction::make('reject')->table(NameRequest::sole()), ['reason' => 'This is another person'])
        ->assertHasNoFormErrors();
    expect(NameRequest::sole()->status)->toBe(NameRequestStatus::Rejected)->and(Certificate::count())->toBe(0);

    $this->actingAs($this->student->fresh())->get('/certificates')->assertInertia(fn ($page) => $page
        ->where('certificateName.rejectReason', 'This is another person')->where('certificateName.requested', null));
    $this->post("/enrolments/{$enrolment->id}/certificate");
    expect(Certificate::sole()->student_name)->toBe('Nur Aisyah binti Ahmad');
});

test('a student can cancel the request', function () {
    finishedEnrolment();
    $this->put('/certificate-name', ['certificate_name' => 'My Friend']);
    $this->delete('/certificate-name');

    expect(NameRequest::count())->toBe(0);
});

test('only an admin can open the name corrections', function (UserRole $role, int $status) {
    $user = User::factory()->create();
    $user->forceFill(['role' => $role])->save();

    $this->actingAs($user)->get('/admin/name-requests')->assertStatus($status);
})->with([[UserRole::Admin, 200], [UserRole::Finance, 403], [UserRole::Lecturer, 403], [UserRole::Student, 403]]);

test('before paying the name can still be changed, after the receipt it cannot', function () {
    config(['payment.bank' => ['name' => 'Bank', 'account_name' => 'UIS', 'account_number' => '1']]);
    $this->course->update(['fee' => 50]);
    $this->actingAs($this->student)->post('/courses/mc1/enrol', ['certificate_name' => 'Nur Aisyah', 'age_confirmed' => '1', 'no_refund_accepted' => '1']);

    $this->put('/certificate-name', ['certificate_name' => 'Nur Aisyah binti Ahmad']);
    expect($this->student->fresh()->certificateName())->toBe('Nur Aisyah binti Ahmad')->and(NameRequest::count())->toBe(0);
    $this->get('/courses/mc1/payment')->assertInertia(fn ($page) => $page->where('certificateName', 'Nur Aisyah binti Ahmad'));

    $enrolment = Enrolment::sole();
    $enrolment->forceFill(['status' => EnrolmentStatus::PaymentReview])->save();
    $payment = $enrolment->payments()->make(['amount' => 50]);
    $payment->forceFill(['receipt_path' => 'r.pdf', 'receipt_hash' => str_repeat('a', 64)])->save();

    $this->put('/certificate-name', ['certificate_name' => 'My Friend']);
    expect($this->student->fresh()->certificateName())->toBe('Nur Aisyah binti Ahmad');

    $finance = User::factory()->create();
    $finance->forceFill(['role' => UserRole::Finance])->save();
    $this->actingAs($finance);
    Livewire::test(ViewPayment::class, ['record' => $payment->id])->assertSee('Nur Aisyah binti Ahmad');
});

// One completion per student

test('a completed course cannot be joined again, also after the access ended', function (int $fee) {
    config(['payment.bank' => ['name' => 'Bank', 'account_name' => 'UIS', 'account_number' => '1']]);
    finishedEnrolment();
    $this->course->update(['fee' => $fee]);
    $this->travel(1)->years();

    $this->get('/courses/mc1/enrol')->assertRedirect('/certificates');
    $this->post('/courses/mc1/enrol', ['no_refund_accepted' => '1'])->assertRedirect('/certificates');
    expect(Enrolment::count())->toBe(1);
})->with([0, 50]);

test('a completed course blocks joining, also when a newer enrolment was closed', function () {
    finishedEnrolment();
    $newer = new Enrolment(['course_id' => $this->course->id, 'fee' => 0]);
    $newer->user()->associate($this->student);
    $newer->status = EnrolmentStatus::Cancelled;
    $newer->save();

    $this->post('/courses/mc1/enrol')->assertRedirect('/certificates');
    expect(fn () => app(EnrolStudent::class)($this->student, $this->course))->toThrow(LogicException::class)
        ->and(Enrolment::count())->toBe(2);
});

test('an unfinished course can be joined again', function () {
    enrolAs();
    $this->travel(9)->weeks();

    $this->post('/courses/mc1/enrol')->assertRedirect('/learn/mc1');
    expect(Enrolment::count())->toBe(2);
});

test('a student who passed in the last minutes does not enrol again', function () {
    $enrolment = enrolAs();
    $this->post("/learn/mc1/{$this->lesson->id}/complete");
    $this->travelTo($enrolment->access_until->subMinutes(5));
    $this->post("/learn/mc1/{$this->exam->activity_id}/attempts");
    $attempt = $this->exam->attempts()->sole();
    $this->put("/learn/mc1/{$this->exam->activity_id}/attempts/{$attempt->id}", ['answers' => [$this->right->question_id => $this->right->id]]);

    $this->travelTo($enrolment->access_until->addMinute());
    $this->post('/courses/mc1/enrol')->assertRedirect('/certificates');

    expect(Enrolment::sole()->status)->toBe(EnrolmentStatus::Completed);
});

// Students tab

test('an admin sees the students of a course and can find one by full name', function () {
    $enrolment = enrolAs();
    $enrolment->markLessonDone($this->lesson->id);

    $this->actingAs($this->admin);
    studentsTab()
        ->assertCanSeeTableRecords([$enrolment])
        ->assertTableColumnStateSet('progress', '50%', $enrolment)
        ->assertSee('Nur Aisyah binti Ahmad')
        ->searchTable('Aisyah')->assertCanSeeTableRecords([$enrolment])
        ->searchTable($this->student->email)->assertCanSeeTableRecords([$enrolment])
        ->searchTable('Nobody')->assertCanNotSeeTableRecords([$enrolment]);
});

test('a lecturer does not see the students tab', function () {
    $lecturer = User::factory()->create();
    $lecturer->forceFill(['role' => UserRole::Lecturer])->save();
    $this->actingAs($lecturer);

    expect(StudentsRelationManager::canViewForRecord($this->course, ViewCourse::class))->toBeFalse();
});

test('an admin gives more time, also after the access ended, and the progress stays', function () {
    $enrolment = enrolAs();
    $enrolment->markLessonDone($this->lesson->id);
    $this->travel(9)->weeks();
    $this->artisan('enrolments:expire');
    expect($enrolment->fresh()->status)->toBe(EnrolmentStatus::Expired);

    $until = now('Asia/Kuala_Lumpur')->addDays(10);
    $this->actingAs($this->admin);
    studentsTab()
        ->callAction(TestAction::make('extendAccess')->table($enrolment), ['until' => now()->subDay()->toDateString()])
        ->assertHasFormErrors(['until']);
    studentsTab()
        ->callAction(TestAction::make('extendAccess')->table($enrolment), ['until' => $until->toDateString()])
        ->assertHasNoFormErrors()
        ->assertNotified();

    $enrolment->refresh();
    expect($enrolment->status)->toBe(EnrolmentStatus::Active)
        ->and($enrolment->access_until->timezone('Asia/Kuala_Lumpur')->format('Y-m-d H:i'))->toBe($until->format('Y-m-d').' 23:59')
        ->and($enrolment->warned_days_left)->toBeNull()
        ->and($enrolment->completions()->count())->toBe(1);
    Notification::assertSentTo($this->student, AccessExtended::class, fn ($mail) => str_contains((string) $mail->toMail($this->student)->render(), '/learn/mc1'));

    $this->actingAs($this->student->fresh())->get("/learn/mc1/{$this->lesson->id}")->assertOk();
});

test('extending does not work for a completed course or an older enrolment', function () {
    $old = enrolAs();
    $this->travel(9)->weeks();
    $this->post('/courses/mc1/enrol');
    $new = Enrolment::query()->latest('id')->firstOrFail();

    $this->actingAs($this->admin);
    studentsTab()
        ->assertActionHidden(TestAction::make('extendAccess')->table($old))
        ->assertActionVisible(TestAction::make('extendAccess')->table($new));

    $new->complete();
    expect(app(ExtendAccess::class)($old, now()->addMonth()))->toBeFalse()
        ->and(app(ExtendAccess::class)($new, now()->addMonth()))->toBeFalse();
});

test('students who enrolled before this feature keep their account name', function () {
    $enrolment = new Enrolment(['course_id' => $this->course->id, 'fee' => 0]);
    $enrolment->user()->associate($this->student)->activate();
    $migration = require database_path('migrations/2026_12_18_100003_add_certificate_names.php');

    $migration->down();
    $migration->up();

    expect(DB::table('student_profiles')->pluck('certificate_name', 'user_id')->all())->toBe([$this->student->id => 'ninja99']);
});

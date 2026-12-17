<?php

use App\Actions\ApprovePayment;
use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Pages\ViewPayment;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\PaymentApproved;
use App\Notifications\PaymentRejected;
use App\Notifications\ReceiptSubmitted;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    $this->freezeSecond();
    Storage::fake('local');
    Notification::fake();
    Filament::setCurrentPanel('admin');
    config(['payment.bank' => ['name' => 'Bank Contoh', 'account_name' => 'UIS', 'account_number' => '1234567890']]);

    $this->course = paidCourse('MC1');
    $this->student = User::factory()->create();
    $this->finance = personWithRole(UserRole::Finance);
});

function paidCourse(string $code): Course
{
    $course = new Course(['code' => $code, 'title' => "Course {$code}", 'slug' => strtolower($code), 'fee' => 50, 'duration_weeks' => 8]);
    $course->status = 'published';
    $course->save();
    $course->sections()->create(['title' => 'Topic 1'])->activities()->create(['type' => 'reading', 'title' => 'Text', 'body' => 'Secret text']);

    return $course;
}

function personWithRole(UserRole $role): User
{
    return tap(User::factory()->create(), fn (User $user) => $user->forceFill(['role' => $role])->save());
}

function joinPaid(User $user, string $slug = 'mc1'): Enrolment
{
    test()->actingAs($user)
        ->post("/courses/{$slug}/enrol", ['certificate_name' => 'Nur Aisyah', 'age_confirmed' => '1', 'no_refund_accepted' => '1'])
        ->assertRedirect("/courses/{$slug}/payment");

    return Enrolment::query()->latest('id')->firstOrFail();
}

function receiptFile(string $content = 'receipt one'): UploadedFile
{
    return realFile('receipt.pdf', "%PDF-1.4\n{$content}");
}

/**
 * Laravel's fake files trust the file name. A real file is checked by its content.
 */
function realFile(string $name, string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'receipt');
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, test: true);
}

function sendReceipt(User $user, string $slug = 'mc1', ?UploadedFile $file = null): Payment
{
    test()->actingAs($user)
        ->post("/courses/{$slug}/payment", ['receipt' => $file ?? receiptFile()])
        ->assertSessionHasNoErrors()
        ->assertRedirect("/courses/{$slug}/payment");

    return Payment::query()->latest('id')->firstOrFail();
}

function reviewPage(User $reviewer, Payment $payment): Testable
{
    test()->actingAs($reviewer);

    return Livewire::test(ViewPayment::class, ['record' => $payment->id]);
}

// ---------------------------------------------------------------- the whole flow

test('pay, approve, learn', function () {
    $enrolment = joinPaid($this->student);
    expect($enrolment->status)->toBe(EnrolmentStatus::PendingPayment)
        ->and($enrolment->no_refund_accepted_at)->not->toBeNull()
        ->and($enrolment->access_until)->toBeNull();

    $payment = sendReceipt($this->student);
    expect($enrolment->fresh()->status)->toBe(EnrolmentStatus::PaymentReview)
        ->and($payment->status)->toBe(PaymentStatus::Submitted)
        ->and($payment->amount)->toBe('50.00');
    Storage::disk('local')->assertExists($payment->receipt_path);
    Notification::assertSentTo($this->finance, ReceiptSubmitted::class);

    $this->travel(3)->days();
    reviewPage($this->finance, $payment)->callAction('approve')->assertNotified('Payment approved. The student gets an email.');

    $enrolment->refresh();
    expect($enrolment->status)->toBe(EnrolmentStatus::Active)
        ->and($enrolment->access_until->equalTo(now()->addWeeks(8)))->toBeTrue() // counted from the approval
        ->and($payment->fresh()->reviewed_by)->toBe($this->finance->id);
    Notification::assertSentTo($this->student, PaymentApproved::class);

    $this->actingAs($this->student)->get('/learn/mc1')->assertRedirect();
    $this->get('/courses/mc1/payment')->assertRedirect('/learn/mc1');
});

test('a rejected receipt shows the reason, and the student can send a new one', function () {
    joinPaid($this->student);
    $payment = sendReceipt($this->student);

    reviewPage($this->finance, $payment)->callAction('reject', ['reason' => 'The receipt is not clear.'])->assertHasNoActionErrors();

    Notification::assertSentTo($this->student, PaymentRejected::class);
    $this->actingAs($this->student)->get('/courses/mc1/payment')->assertInertia(fn (Assert $page) => $page
        ->where('isInReview', false)->where('lastPayment.rejectReason', 'The receipt is not clear.'));

    $second = sendReceipt($this->student, file: receiptFile('receipt two'));
    reviewPage($this->finance, $second)->callAction('approve');
    expect($this->student->enrolmentIn($this->course)->hasAccess())->toBeTrue()
        ->and($payment->fresh()->status)->toBe(PaymentStatus::Rejected); // the old one stays as a record
});

test('a reason is needed to reject', function () {
    joinPaid($this->student);

    reviewPage($this->finance, sendReceipt($this->student))->callAction('reject', ['reason' => ''])->assertHasActionErrors(['reason']);
});

test('after the access ends the student pays the full fee again', function () {
    $enrolment = joinPaid($this->student);
    reviewPage($this->finance, sendReceipt($this->student))->callAction('approve');
    $this->travel(9)->weeks();

    $second = joinPaid($this->student);

    expect($second->is($enrolment))->toBeFalse()
        ->and($second->status)->toBe(EnrolmentStatus::PendingPayment)
        ->and($enrolment->fresh()->status)->toBe(EnrolmentStatus::Expired);
    $this->get('/learn/mc1')->assertRedirect('/courses/mc1/payment');
});

// ---------------------------------------------------------------- before paying

test('the student must accept that there is no refund', function () {
    $this->actingAs($this->student)->post('/courses/mc1/enrol', ['certificate_name' => 'Nur Aisyah', 'age_confirmed' => '1'])->assertSessionHasErrors('no_refund_accepted');

    expect(Enrolment::count())->toBe(0);
});

test('paid courses stay closed until the bank account is filled in', function () {
    config(['payment.bank.account_number' => '']);

    $this->actingAs($this->student)->get('/courses/mc1')->assertInertia(fn (Assert $page) => $page->where('course.canBeJoined', false));
    $this->post('/courses/mc1/enrol', ['certificate_name' => 'Nur Aisyah', 'age_confirmed' => '1', 'no_refund_accepted' => '1'])->assertRedirect('/courses/mc1');
    expect(Enrolment::count())->toBe(0);
});

test('a later price change does not affect a student who already joined', function () {
    joinPaid($this->student);
    $this->course->update(['fee' => 80]);

    $this->get('/courses/mc1/payment')->assertInertia(fn (Assert $page) => $page->where('amount', 50));
    expect(sendReceipt($this->student)->amount)->toBe('50.00');
});

test('the lessons stay closed until the payment is approved', function () {
    joinPaid($this->student);
    $this->get('/learn/mc1')->assertRedirect('/courses/mc1/payment');

    sendReceipt($this->student);
    $lesson = $this->course->activities()->first();
    $this->get("/learn/mc1/{$lesson->id}")->assertRedirect('/courses/mc1/payment');
    $this->post("/learn/mc1/{$lesson->id}/complete")->assertRedirect('/courses/mc1/payment');
});

test('a student can cancel before paying, but not while the receipt is being checked', function () {
    $enrolment = joinPaid($this->student);
    $this->delete('/courses/mc1/payment')->assertRedirect(route('dashboard'));
    expect($enrolment->fresh()->status)->toBe(EnrolmentStatus::Cancelled);

    $second = joinPaid($this->student);
    sendReceipt($this->student);
    $this->delete('/courses/mc1/payment');
    expect($second->fresh()->status)->toBe(EnrolmentStatus::PaymentReview);
});

test('a student who already paid can finish after the course is archived', function () {
    joinPaid($this->student);
    $this->course->forceFill(['status' => 'archived'])->save();

    $this->get('/courses/mc1/payment')->assertOk();
    sendReceipt($this->student);
});

// ---------------------------------------------------------------- receipts

test('only small pdf and image files are accepted', function (UploadedFile $file) {
    joinPaid($this->student);

    $this->post('/courses/mc1/payment', ['receipt' => $file])->assertSessionHasErrors('receipt');
    expect(Payment::count())->toBe(0);
})->with([
    'too big' => fn () => UploadedFile::fake()->create('a.pdf', 5121, 'application/pdf'),
    'php file named pdf' => fn () => realFile('a.pdf', '<?php echo 1;'),
    'html' => fn () => realFile('a.html', '<script>alert(1)</script>'),
    'svg' => fn () => realFile('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
]);

test('the student is only told that the file is too big when that is the reason', function (int $error, string $message) {
    joinPaid($this->student);

    $this->post('/courses/mc1/payment', ['receipt' => new UploadedFile(__FILE__, 'receipt.pdf', 'application/pdf', $error, true)])
        ->assertSessionHasErrors(['receipt' => $message]);
})->with([
    'too big for the server' => [UPLOAD_ERR_INI_SIZE, 'The file could not be uploaded. It may be too big.'],
    'no temp folder' => [UPLOAD_ERR_NO_TMP_DIR, 'Something went wrong on our side, not with your file. Please try again later or contact us.'],
    'disk full' => [UPLOAD_ERR_CANT_WRITE, 'Something went wrong on our side, not with your file. Please try again later or contact us.'],
]);

test('sending twice creates one payment', function () {
    joinPaid($this->student);
    sendReceipt($this->student);
    sendReceipt($this->student);

    expect(Payment::count())->toBe(1);
});

test('a receipt is private', function () {
    joinPaid($this->student);
    $payment = sendReceipt($this->student);
    $url = "/payments/{$payment->id}/receipt";

    $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
    $this->actingAs($this->finance)->get($url)->assertOk();
    $this->actingAs(personWithRole(UserRole::Admin))->get($url)->assertOk();
    $this->actingAs(personWithRole(UserRole::Lecturer))->get($url)->assertForbidden();
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));
});

test('bendahari is warned when the same receipt is used again', function () {
    joinPaid($this->student);
    $first = sendReceipt($this->student);
    reviewPage($this->finance, $first)->assertDontSee('used before');

    $other = User::factory()->create();
    joinPaid($other);
    $copy = sendReceipt($other);

    reviewPage($this->finance, $copy)->assertSee('This receipt was used before');
});

// ---------------------------------------------------------------- who may decide

test('only bendahari can approve or reject', function (UserRole $role) {
    joinPaid($this->student);
    $payment = sendReceipt($this->student);

    reviewPage(personWithRole($role), $payment)->assertActionHidden('approve')->assertActionHidden('reject')->assertSee('Only Bendahari can approve');

    reviewPage($this->finance, $payment)->assertDontSee('Waiting for Bendahari')->callAction('approve');
    reviewPage(personWithRole($role), $payment)->assertDontSee('Waiting for Bendahari');
})->with([[UserRole::Admin]]);

test('lecturers and students cannot see payments', function () {
    joinPaid($this->student);
    $payment = sendReceipt($this->student);

    foreach ([personWithRole(UserRole::Lecturer), $this->student] as $user) {
        $this->actingAs($user)->get('/admin/payments')->assertForbidden();
        $this->get("/admin/payments/{$payment->id}")->assertForbidden();
    }
});

test('bendahari sees payments only', function () {
    $this->actingAs($this->finance);

    $this->get('/admin/payments')->assertOk();
    $this->get('/admin/courses')->assertForbidden();
    $this->get('/admin/users')->assertForbidden();
});

test('bendahari cannot approve their own payment', function () {
    joinPaid($this->finance);
    $payment = sendReceipt($this->finance);

    reviewPage($this->finance, $payment)->assertActionHidden('approve')->assertSee('another Bendahari must approve');
});

test('a payment is decided once, even from two open pages', function () {
    joinPaid($this->student);
    $payment = sendReceipt($this->student);
    $enrolment = $this->student->enrolmentIn($this->course);

    reviewPage($this->finance, $payment)->callAction('reject', ['reason' => 'Wrong amount']);

    expect(app(ApprovePayment::class)($payment, $this->finance))->toBeFalse()
        ->and($enrolment->fresh()->status)->toBe(EnrolmentStatus::PendingPayment);
    reviewPage($this->finance, $payment)->assertActionHidden('approve')->assertActionHidden('reject');
});

test('the list opens with the waiting payments', function () {
    joinPaid($this->student);
    $waiting = sendReceipt($this->student);
    $other = User::factory()->create();
    joinPaid($other);
    $done = sendReceipt($other, file: receiptFile('other'));
    reviewPage($this->finance, $done)->callAction('approve');

    Livewire::test(ListPayments::class)
        ->assertCanSeeTableRecords([$waiting])->assertCanNotSeeTableRecords([$done])
        ->set('activeTab', 'approved')
        ->assertCanSeeTableRecords([$done])->assertCanNotSeeTableRecords([$waiting]);
});

test('the emails can be written', function () {
    joinPaid($this->student);
    $payment = sendReceipt($this->student);
    reviewPage($this->finance, $payment)->callAction('reject', ['reason' => 'Not clear']);
    $payment->refresh();

    expect((string) (new ReceiptSubmitted($payment))->toMail($this->finance)->render())
        ->toContain('Nur Aisyah')->toContain($payment->enrolment->paymentReference())->toContain("/admin/payments/{$payment->id}")
        ->and((string) (new PaymentRejected($payment))->toMail($this->student)->render())->toContain('Not clear')->toContain('/courses/mc1/payment');

    $payment->enrolment->activate();
    expect((string) (new PaymentApproved($payment->enrolment))->toMail($this->student)->render())->toContain('/learn/mc1');
});

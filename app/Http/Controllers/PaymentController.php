<?php

namespace App\Http\Controllers;

use App\Actions\SubmitReceipt;
use App\Enums\EnrolmentStatus;
use App\Http\Requests\ReceiptRequest;
use App\Models\Course;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Support\BankAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Paying for a course by bank transfer. This also works after the course is
 * archived, because the student may already have paid.
 */
class PaymentController extends Controller
{
    /**
     * Show where to pay, and what happened to the last receipt.
     */
    public function show(Request $request, Course $course): Response|RedirectResponse
    {
        $enrolment = $this->waitingEnrolment($request, $course);

        if ($enrolment === null) {
            return $this->leave($request, $course);
        }

        $payment = $enrolment->payments()->latest('id')->first();

        return Inertia::render('courses/payment', [
            'course' => $course->only('title', 'slug', 'code'),
            'amount' => (float) $enrolment->fee,
            'durationWeeks' => $course->duration_weeks,
            'reference' => $enrolment->paymentReference(),
            'bank' => BankAccount::current(),
            'certificateName' => $request->user()->certificateName(),
            'isInReview' => $enrolment->status === EnrolmentStatus::PaymentReview,
            'lastPayment' => $payment === null ? null : [
                'id' => $payment->id,
                'sentAt' => $payment->created_at,
                'rejectReason' => $payment->reject_reason,
            ],
        ]);
    }

    /**
     * Receive the receipt.
     */
    public function store(ReceiptRequest $request, Course $course, SubmitReceipt $submitReceipt): RedirectResponse
    {
        $enrolment = $this->waitingEnrolment($request, $course);

        if ($enrolment === null) {
            return $this->leave($request, $course);
        }

        $submitReceipt($enrolment, $request->file('receipt'));

        return to_route('courses.payment', $course);
    }

    /**
     * The student changed their mind before paying.
     */
    public function destroy(Request $request, Course $course): RedirectResponse
    {
        $cancelled = $request->user()->enrolments()
            ->whereBelongsTo($course)
            ->where('status', EnrolmentStatus::PendingPayment)
            ->update(['status' => EnrolmentStatus::Cancelled]);

        if ($cancelled > 0) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Your enrolment is cancelled.')]);
        }

        return to_route('dashboard');
    }

    /**
     * Show a receipt to its owner, Bendahari or PP. There is no public link.
     */
    public function receipt(Payment $payment): StreamedResponse
    {
        Gate::authorize('viewReceipt', $payment);

        $path = (string) $payment->receipt_path;
        $type = ['pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'][pathinfo($path, PATHINFO_EXTENSION)] ?? null;

        abort_if($type === null || Storage::disk('local')->missing($path), 404);

        return Storage::disk('local')->response($path, "receipt-{$payment->id}.".pathinfo($path, PATHINFO_EXTENSION), [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function waitingEnrolment(Request $request, Course $course): ?Enrolment
    {
        $enrolment = $request->user()->enrolmentIn($course);

        return $enrolment?->isAwaitingPayment() ? $enrolment : null;
    }

    /**
     * There is nothing to pay: the course is open already, or was never joined.
     */
    private function leave(Request $request, Course $course): RedirectResponse
    {
        return $request->user()->enrolmentIn($course)?->hasAccess()
            ? to_route('learn.index', $course)
            : to_route($course->isPublished() ? 'courses.show' : 'dashboard', $course->isPublished() ? $course : []);
    }
}

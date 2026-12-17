<?php

namespace App\Http\Controllers;

use App\Actions\EnrolStudent;
use App\Actions\SetCertificateName;
use App\Http\Requests\EnrolRequest;
use App\Models\Course;
use App\Models\User;
use App\Support\CertificateName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EnrolmentController extends Controller
{
    /**
     * Show the enrolment page. A visitor logs in first and then lands here.
     */
    public function create(Request $request, Course $course): Response|RedirectResponse
    {
        if ($redirect = $this->cannotEnrol($request->user(), $course)) {
            return $redirect;
        }

        return Inertia::render('courses/enrol', [
            'course' => $course->toCard(),
            'certificateName' => CertificateName::summary($request->user()),
            'needsAgeConfirmation' => ! $request->user()->hasConfirmedAge(),
        ]);
    }

    /**
     * Enrol the student. A free course opens, a paid course goes to the payment page.
     */
    public function store(EnrolRequest $request, Course $course, EnrolStudent $enrolStudent, SetCertificateName $setName): RedirectResponse
    {
        $user = $request->user();

        if ($redirect = $this->cannotEnrol($user, $course)) {
            return $redirect;
        }

        if (! $user->hasConfirmedAge()) {
            $user->studentProfile()->updateOrCreate([], ['age_confirmed_at' => now()]);
        }

        if ($user->canEditCertificateName()) {
            $setName($user, $request->validated('certificate_name'));
        }

        $enrolment = $enrolStudent($user, $course);

        if ($enrolment->isAwaitingPayment()) {
            return to_route('courses.payment', $course);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You are enrolled. Enjoy the course!')]);

        return to_route('learn.index', $course);
    }

    private function cannotEnrol(User $user, Course $course): ?RedirectResponse
    {
        $current = $user->enrolmentIn($course);

        if ($current?->hasAccess()) {
            return to_route('learn.index', $course);
        }

        if ($current?->isAwaitingPayment()) {
            return to_route('courses.payment', $course);
        }

        // Nobody pays again for a course they passed in the last minutes.
        $current?->scoreOpenAttempts();

        if ($user->hasCompleted($course)) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('You already completed this course.')]);

            return to_route('certificates.index');
        }

        return $course->canBeJoined() ? null : to_route('courses.show', $course);
    }
}

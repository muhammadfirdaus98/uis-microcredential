<?php

namespace App\Http\Middleware;

use App\Models\Course;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only students with running access may open the lessons and files of a course.
 */
class EnsureCourseAccess
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $course = $request->route('course');
        abort_unless($course instanceof Course, 404);

        $enrolment = $request->user()->enrolmentIn($course);

        if ($enrolment === null) {
            return to_route('courses.show', $course);
        }

        if ($enrolment->isAwaitingPayment()) {
            return to_route('courses.payment', $course);
        }

        if (! $enrolment->hasAccess()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Your access to this course has ended.')]);

            return to_route('dashboard');
        }

        $request->attributes->set('enrolment', $enrolment);

        return $next($request);
    }
}

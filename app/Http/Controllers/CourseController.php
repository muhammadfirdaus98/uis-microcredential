<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\CourseOutcome;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public pages. Send only what visitors may see: never the lesson content
 * or video links.
 */
class CourseController extends Controller
{
    /**
     * Show all published courses.
     */
    public function index(Request $request): Response
    {
        $search = $request->query('search');
        $search = is_string($search) ? Str::limit(trim($search), 100, '') : '';

        $courses = Course::query()
            ->published()
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->whereLike('title', "%{$search}%")
                    ->orWhereLike('code', "%{$search}%"),
            ))
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Course $course): array => $course->toCard());

        return Inertia::render('courses/index', [
            'courses' => $courses,
            'search' => $search,
        ]);
    }

    /**
     * Show one course, before the student enrols.
     */
    public function show(Request $request, Course $course): Response
    {
        abort_unless($course->status === CourseStatus::Published, 404);

        $course->load(['outcomes', 'sections.activities']);
        $enrolment = $request->user()?->enrolmentIn($course);

        return Inertia::render('courses/show', [
            'course' => [
                ...$course->toCard(),
                'description' => $course->description,
                'isFree' => $course->isFree(),
                'acceptsEnrolments' => $course->acceptsEnrolments(),
                'canBeJoined' => $course->canBeJoined(),
                'outcomes' => $course->outcomes->map(fn (CourseOutcome $outcome): array => $outcome->only('id', 'description')),
                'lecturers' => $course->lecturers(),
                'topics' => $course->outline(),
            ],
            'enrolment' => $enrolment?->toSummary(),
        ]);
    }
}

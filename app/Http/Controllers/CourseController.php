<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\CourseOutcome;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The course list and the course page. Send only what visitors may see: never
 * the lesson content or video links.
 */
class CourseController extends Controller
{
    private const int OUTCOMES_ON_CARD = 3;

    /**
     * The public home page. The course that the admin chose is shown
     * large, or the newest one. The three newest others are small.
     */
    public function home(Request $request): Response
    {
        $courses = Course::query()
            ->published()
            ->orderByRaw('featured_at is null')
            ->latest('published_at')
            ->latest('id')
            ->limit(4)
            ->get();
        $descriptions = $courses->pluck('description', 'slug');

        return Inertia::render('courses/index', [
            'courses' => $this->toListItems($courses, $request->user())->map(fn (array $item): array => [
                ...$item,
                'summary' => Str::limit(Str::squish((string) $descriptions->get($item['slug'])), 160, '…', preserveWords: true),
            ]),
            'featuredLecturers' => $courses->first()?->lecturers()->pluck('name') ?? [],
            'featuredOutcomes' => $courses->first()?->outcomes->take(self::OUTCOMES_ON_CARD)->map(fn (CourseOutcome $outcome): array => [
                'id' => $outcome->id,
                'description' => Str::limit($outcome->description, 200, '…'),
            ])->values() ?? [],
            'courseCount' => Course::query()->published()->count(),
        ]);
    }

    /**
     * "Browse courses", for visitors and for students in the student area.
     */
    public function index(Request $request): Response
    {
        $search = $request->query('search');
        $search = is_string($search) ? Str::limit(trim($search), 100, '') : '';
        $price = in_array($request->query('price'), ['free', 'paid'], true) ? $request->query('price') : 'all';
        $sort = in_array($request->query('sort'), ['newest', 'fee'], true) ? $request->query('sort') : 'title';

        $courses = Course::query()
            ->published()
            ->when($search !== '', fn (Builder $query) => $query->where(
                fn (Builder $query) => $query
                    ->whereLike('title', "%{$search}%")
                    ->orWhereLike('code', "%{$search}%"),
            ))
            ->when($price === 'free', fn (Builder $query) => $query->where('fee', 0))
            ->when($price === 'paid', fn (Builder $query) => $query->where('fee', '>', 0))
            ->when($sort === 'newest', fn (Builder $query) => $query->latest('published_at'))
            ->when($sort === 'fee', fn (Builder $query) => $query->orderBy('fee'))
            ->orderBy('title')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        $outcomes = $courses->getCollection()->load('outcomes')->pluck('outcomes', 'slug');
        $items = $this->toListItems($courses->getCollection(), $request->user())->map(fn (array $item): array => [
            ...$item,
            // The card shows the first few. The course page has them all.
            'outcomes' => $outcomes[$item['slug']]->take(self::OUTCOMES_ON_CARD)->map(fn (CourseOutcome $outcome): array => [
                'id' => $outcome->id,
                'code' => $outcome->code,
                'description' => Str::limit($outcome->description, 200, '…'),
            ])->values(),
            'outcomeCount' => $outcomes[$item['slug']]->count(),
        ]);

        return Inertia::render('courses/browse', [
            'courses' => $courses->setCollection($items),
            'search' => $search,
            'price' => $price,
            'sort' => $sort,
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
                'topics' => $this->topics($course),
            ],
            'enrolment' => $enrolment?->toSummary(),
        ]);
    }

    /**
     * The topics with their introduction and picture, for the course page.
     *
     * @return Collection<int, non-empty-array<string, mixed>>
     */
    private function topics(Course $course): Collection
    {
        $outline = $course->outline();
        $sections = $course->sections->whereIn('id', $outline->pluck('id'))->keyBy('id');

        // Pictures on only some of the topics look unfinished, so it is all or none.
        $showImages = $sections->every(fn (Section $section): bool => $section->image_path !== null);

        return $outline->map(fn (array $topic): array => [
            ...$topic,
            'intro' => $sections[$topic['id']]->introHtml(),
            'imageUrl' => $showImages ? $sections[$topic['id']]->imageUrl() : null,
        ]);
    }

    /**
     * The course cards, with where this student is now in each course.
     *
     * @param  Collection<int, Course>  $courses
     * @return Collection<int, non-empty-array<string, mixed>>
     */
    private function toListItems(Collection $courses, ?User $user): Collection
    {
        $statuses = $user?->currentStatuses($courses->pluck('id'));

        return $courses->toBase()->map(fn (Course $course): array => [
            ...$course->toCard(),
            'myStatus' => $statuses?->get($course->id),
        ]);
    }
}

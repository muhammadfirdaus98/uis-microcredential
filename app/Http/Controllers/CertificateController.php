<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\CertificateTemplate;
use App\Models\Course;
use App\Models\TopicBadge;
use App\Support\CertificatePdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response;

class CertificateController extends Controller
{
    /**
     * "My certificates": also works after the course access ended.
     */
    public function index(Request $request): InertiaResponse
    {
        $mine = fn (Builder $query): Builder => $query->where('user_id', $request->user()->id);

        return Inertia::render('certificates/index', [
            'certificates' => Certificate::query()
                ->whereHas('enrolment', $mine)
                ->latest('issued_at')
                ->get()
                ->map(fn (Certificate $certificate): array => [
                    'id' => $certificate->id,
                    'courseTitle' => $certificate->course_title,
                    'studentName' => $certificate->student_name,
                    'serialNo' => $certificate->serial_no,
                    'issuedAt' => $certificate->issued_at,
                    'isValid' => $certificate->isValid(),
                    'verifyUrl' => $certificate->verifyUrl(),
                ]),
            'badges' => TopicBadge::query()
                ->whereHas('enrolment', $mine)
                ->whereHas('section', fn (Builder $query): Builder => $query->whereNotNull('badge_path'))
                ->with('section.course')
                ->latest('earned_at')
                ->get()
                // A student who took the course twice earned it twice.
                ->unique('section_id')
                ->values()
                ->map(fn (TopicBadge $badge): array => [
                    'id' => $badge->id,
                    'title' => $badge->section->title,
                    'courseTitle' => $badge->section->course->title,
                    'imageUrl' => $badge->section->badgeUrl(),
                    'earnedAt' => $badge->earned_at,
                ]),
        ]);
    }

    /**
     * Open the PDF.
     */
    public function show(Certificate $certificate): Response|RedirectResponse
    {
        Gate::authorize('view', $certificate);

        $template = $certificate->template ?? CertificateTemplate::current();

        if ($template === null) {
            Inertia::flash('toast', ['type' => 'info', 'message' => __('Your certificate is being prepared. Please try again later.')]);

            return to_route('certificates.index');
        }

        // Issued before there was a template. From now on it keeps this one.
        if ($certificate->certificate_template_id === null) {
            $certificate->template()->associate($template)->save();
        }

        return CertificatePdf::response(CertificatePdf::forCertificate($certificate, $template), "{$certificate->serial_no}.pdf");
    }

    /**
     * For staff: how the certificate of this course will look.
     */
    public function previewCourse(Course $course): Response
    {
        Gate::authorize('view', $course);

        $template = CertificateTemplate::current() ?? abort(404);

        return CertificatePdf::response(CertificatePdf::sample($template, $course->title), 'sample.pdf');
    }

    /**
     * For an admin: a new design before it is used, with the longest kind of title.
     */
    public function previewTemplate(CertificateTemplate $template): Response
    {
        Gate::authorize('view', $template);

        return CertificatePdf::response(CertificatePdf::sample($template, 'Fundamental and Principle in Graphic Design'), 'sample.pdf');
    }
}

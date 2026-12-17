<?php

namespace App\Http\Controllers;

use App\Enums\EnrolmentStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Enrolment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "My courses": the first page after login.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        // Staff come here after login too, but they work in the admin panel.
        if ($user->isStaff() && $user->enrolments()->doesntExist()) {
            return redirect(match ($user->role) {
                UserRole::Finance => PaymentResource::getUrl(panel: 'admin'),
                default => CourseResource::getUrl(panel: 'admin'),
            });
        }

        $enrolments = $user->enrolments()
            ->where('status', '!=', EnrolmentStatus::Cancelled)
            ->withProgress()
            ->latest('id')
            ->get()
            // After enrolling again, show only the newest one.
            ->unique('course_id')
            ->values();

        return Inertia::render('dashboard', [
            'enrolments' => $enrolments->map(fn (Enrolment $enrolment): array => [
                ...$enrolment->toSummary(),
                'progress' => $enrolment->progressPercent(),
                'course' => $enrolment->course->toCard(),
                'courseIsPublic' => $enrolment->course->isPublished(),
            ]),
        ]);
    }
}

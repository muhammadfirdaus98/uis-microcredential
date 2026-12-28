<?php

namespace App\Models;

use App\Enums\EnrolmentStatus;
use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property CarbonImmutable|null $email_verified_at
 * @property string|null $password
 * @property UserRole $role
 * @property string|null $google_id
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * role and google_id are not fillable on purpose, so nobody can give
 * themselves a role by adding it to a form. Set them explicitly.
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'google_id', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'student',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'role' => UserRole::class,
        ];
    }

    /**
     * Students never enter the admin panel. Staff must verify their email
     * first, so nobody can register with a lecturer's address and wait.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasVerifiedEmail() && $this->isStaff();
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isStaff(): bool
    {
        return $this->hasRole(UserRole::Admin, UserRole::Lecturer, UserRole::Finance);
    }

    /**
     * Staff who were invited, or who used Google as a student before. They
     * cannot log in until they choose a password.
     */
    public function needsPassword(): bool
    {
        return $this->isStaff() && $this->password === null;
    }

    /**
     * @return HasOne<StudentProfile, $this>
     */
    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    /**
     * Courses this user studies. Any user can be a student, staff included.
     *
     * @return HasMany<Enrolment, $this>
     */
    public function enrolments(): HasMany
    {
        return $this->hasMany(Enrolment::class);
    }

    /**
     * The newest enrolment in a course. Older ones are expired or cancelled.
     */
    public function enrolmentIn(Course $course): ?Enrolment
    {
        return $this->enrolments()->whereBelongsTo($course)->latest('id')->first();
    }

    public function hasConfirmedAge(): bool
    {
        return $this->studentProfile?->age_confirmed_at !== null;
    }

    /**
     * A course can be completed only once. This looks at every enrolment,
     * because the completed one is not always the newest.
     */
    public function hasCompleted(Course $course): bool
    {
        return $this->enrolments()->whereBelongsTo($course)->where('status', EnrolmentStatus::Completed)->exists();
    }

    /**
     * What the course cards show instead of the fee, by course id. Courses the
     * student can enrol in (again) are left out.
     *
     * @param  Collection<int, int>  $courseIds
     * @return Collection<int, EnrolmentStatus>
     */
    public function currentStatuses(Collection $courseIds): Collection
    {
        return $this->enrolments()
            ->whereIn('course_id', $courseIds)
            ->oldest('id')
            ->get()
            ->groupBy('course_id')
            ->map(function (Collection $enrolments): ?EnrolmentStatus {
                // The completed one is not always the newest.
                $enrolment = $enrolments->firstWhere('status', EnrolmentStatus::Completed) ?? $enrolments->last();

                return $enrolment->status === EnrolmentStatus::Completed || $enrolment->hasAccess() || $enrolment->isAwaitingPayment()
                    ? $enrolment->status
                    : null;
            })
            ->filter();
    }

    /**
     * The full name for certificates. The account name can be a nickname.
     */
    public function certificateName(): string
    {
        return $this->studentProfile->certificate_name ?? $this->name;
    }

    /**
     * Locked once a receipt was sent or a course opened. Otherwise a student
     * could pass the exam and then type the name of a friend.
     */
    public function canEditCertificateName(): bool
    {
        return $this->enrolments()
            ->whereNotIn('status', [EnrolmentStatus::PendingPayment, EnrolmentStatus::Cancelled])
            ->doesntExist();
    }

    /**
     * @return HasMany<NameRequest, $this>
     */
    public function nameRequests(): HasMany
    {
        return $this->hasMany(NameRequest::class);
    }

    /**
     * Courses this user teaches or coordinates.
     *
     * @return BelongsToMany<Course, $this, CourseStaff>
     */
    public function taughtCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_staff')
            ->using(CourseStaff::class)
            ->withPivot('role')
            ->withTimestamps();
    }
}

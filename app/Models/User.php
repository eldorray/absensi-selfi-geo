<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use NotificationChannels\WebPush\HasPushSubscriptions;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property ?string $phone
 * @property ?int $office_id
 * @property ?int $role_id
 * @property bool $is_bk_counselor
 * @property bool $is_student_affairs_officer
 * @property-read ?string $nip
 * @property-read ?string $nik
 * @property-read ?string $avatar_url
 * @property-read ?Role $role
 * @property-read ?Office $office
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, HasPushSubscriptions, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'visible_password',
        'office_id',
        'role_id',
        'is_bk_counselor',
        'is_student_affairs_officer',
        'avatar_path',
        'nip',
        'nik',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'visible_password',
        'remember_token',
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
            'visible_password' => 'encrypted',
            'is_bk_counselor' => 'boolean',
            'is_student_affairs_officer' => 'boolean',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn (string $name) => Str::of($name)->substr(0, 1))
            ->implode('');
    }

    /**
     * URL for the uploaded avatar, or null when none set.
     *
     * Served through a route (avatar.show) rather than the public/storage
     * symlink, which some hosts (e.g. Hostinger LiteSpeed) do not serve.
     */
    public function getAvatarUrlAttribute(): ?string
    {
        if (! $this->avatar_path) {
            return null;
        }

        // Version by the stored path so a new upload busts the browser cache
        // (the route URL is otherwise identical across uploads).
        return route('avatar.show', ['user' => $this, 'v' => substr(md5($this->avatar_path), 0, 8)]);
    }

    /**
     * Get the role that the user belongs to.
     *
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Check if the user is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role?->is_admin ?? false;
    }

    /**
     * Check if the user is an employee (non-admin).
     */
    public function isEmployee(): bool
    {
        return ! $this->isAdmin();
    }

    public function isHeadmaster(): bool
    {
        return $this->role?->slug === 'kepala-sekolah';
    }

    /**
     * Admin or headmaster: the people who are told about late check-ins and
     * may reprimand staff.
     */
    public function canSupervise(): bool
    {
        return $this->isAdmin() || $this->isHeadmaster();
    }

    public function canAccessBk(): bool
    {
        return $this->isAdmin()
            || ($this->is_bk_counselor && in_array($this->office?->school_level, ['mi', 'smp'], true));
    }

    /**
     * @return HasMany<BkRecord, $this>
     */
    public function bkRecords(): HasMany
    {
        return $this->hasMany(BkRecord::class, 'counselor_id');
    }

    /**
     * @return HasMany<HomeroomAssignment, $this>
     */
    public function homeroomAssignments(): HasMany
    {
        return $this->hasMany(HomeroomAssignment::class, 'teacher_id');
    }

    /**
     * @return HasMany<StudentReferral, $this>
     */
    public function createdReferrals(): HasMany
    {
        return $this->hasMany(StudentReferral::class, 'created_by');
    }

    /**
     * @return HasMany<StudentReferral, $this>
     */
    public function assignedReferrals(): HasMany
    {
        return $this->hasMany(StudentReferral::class, 'assigned_counselor_id');
    }

    /**
     * Memoised per user instance for the request: the teacher layout (Kelas tab)
     * and the beranda controller both ask on the same page.
     */
    public function activeHomeroomAssignment(): ?HomeroomAssignment
    {
        return once(function (): ?HomeroomAssignment {
            $activeYear = AcademicYear::getActive();

            return $activeYear
                ? $this->homeroomAssignments()->with(['schoolClass', 'academicYear'])->where('academic_year_id', $activeYear->id)->first()
                : null;
        });
    }

    /**
     * Get the office that the user belongs to.
     *
     * @return BelongsTo<Office, $this>
     */
    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    /**
     * Get all attendance records for this user.
     *
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Get all work schedules for this user.
     *
     * @return HasMany<WorkSchedule, $this>
     */
    public function workSchedules(): HasMany
    {
        return $this->hasMany(WorkSchedule::class);
    }

    /**
     * Teguran yang ditujukan ke user ini.
     *
     * @return HasMany<Reprimand, $this>
     */
    public function reprimands(): HasMany
    {
        return $this->hasMany(Reprimand::class);
    }

    /**
     * People the given sender may reprimand: admins reach every non-admin,
     * a kepala sekolah only non-admins of their own office (never themself),
     * anyone else nobody.
     *
     * @param  Builder<User>  $query
     */
    public function scopeReprimandableBy(Builder $query, User $sender): void
    {
        $query->whereDoesntHave('role', fn (Builder $role) => $role->where('is_admin', true));

        if ($sender->isAdmin()) {
            return;
        }

        if ($sender->isHeadmaster() && $sender->office_id !== null) {
            $query->where('office_id', $sender->office_id)->whereKeyNot($sender->id);

            return;
        }

        $query->whereRaw('1 = 0');
    }

    /**
     * Accounts this user may switch to (admin-linked, symmetric).
     *
     * @return BelongsToMany<User, $this>
     */
    public function linkedAccounts(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'account_links', 'user_id', 'linked_user_id');
    }
}

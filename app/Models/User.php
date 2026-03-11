<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Relations\HasMany;

use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Enums\ClientStatus;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'job_title',
        'hourly_rate',
        'is_active',
        'force_password_change',
        'company_name',
        'tax_id',
        'client_status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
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
            'role' => UserRole::class,
            'hourly_rate' => 'decimal:2',
            'is_active' => 'boolean',
            'force_password_change' => 'boolean',
            'client_status' => ClientStatus::class,
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    public function isClient(): bool
    {
        return $this->role === UserRole::CLIENT;
    }

    public function isTeamMember(): bool
    {
        return $this->role === UserRole::TEAM_MEMBER;
    }

    public function scopeTeam(Builder $query): void
    {
        $query->whereIn('role', [UserRole::ADMIN, UserRole::TEAM_MEMBER]);
    }

    public function scopeClients(Builder $query): void
    {
        $query->where('role', UserRole::CLIENT);
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projectsAsClient(): HasMany
    {
        return $this->hasMany(Project::class, 'client_id');
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function activeProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'client_id')
            ->whereNotIn('status', [\App\Enums\ProjectStatus::COMPLETED, \App\Enums\ProjectStatus::CANCELLED]);
    }

    /**
     * @return HasMany<Adjustment, $this>
     */
    public function adjustmentsReported(): HasMany
    {
        return $this->hasMany(Adjustment::class, 'reported_by_client_id');
    }

    /**
     * @return HasMany<Adjustment, $this>
     */
    public function adjustmentsAssigned(): HasMany
    {
        return $this->hasMany(Adjustment::class, 'assigned_to_user_id');
    }

    /**
     * @return HasMany<TimeLog, $this>
     */
    public function timeLogs(): HasMany
    {
        return $this->hasMany(TimeLog::class);
    }
}

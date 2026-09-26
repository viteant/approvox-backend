<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProjectStatus;
use App\Exceptions\InvalidProjectTransitionException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    /** @use HasFactory<\Database\Factories\ProjectFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @throws InvalidProjectTransitionException
     */
    public function transitionTo(ProjectStatus $targetStatus): void
    {
        $allowed = match ($this->status) {
            ProjectStatus::PENDING => [ProjectStatus::QUOTING],
            ProjectStatus::QUOTING => [ProjectStatus::PREPARING],
            ProjectStatus::PREPARING => [ProjectStatus::DEVELOPING],
            ProjectStatus::DEVELOPING => [ProjectStatus::REVIEWING],
            ProjectStatus::REVIEWING => [ProjectStatus::FIXING, ProjectStatus::APPROVING],
            ProjectStatus::FIXING => [ProjectStatus::REVIEWING],
            ProjectStatus::APPROVING => [ProjectStatus::COMPLETED],
            ProjectStatus::COMPLETED => [],
        };

        if (! in_array($targetStatus, $allowed, true)) {
            throw new InvalidProjectTransitionException(
                "Cannot transition project from {$this->status->value} to {$targetStatus->value}."
            );
        }

        $this->status = $targetStatus;
    }

    /**
     * @throws InvalidProjectTransitionException
     */
    public function finalizeQuotation(Quotation $quotation): void
    {
        if ($this->status !== ProjectStatus::QUOTING) {
            throw new InvalidProjectTransitionException('Project must be in QUOTING status to finalize quotation.');
        }

        $oldStatus = $this->status;
        $this->agreed_price = $quotation->final_price;
        $this->transitionTo(ProjectStatus::PREPARING);
        $this->save();

        event(new \App\Events\ProjectStatusChanged($this, $oldStatus));
    }

    public function areMilestonesValid(): bool
    {
        if ($this->payment_term !== \App\Enums\PaymentTerm::MILESTONES) {
            return true;
        }

        $fixedTotal = $this->milestones()->sum('fixed_amount');
        if ((float) $fixedTotal === (float) $this->agreed_price) {
            return true;
        }

        $percentageTotal = $this->milestones()->sum('percentage_allocation');
        if ((float) $percentageTotal === 100.0) {
            return true;
        }

        return false;
    }

    public function canAcceptAdjustments(): bool
    {
        return $this->status->allowsClientFeedback();
    }

    protected function isLocked(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->status === ProjectStatus::COMPLETED || $this->signed_at !== null
        );
    }

    protected function totalCost(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->timeLogs()->with('user')->get()->sum(function (TimeLog $log) {
                return (float) $log->hours_spent * (float) ($log->user->hourly_rate ?? 0);
            })
        );
    }

    /**
     * @return \Illuminate\Support\Collection<string, \Illuminate\Database\Eloquent\Collection<int, Adjustment>>
     */
    public function getAdjustmentBoard(): \Illuminate\Support\Collection
    {
        return $this->adjustments()
            ->with(['reportedByClient', 'assignedToUser'])
            ->get()
            ->groupBy(fn (Adjustment $adjustment) => $adjustment->status->value);
    }

    /** @var array<int, string> */
    protected $fillable = [
        'client_id',
        'title',
        'description',
        'status',
        'is_in_quotation',
        'is_active',
        'agreed_price',
        'payment_term',
        'estimated_delivery_date',
        'actual_delivery_date',
        'total_hours_invested',
        'contract_path',
        'signed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'payment_term' => \App\Enums\PaymentTerm::class,
            'is_in_quotation' => 'boolean',
            'is_active' => 'boolean',
            'agreed_price' => 'decimal:2',
            'estimated_delivery_date' => 'date',
            'actual_delivery_date' => 'date',
            'total_hours_invested' => 'integer',
            'signed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Project $project) {
            if (! $project->isForceDeleting()) {
                $project->update(['is_active' => false]);
            }
        });

        static::restoring(function (Project $project) {
            $project->is_active = true;
        });
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<User, $this>
     */
    public function client(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    /**
     * @return HasOne<Quotation, $this>
     */
    public function quotation(): HasOne
    {
        return $this->hasOne(Quotation::class);
    }

    /**
     * @return HasMany<Milestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class);
    }

    /**
     * @return HasMany<Adjustment, $this>
     */
    public function adjustments(): HasMany
    {
        return $this->hasMany(Adjustment::class);
    }

    /**
     * @return HasMany<TimeLog, $this>
     */
    public function timeLogs(): HasMany
    {
        return $this->hasMany(TimeLog::class);
    }
}

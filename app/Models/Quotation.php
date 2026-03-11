<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QuotationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'project_id',
        'proposed_price',
        'client_counter_price',
        'final_price',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => QuotationStatus::class,
            'proposed_price' => 'decimal:2',
            'client_counter_price' => 'decimal:2',
            'final_price' => 'decimal:2',
        ];
    }

    public function accept(float $finalPrice): void
    {
        $this->update([
            'final_price' => $finalPrice,
            'status' => QuotationStatus::ACCEPTED,
        ]);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}

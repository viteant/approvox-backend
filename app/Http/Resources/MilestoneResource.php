<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property int $id
 * @property string $title
 * @property float $percentage_allocation
 * @property float $fixed_amount
 * @property \App\Enums\MilestoneStatus $status
 */
class MilestoneResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'percentagePrice' => (float) $this->percentage_allocation,
            'fixedAmount' => (float) $this->fixed_amount,
            'status' => $this->status->value,
        ];
    }
}

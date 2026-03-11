<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property \App\Enums\ProjectStatus $status
 * @property float|null $agreed_price
 * @property bool $isLocked
 */
class ProjectResource extends JsonResource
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
            'description' => $this->description,
            'status' => $this->status->value,
            'agreedPrice' => $this->agreed_price,
            'isLocked' => $this->isLocked,
            'client' => new UserResource($this->whenLoaded('client')),
            'milestones' => MilestoneResource::collection($this->whenLoaded('milestones')),
            'adjustments' => AdjustmentResource::collection($this->whenLoaded('adjustments')),
        ];
    }
}

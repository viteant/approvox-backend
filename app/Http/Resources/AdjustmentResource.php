<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property int $id
 * @property string $title
 * @property string $description
 * @property \App\Enums\AdjustmentStatus $status
 * @property \App\Enums\AdjustmentType $type
 * @property array|null $canvas_data
 */
class AdjustmentResource extends JsonResource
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
            'type' => $this->type->value,
            'canvas_data' => $this->canvas_data,
            'reportedBy' => new UserResource($this->whenLoaded('reportedByClient')),
        ];
    }
}

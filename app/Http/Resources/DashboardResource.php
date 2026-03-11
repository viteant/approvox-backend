<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'projectMetrics' => $this->resource['projectMetrics'],
            'financialHealth' => $this->resource['financialHealth'],
            'teamCapacity' => $this->resource['teamCapacity'],
            'revenueForecast' => $this->resource['revenueForecast'],
        ];
    }
}

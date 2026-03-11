<?php

declare(strict_types=1);

namespace App\Services\Financial;

use App\Models\Project;

class ProfitabilityService
{
    /**
     * @return array{
     *     agreed_price: float,
     *     total_cost: float,
     *     gross_profit: float,
     *     margin_percentage: float
     * }
     */
    public function getProjectSummary(Project $project): array
    {
        $agreedPrice = (float) $project->agreed_price;
        $totalCost = (float) $project->total_cost;
        $grossProfit = $agreedPrice - $totalCost;
        
        $marginPercentage = $agreedPrice > 0 
            ? ($grossProfit / $agreedPrice) * 100 
            : 0.0;

        return [
            'agreed_price' => $agreedPrice,
            'total_cost' => $totalCost,
            'gross_profit' => $grossProfit,
            'margin_percentage' => round($marginPercentage, 2),
        ];
    }
}

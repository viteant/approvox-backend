<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\DashboardResource;
use App\Services\Admin\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * @group Admin
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService
    ) {}

    /**
     * Get global statistics.
     *
     * Returns a summary of projects, financials, and team capacity.
     *
     * @authenticated
     *
     * @responseField projectMetrics array Total project counts grouped by ProjectStatus.
     * @responseField financialHealth array Revenue vs. Cost (Sum of agreed prices vs sum of logged hours * rates).
     * @responseField teamCapacity array Team members and their count of active adjustments.
     * @responseField revenueForecast float Sum of unpaid milestones for projects in DEVELOPING/REVIEWING.
     *
     * @response 200 {
     *  "data": {
     *    "revenueForecast": 5000.50,
     *    "financialHealth": { "totalRevenue": 10000, "totalCost": 4500 }
     *  }
     * }
     */
    public function index(Request $request): DashboardResource
    {
        if ($request->user()->role !== UserRole::ADMIN) {
            abort(403, 'Unauthorized. Admin access only.');
        }

        return new DashboardResource($this->dashboardService->getGlobalStats());
    }
}

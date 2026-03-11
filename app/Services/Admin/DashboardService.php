<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Enums\AdjustmentStatus;
use App\Enums\MilestoneStatus;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Adjustment;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\TimeLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function getGlobalStats(): array
    {
        return [
            'projectMetrics' => $this->getProjectMetrics(),
            'financialHealth' => $this->getFinancialHealth(),
            'teamCapacity' => $this->getTeamCapacity(),
            'revenueForecast' => $this->getRevenueForecast(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function getProjectMetrics(): array
    {
        return Project::query()
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($item) => [
                ($item->status instanceof ProjectStatus ? $item->status->value : $item->status) => (int) $item->count
            ])
            ->all();
    }

    /**
     * @return array<string, float>
     */
    private function getFinancialHealth(): array
    {
        $totalAgreedPrice = (float) Project::query()->sum('agreed_price');

        $totalActualCost = (float) TimeLog::query()
            ->join('users', 'time_logs.user_id', '=', 'users.id')
            ->select(DB::raw('SUM(time_logs.hours_spent * users.hourly_rate) as total_cost'))
            ->value('total_cost') ?? 0.0;

        return [
            'totalAgreedPrice' => $totalAgreedPrice,
            'totalActualCost' => $totalActualCost,
            'grossProfit' => $totalAgreedPrice - $totalActualCost,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getTeamCapacity(): array
    {
        return User::query()
            ->whereIn('role', [UserRole::ADMIN, UserRole::TEAM_MEMBER])
            ->withCount(['adjustmentsAssigned as pending_adjustments_count' => function ($query) {
                $query->where('status', '!=', AdjustmentStatus::RESOLVED);
            }])
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role->value,
                'pendingAdjustmentsCount' => $user->pending_adjustments_count,
            ])
            ->all();
    }

    /**
     * @return float
     */
    private function getRevenueForecast(): float
    {
        return (float) Milestone::query()
            ->whereHas('project', function ($query) {
                $query->whereIn('status', [ProjectStatus::DEVELOPING, ProjectStatus::REVIEWING]);
            })
            ->where('status', '!=', MilestoneStatus::PAID)
            ->sum('fixed_amount');
    }
}

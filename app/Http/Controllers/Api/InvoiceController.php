<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\MilestoneStatus;
use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * @group Invoices
 *
 * Endpoints for checking project financial summaries/invoices.
 */
class InvoiceController extends Controller implements HasMiddleware
{
    use AuthorizesRequests;

    public static function middleware(): array
    {
        return [
            new Middleware('auth:sanctum'),
        ];
    }

    /**
     * Show Invoice
     *
     * Get the financial summary of a project (Invoice status).
     *
     * @authenticated
     *
     * @urlParam project int required The ID of the project. Example: 1
     *
     * @response 200 {
     *  "data": {
     *    "project_id": 1,
     *    "agreed_price": 5000.00,
     *    "total_paid": 2500.00,
     *    "total_pending": 2500.00,
     *    "payment_term": "milestones",
     *    "milestones": [
     *      {
     *        "title": "Initial Deposit",
     *        "amount": 2500.00,
     *        "status": "PAID"
     *      }
     *    ]
     *  }
     * }
     */
    public function show(Request $request, Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        $agreedPrice = (float) $project->agreed_price;
        $milestones = $project->milestones()->get();

        $totalPaid = 0.0;
        $totalPending = 0.0;
        $milestonesData = [];

        foreach ($milestones as $milestone) {
            $amount = $milestone->percentage_allocation
                ? $agreedPrice * ($milestone->percentage_allocation / 100)
                : (float) $milestone->fixed_amount;

            if ($milestone->status === MilestoneStatus::PAID) {
                $totalPaid += $amount;
            } else {
                $totalPending += $amount;
            }

            $milestonesData[] = [
                'id' => $milestone->id,
                'title' => $milestone->title,
                'amount' => round($amount, 2),
                'status' => $milestone->status->value,
            ];
        }

        // If it's cash on delivery and no milestones are defined yet
        if ($milestones->isEmpty()) {
            $totalPending = $agreedPrice; // All pending until paid at the end
        }

        return response()->json([
            'data' => [
                'project_id' => $project->id,
                'agreed_price' => round($agreedPrice, 2),
                'total_paid' => round($totalPaid, 2),
                'total_pending' => round($totalPending, 2),
                'payment_term' => $project->payment_term?->value,
                'milestones' => $milestonesData,
            ],
        ]);
    }
}

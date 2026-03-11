<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Projects\GenerateProjectContractAction;
use App\Http\Controllers\Controller;
use App\Models\Quotation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

use App\Http\Resources\ProjectResource;

/**
 * @group Financials
 */
class QuotationController extends Controller
{
    /**
     * Accept a quotation.
     *
     * Sets the final price, moves project to PREPARING, and generates the digital contract.
     *
     * @authenticated
     * @urlParam quotation int required The ID of the quotation. Example: 1
     * @bodyParam final_price float required The agreed final price. Example: 1250.00
     *
     * @response 200 {
     *  "data": {
     *    "id": 1,
     *    "title": "Project Title",
     *    "status": "PREPARING",
     *    "agreedPrice": 1250.00
     *  }
     * }
     */
    public function accept(Request $request, Quotation $quotation, GenerateProjectContractAction $generateContract): ProjectResource
    {
        $request->validate([
            'final_price' => ['required', 'numeric', 'min:0'],
        ]);

        $quotation->accept((float) $request->final_price);
        
        $project = $quotation->project;
        $project->finalizeQuotation($quotation);
        
        $generateContract->execute($project, $quotation);

        return new ProjectResource($project->fresh()->load(['client', 'milestones']));
    }
}

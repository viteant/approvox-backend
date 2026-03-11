<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Project;
use Illuminate\Validation\ValidationException;

class ProjectFinancialService
{
    /**
     * @throws ValidationException
     */
    public function validateMilestoneTotals(Project $project): void
    {
        if ($project->payment_term !== \App\Enums\PaymentTerm::MILESTONES) {
            return;
        }

        $fixedTotal = (float) $project->milestones()->sum('fixed_amount');
        $agreedPrice = (float) $project->agreed_price;

        if ($fixedTotal === $agreedPrice) {
            return;
        }

        $percentageTotal = (float) $project->milestones()->sum('percentage_allocation');
        if ($percentageTotal === 100.0) {
            return;
        }

        throw ValidationException::withMessages([
            'milestones' => [
                "The total sum of milestones must equal the project's agreed price ($" . $agreedPrice . ") OR the total percentages must equal 100%. Current sum: $" . $fixedTotal . ", Current percentage: " . $percentageTotal . "%",
            ],
        ]);
    }
}

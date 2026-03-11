<?php

declare(strict_types=1);

namespace App\Rules;

use App\Models\Project;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidMilestoneTotals implements ValidationRule
{
    public function __construct(protected Project $project)
    {
    }

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->project->areMilestonesValid()) {
            $fail("The total sum of milestones must equal the project's agreed price ($" . $this->project->agreed_price . ") OR the total percentages must equal 100%.");
        }
    }
}

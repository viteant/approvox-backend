<?php

declare(strict_types=1);

namespace App\Actions\Projects;

use App\Models\Project;
use App\Models\Quotation;
use Illuminate\Support\Facades\Storage;

class GenerateProjectContractAction
{
    public function execute(Project $project, Quotation $quotation): string
    {
        $contractContent = "CONTRACT AGREEMENT\n\n";
        $contractContent .= "Project: {$project->title}\n";
        $contractContent .= "Client ID: {$project->client_id}\n";
        $contractContent .= "Agreed Price: " . (string) $project->agreed_price . "\n";
        $contractContent .= "Signed at: " . now()->toDateTimeString() . "\n";
        $contractContent .= "\nDigital Signature recorded via Approvox.";

        $fileName = "contracts/project_{$project->id}_contract.txt";
        Storage::disk('private')->put($fileName, $contractContent);

        $project->update([
            'contract_path' => $fileName,
            'signed_at' => now(),
        ]);

        return $fileName;
    }
}

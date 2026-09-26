<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContractController extends Controller
{
    public function download(Request $request, Project $project): StreamedResponse
    {
        $user = $request->user();

        // Security check: Only Admin or the project's Client can download
        if ($user->role !== UserRole::ADMIN && $user->id !== $project->client_id) {
            abort(403, 'Unauthorized to access this contract.');
        }

        if (! $project->contract_path || ! Storage::disk('local')->exists($project->contract_path)) {
            abort(404, 'Contract file not found.');
        }

        return Storage::disk('local')->download(
            $project->contract_path,
            "contract_{$project->id}.txt"
        );
    }
}

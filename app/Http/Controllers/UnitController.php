<?php

namespace App\Http\Controllers;

use App\Actions\ExtractUnitDetailsAction;
use App\Models\Project;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    private function authorizeProject(Project $project): void
    {
        abort_if($project->user_id !== auth()->id(), 403);
    }

    public function store(Request $request, Project $project): RedirectResponse
    {
        $this->authorizeProject($project);

        $data = $this->validateUnit($request);
        $project->units()->create($data + ['ai_extracted' => false, 'ai_approved' => true]);

        return redirect()->route('projects.show', $project);
    }

    public function extract(Request $request, Project $project, ExtractUnitDetailsAction $action): JsonResponse
    {
        $this->authorizeProject($project);

        $data = $request->validate(['raw_text' => ['required', 'string', 'max:5000']]);

        $extracted = $action->execute($data['raw_text']);

        return response()->json($extracted);
    }

    public function update(Request $request, Project $project, Unit $unit): RedirectResponse
    {
        $this->authorizeProject($project);

        $data = $this->validateUnit($request);
        $unit->update($data);

        return redirect()->route('projects.show', $project);
    }

    public function destroy(Project $project, Unit $unit): RedirectResponse
    {
        $this->authorizeProject($project);

        $unit->delete();

        return redirect()->route('projects.show', $project);
    }

    private function validateUnit(Request $request): array
    {
        return $request->validate([
            'unit_type' => ['required', 'in:studio,1br,2br,3br,other'],
            'floor_area' => ['required', 'numeric', 'min:1', 'max:9999'],
            'floor_number' => ['nullable', 'integer', 'min:1', 'max:200'],
            'building' => ['nullable', 'string', 'max:100'],
            'unit_number' => ['nullable', 'string', 'max:50'],
            'total_contract_price' => ['required', 'numeric', 'min:1'],
            'payment_scheme' => ['nullable', 'string', 'max:500'],
            'monthly_amortization' => ['nullable', 'numeric', 'min:0'],
            'downpayment' => ['nullable', 'numeric', 'min:0'],
            'downpayment_terms' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:available,reserved,sold'],
            'raw_text' => ['nullable', 'string', 'max:5000'],
            'ai_extracted' => ['boolean'],
            'ai_approved' => ['boolean'],
            'owner_name' => ['nullable', 'string', 'max:150'],
            'owner_email' => ['nullable', 'email', 'max:150'],
            'owner_phone' => ['nullable', 'string', 'max:30'],
            'owner_address' => ['nullable', 'string', 'max:500'],
            'co_owner_name' => ['nullable', 'string', 'max:150'],
            'contract_number' => ['nullable', 'string', 'max:100'],
            'contract_date' => ['nullable', 'date'],
            'turnover_date' => ['nullable', 'date'],
            'contract_notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}

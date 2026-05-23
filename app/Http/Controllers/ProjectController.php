<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'developer' => ['required', 'string', 'max:150'],
            'location' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $project = auth()->user()->projects()->create($data);

        return redirect()->route('projects.show', $project);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        abort_if($project->user_id !== auth()->id(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'developer' => ['required', 'string', 'max:150'],
            'location' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $project->update($data);

        return redirect()->route('projects.show', $project);
    }

    public function destroy(Project $project): RedirectResponse
    {
        abort_if($project->user_id !== auth()->id(), 403);

        $project->delete();

        return redirect()->route('projects');
    }
}

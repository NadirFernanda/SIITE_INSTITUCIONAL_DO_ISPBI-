<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    private function panel(): array
    {
        return request()->routeIs('investigacao.*')
            ? ['layout' => 'layouts.investigacao-cientifica', 'routePrefix' => 'investigacao']
            : ['layout' => 'layouts.site', 'routePrefix' => 'admin'];
    }

    public function index()
    {
        $projects = Project::orderBy('created_at', 'desc')->paginate(20);
        return view('admin.projects.index', compact('projects') + $this->panel());
    }

    public function create()
    {
        return view('admin.projects.create', $this->panel());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string|max:5000',
            'status' => 'required|in:em_curso,em_avaliacao,concluido',
            'lead' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'link' => 'nullable|url|starts_with:http://,https://',
        ]);

        Project::create($data);
        return redirect()->route($this->panel()['routePrefix'].'.projects.index')->with('success', 'Projecto criado.');
    }

    public function edit(Project $project)
    {
        return view('admin.projects.edit', compact('project') + $this->panel());
    }

    public function update(Request $request, Project $project)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'summary' => 'nullable|string|max:5000',
            'status' => 'required|in:em_curso,em_avaliacao,concluido',
            'lead' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'link' => 'nullable|url|starts_with:http://,https://',
        ]);

        $project->update($data);
        return redirect()->route($this->panel()['routePrefix'].'.projects.index')->with('success', 'Projecto actualizado.');
    }

    public function destroy(Project $project)
    {
        $project->delete();
        return redirect()->route($this->panel()['routePrefix'].'.projects.index')->with('success', 'Projecto eliminado.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin: full CRUD for skills / service categories. */
class SkillController extends Controller
{
    public function index()
    {
        return view('admin.skills.index', ['skills' => Skill::withCount('workers')->orderBy('skill_name')->paginate(15)]);
    }

    public function create() { return view('admin.skills.form', ['skill' => new Skill()]); }

    public function store(Request $request)
    {
        Skill::create($this->validated($request));

        return redirect()->route('admin.skills.index')->with('success', __('Skill created.'));
    }

    public function edit(Skill $skill) { return view('admin.skills.form', compact('skill')); }

    public function update(Request $request, Skill $skill)
    {
        $skill->update($this->validated($request, $skill));

        return redirect()->route('admin.skills.index')->with('success', __('Skill updated.'));
    }

    public function destroy(Skill $skill)
    {
        // worker_skills rows cascade; job_requests.skill_id becomes NULL (ON DELETE SET NULL).
        $skill->delete();

        return redirect()->route('admin.skills.index')->with('success', __('Skill deleted.'));
    }

    private function validated(Request $request, ?Skill $skill = null): array
    {
        return $request->validate([
            'skill_name' => ['required', 'string', 'max:100', Rule::unique('skills', 'skill_name')->ignore($skill?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);
    }
}

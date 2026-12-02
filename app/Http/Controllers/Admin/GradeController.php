<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GradeController extends Controller
{
    public function index(): View
    {
        $grades = Grade::query()->orderBy('sort_order')->orderBy('name')->paginate(20);

        return view('admin.grades.index', compact('grades'));
    }

    public function create(): View
    {
        return view('admin.grades.form', ['grade' => new Grade]);
    }

    public function store(Request $request): RedirectResponse
    {
        Grade::query()->create($this->validateGrade($request));

        return redirect()->route('admin.grades.index')->with('success', 'Grade created successfully.');
    }

    public function edit(Grade $grade): View
    {
        return view('admin.grades.form', compact('grade'));
    }

    public function update(Request $request, Grade $grade): RedirectResponse
    {
        $grade->update($this->validateGrade($request, $grade));

        return redirect()->route('admin.grades.index')->with('success', 'Grade updated successfully.');
    }

    public function destroy(Grade $grade): RedirectResponse
    {
        if ($grade->products()->exists()) {
            return back()->with('error', 'Cannot delete grade that is used by products.');
        }

        $grade->delete();

        return redirect()->route('admin.grades.index')->with('success', 'Grade deleted successfully.');
    }

    private function validateGrade(Request $request, ?Grade $grade = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:grades,slug,'.($grade?->id ?? 'NULL')],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);

        return $data;
    }
}

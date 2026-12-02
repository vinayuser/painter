<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CategoryType;
use App\Http\Controllers\Controller;
use App\Models\CategoryCommissionRate;
use App\Models\Grade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommissionRateController extends Controller
{
    public function index(): View
    {
        $rates = CategoryCommissionRate::query()
            ->with('grade')
            ->orderBy('category_type')
            ->get()
            ->groupBy(fn (CategoryCommissionRate $rate) => $rate->category_type->value);

        $grades = Grade::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        return view('admin.commission-rates.index', [
            'rates' => $rates,
            'grades' => $grades,
            'types' => CategoryType::cases(),
            'allRates' => CategoryCommissionRate::query()->with('grade')->latest()->paginate(30),
        ]);
    }

    public function create(): View
    {
        return view('admin.commission-rates.form', [
            'rate' => new CategoryCommissionRate,
            'types' => CategoryType::cases(),
            'grades' => Grade::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRate($request);
        CategoryCommissionRate::query()->create($data);

        return redirect()->route('admin.commission-rates.index')->with('success', 'Commission rate saved.');
    }

    public function edit(CategoryCommissionRate $commission_rate): View
    {
        return view('admin.commission-rates.form', [
            'rate' => $commission_rate,
            'types' => CategoryType::cases(),
            'grades' => Grade::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, CategoryCommissionRate $commission_rate): RedirectResponse
    {
        $commission_rate->update($this->validateRate($request, $commission_rate));

        return redirect()->route('admin.commission-rates.index')->with('success', 'Commission rate updated.');
    }

    public function destroy(CategoryCommissionRate $commission_rate): RedirectResponse
    {
        $commission_rate->delete();

        return redirect()->route('admin.commission-rates.index')->with('success', 'Commission rate deleted.');
    }

    private function validateRate(Request $request, ?CategoryCommissionRate $rate = null): array
    {
        return $request->validate([
            'category_type' => ['required', Rule::in(array_column(CategoryType::cases(), 'value'))],
            'grade_id' => [
                'required',
                'exists:grades,id',
                Rule::unique('category_commission_rates', 'grade_id')
                    ->where(fn ($q) => $q->where('category_type', $request->input('category_type')))
                    ->ignore($rate?->id),
            ],
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);
    }
}

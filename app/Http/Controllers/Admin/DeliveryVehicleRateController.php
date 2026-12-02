<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryVehicleRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryVehicleRateController extends Controller
{
    public function index(): View
    {
        $rates = DeliveryVehicleRate::query()
            ->orderBy('sort_order')
            ->orderBy('max_kg')
            ->get();

        return view('admin.delivery-rates.index', compact('rates'));
    }

    public function edit(DeliveryVehicleRate $delivery_rate): View
    {
        return view('admin.delivery-rates.form', ['rate' => $delivery_rate]);
    }

    public function update(Request $request, DeliveryVehicleRate $delivery_rate): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'flat_fee' => ['required', 'numeric', 'min:0'],
            'min_kg' => ['required', 'numeric', 'min:0'],
            'max_kg' => ['required', 'numeric', 'gt:min_kg'],
            'load_guide' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = $data['sort_order'] ?? $delivery_rate->sort_order;

        $delivery_rate->update($data);
        DeliveryVehicleRate::flushCache();

        return redirect()
            ->route('admin.delivery-rates.index')
            ->with('success', 'Delivery rate updated for '.$delivery_rate->label.'.');
    }
}

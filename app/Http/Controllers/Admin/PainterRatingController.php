<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PainterRating;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PainterRatingController extends Controller
{
    public function index(Request $request): View
    {
        $ratings = PainterRating::query()
            ->with(['booking', 'customer', 'painter'])
            ->when($request->rating, fn ($q, $r) => $q->where('rating', (int) $r))
            ->when($request->painter_id, fn ($q, $p) => $q->where('painter_id', (int) $p))
            ->latest()
            ->paginate(20);

        return view('admin.painter-ratings.index', compact('ratings'));
    }

    public function destroy(PainterRating $painterRating): RedirectResponse
    {
        $painterRating->delete();

        return back()->with('success', 'Rating deleted successfully.');
    }
}

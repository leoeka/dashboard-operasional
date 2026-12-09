<?php

namespace App\Http\Controllers;

use App\Support\Period;
use Illuminate\Http\Request;

class PeriodController extends Controller
{
    /** Menyimpan bulan pilihan kalender topbar, lalu kembali ke halaman asal. */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'bulan' => ['nullable', 'date_format:Y-m', 'before_or_equal:' . now()->format('Y-m')],
        ], [
            'bulan.before_or_equal' => 'Periode tidak boleh melewati bulan ini.',
        ]);

        if (blank($validated['bulan'] ?? null) || $validated['bulan'] === now()->format('Y-m')) {
            $request->session()->forget(Period::SESSION_KEY);
        } else {
            $request->session()->put(Period::SESSION_KEY, $validated['bulan']);
        }

        return redirect()->back();
    }
}

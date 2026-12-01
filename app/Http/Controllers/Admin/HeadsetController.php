<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Headset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HeadsetController extends Controller
{
    public function index(): View
    {
        return view('admin.headsets', [
            'maxHeadsets' => (int) config('headsets.max'),
            'headsets' => Headset::query()->withCount(['bookings' => fn ($query) => $query->upcoming()])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $headset = $this->validated($request);
        $maxHeadsets = (int) config('headsets.max');

        if (Headset::query()->count() >= $maxHeadsets) {
            return back()->with('error', "Il laboratorio ha al massimo {$maxHeadsets} visori: per aggiungerne uno nuovo rinomina o modifica uno di quelli che ci sono.");
        }

        Headset::create($headset);

        return back()->with('status', 'Visore aggiunto.');
    }

    public function update(Request $request, Headset $headset): RedirectResponse
    {
        $headset->update($this->validated($request));

        return back()->with('status', "{$headset->name} aggiornato.");
    }

    /**
     * @return array{name: string, model: ?string, notes: ?string, is_active: bool}
     */
    protected function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'model' => ['nullable', 'string', Rule::in(array_keys(Headset::models()))],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Inserisci il nome del visore.',
        ]);

        return [
            ...$validated,
            'model' => $validated['model'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}

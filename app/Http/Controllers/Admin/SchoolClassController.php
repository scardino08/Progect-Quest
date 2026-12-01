<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveSchoolClassRequest;
use App\Models\SchoolClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SchoolClassController extends Controller
{
    public function index(): View
    {
        return view('admin.classes', [
            'classes' => SchoolClass::query()
                ->withCount(['bookings' => fn ($query) => $query->whereDate('date', '>=', today())])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(SaveSchoolClassRequest $request): RedirectResponse
    {
        $schoolClass = SchoolClass::create([
            'name' => $request->string('name')->trim()->toString(),
            'breaks' => $request->parsedBreaks(),
        ]);

        return back()->with('status', "Classe {$schoolClass->name} aggiunta.");
    }

    public function update(SaveSchoolClassRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->update([
            'name' => $request->string('name')->trim()->toString(),
            'breaks' => $request->parsedBreaks(),
        ]);

        return back()->with('status', "Classe {$schoolClass->name} aggiornata.");
    }

    public function destroy(SchoolClass $schoolClass): RedirectResponse
    {
        if (SchoolClass::query()->count() === 1) {
            return back()->with('error', 'Deve restare almeno una classe.');
        }

        $schoolClass->delete();

        return back()->with('status', "Classe {$schoolClass->name} eliminata.");
    }
}

<?php

namespace App\Http\Controllers\Practicum;

use App\Http\Controllers\Controller;
use App\Http\Requests\Practicum\StorePeriodRequest;
use App\Models\ActivityLog;
use App\Models\PracticumPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class PeriodController extends Controller
{
    public function index(): View
    {
        $periods = PracticumPeriod::query()
            ->withCount(['subjects', 'classes'])
            ->orderByRaw("CASE status WHEN 'active' THEN 1 WHEN 'planned' THEN 2 ELSE 3 END")
            ->orderByDesc('academic_year')
            ->orderByDesc('id')
            ->get();

        return view('practicum.periods.index', [
            'periods' => $periods,
        ]);
    }

    public function store(StorePeriodRequest $request): RedirectResponse
    {
        $period = PracticumPeriod::query()->create($request->validated());

        ActivityLog::record(
            action: 'practicum_period.created',
            description: "Periode praktikum \"{$period->name}\" ({$period->academic_year}) ditambahkan.",
            entityType: 'practicum_period',
            entityId: $period->id,
        );

        return Redirect::route('practicum.periods')->with('status', 'Periode praktikum berhasil ditambahkan.');
    }

    public function update(StorePeriodRequest $request, PracticumPeriod $period): RedirectResponse
    {
        $period->update($request->validated());

        ActivityLog::record(
            action: 'practicum_period.updated',
            description: "Periode praktikum \"{$period->name}\" diperbarui.",
            entityType: 'practicum_period',
            entityId: $period->id,
        );

        return Redirect::route('practicum.periods')->with('status', 'Periode praktikum berhasil diperbarui.');
    }

    public function archive(PracticumPeriod $period): RedirectResponse
    {
        $period->update(['status' => 'archived']);

        ActivityLog::record(
            action: 'practicum_period.archived',
            description: "Periode praktikum \"{$period->name}\" diarsipkan.",
            entityType: 'practicum_period',
            entityId: $period->id,
        );

        return Redirect::route('practicum.periods')->with('status', "Periode \"{$period->name}\" diarsipkan.");
    }

    public function destroy(PracticumPeriod $period): RedirectResponse
    {
        $name = $period->name;

        DB::transaction(function () use ($period, $name): void {
            $period->delete();

            ActivityLog::record(
                action: 'practicum_period.deleted',
                description: "Periode praktikum \"{$name}\" dihapus.",
                entityType: 'practicum_period',
            );
        });

        return Redirect::route('practicum.periods')->with('status', "Periode \"{$name}\" dihapus.");
    }
}

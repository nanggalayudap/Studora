<?php

namespace App\Http\Controllers\Practicum;

use App\Http\Controllers\Controller;
use App\Http\Requests\Practicum\StoreSubjectRequest;
use App\Models\ActivityLog;
use App\Models\PracticumPeriod;
use App\Models\PracticumSubject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class SubjectController extends Controller
{
    public function index(Request $request): View
    {
        $periods = PracticumPeriod::query()
            ->orderByRaw("CASE status WHEN 'active' THEN 1 WHEN 'planned' THEN 2 ELSE 3 END")
            ->orderByDesc('academic_year')
            ->orderByDesc('id')
            ->get();

        $activePeriod = $periods->firstWhere('status', 'active');
        $selectedPeriodId = $request->filled('period_id')
            ? $request->integer('period_id')
            : ($request->has('period_id') ? null : $activePeriod?->id);

        $search = trim((string) $request->input('q', ''));

        $subjects = PracticumSubject::query()
            ->with('period')
            ->withCount('classes')
            ->when($selectedPeriodId, fn ($q) => $q->where('practicum_period_id', $selectedPeriodId))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        return view('practicum.subjects.index', [
            'periods' => $periods,
            'selectedPeriodId' => $selectedPeriodId,
            'search' => $search,
            'subjects' => $subjects,
        ]);
    }

    public function store(StoreSubjectRequest $request): RedirectResponse
    {
        $subject = PracticumSubject::query()->create($request->validated());

        ActivityLog::record(
            action: 'practicum_subject.created',
            description: "Mata praktikum \"{$subject->name}\" ditambahkan.",
            entityType: 'practicum_subject',
            entityId: $subject->id,
        );

        return Redirect::route('practicum.subjects', ['period_id' => $subject->practicum_period_id])
            ->with('status', 'Mata praktikum berhasil ditambahkan.');
    }

    public function update(StoreSubjectRequest $request, PracticumSubject $subject): RedirectResponse
    {
        $subject->update($request->validated());

        ActivityLog::record(
            action: 'practicum_subject.updated',
            description: "Mata praktikum \"{$subject->name}\" diperbarui.",
            entityType: 'practicum_subject',
            entityId: $subject->id,
        );

        return Redirect::route('practicum.subjects', ['period_id' => $subject->practicum_period_id])
            ->with('status', 'Mata praktikum berhasil diperbarui.');
    }

    public function destroy(PracticumSubject $subject): RedirectResponse
    {
        $periodId = $subject->practicum_period_id;
        $name = $subject->name;

        DB::transaction(function () use ($subject, $name): void {
            $subject->delete();

            ActivityLog::record(
                action: 'practicum_subject.deleted',
                description: "Mata praktikum \"{$name}\" dihapus.",
                entityType: 'practicum_subject',
            );
        });

        return Redirect::route('practicum.subjects', ['period_id' => $periodId])
            ->with('status', "Mata praktikum \"{$name}\" dihapus.");
    }
}

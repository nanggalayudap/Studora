<?php

namespace App\Http\Controllers\Practicum;

use App\Http\Controllers\Controller;
use App\Http\Requests\Practicum\StorePracticantRequest;
use App\Models\ActivityLog;
use App\Models\Practicant;
use App\Services\Practicum\ScoreEntryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class PracticantController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));

        $practicants = Practicant::query()
            ->with(['enrollments.practicumClass.subject'])
            ->withCount('enrollments')
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('nim', 'like', "%{$search}%")
                        ->orWhere('full_name', 'like', "%{$search}%");
                });
            })
            ->orderBy('nim')
            ->paginate(20)
            ->withQueryString();

        return view('practicum.practicants.index', [
            'practicants' => $practicants,
            'search' => $search,
        ]);
    }

    public function store(StorePracticantRequest $request): RedirectResponse
    {
        $practicant = Practicant::query()->create($request->validated());

        ActivityLog::record(
            action: 'practicant.created',
            description: "Praktikan {$practicant->nim} — {$practicant->full_name} ditambahkan.",
            entityType: 'practicant',
            entityId: $practicant->id,
        );

        return Redirect::route('practicum.practicants')->with('status', 'Data praktikan berhasil ditambahkan.');
    }

    public function bulkStore(Request $request, ScoreEntryService $scoreService): RedirectResponse
    {
        $validated = $request->validate([
            'bulk_rows' => ['required', 'string', 'max:50000'],
        ]);

        $parsed = $scoreService->parseBulkPracticants($validated['bulk_rows']);

        if ($parsed['errors'] !== []) {
            return Redirect::back()->withInput()->withErrors([
                'bulk_rows' => implode(' ', array_slice($parsed['errors'], 0, 5)),
            ]);
        }

        if ($parsed['rows'] === []) {
            return Redirect::back()->withInput()->withErrors([
                'bulk_rows' => 'Tidak ada baris praktikan valid yang ditemukan.',
            ]);
        }

        $createdCount = 0;
        $existingCount = 0;

        DB::transaction(function () use ($parsed, &$createdCount, &$existingCount): void {
            foreach ($parsed['rows'] as $row) {
                $existing = Practicant::query()->where('nim', $row['nim'])->first();

                if ($existing) {
                    $existingCount++;

                    continue;
                }

                Practicant::query()->create([
                    'nim' => $row['nim'],
                    'full_name' => $row['full_name'],
                ]);
                $createdCount++;
            }

            if ($createdCount > 0) {
                ActivityLog::record(
                    action: 'practicant.bulk_created',
                    description: "{$createdCount} data praktikan ditambahkan secara massal.",
                    entityType: 'practicant',
                );
            }
        });

        return Redirect::route('practicum.practicants')
            ->with('status', "{$createdCount} praktikan baru disimpan".($existingCount > 0 ? " ({$existingCount} NIM sudah terdaftar sebelumnya)." : '.'));
    }

    public function update(StorePracticantRequest $request, Practicant $practicant): RedirectResponse
    {
        $practicant->update($request->validated());

        return Redirect::route('practicum.practicants')->with('status', "Data praktikan {$practicant->nim} diperbarui.");
    }

    public function destroy(Practicant $practicant): RedirectResponse
    {
        $nim = $practicant->nim;
        $practicant->delete();

        ActivityLog::record(
            action: 'practicant.deleted',
            description: "Data praktikan {$nim} dihapus.",
            entityType: 'practicant',
        );

        return Redirect::route('practicum.practicants')->with('status', "Praktikan {$nim} dihapus.");
    }
}

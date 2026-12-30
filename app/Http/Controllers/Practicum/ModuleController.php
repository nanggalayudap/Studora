<?php

namespace App\Http\Controllers\Practicum;

use App\Http\Controllers\Controller;
use App\Http\Requests\Practicum\StoreAssessmentRequest;
use App\Http\Requests\Practicum\StoreModuleRequest;
use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\Assessment;
use App\Models\Module;
use App\Models\PracticumClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function index(Request $request): View
    {
        $classes = PracticumClass::query()
            ->with(['subject.period'])
            ->orderByDesc('id')
            ->get();

        $selectedClassId = $request->filled('class_id')
            ? $request->integer('class_id')
            : $classes->first()?->id;

        $selectedClass = $selectedClassId
            ? PracticumClass::query()
                ->with(['subject.period', 'modules', 'assessments.module'])
                ->find($selectedClassId)
            : null;

        $otherClasses = $selectedClass
            ? $classes->where('id', '!=', $selectedClass->id)
            : collect();

        $defaultMaxScore = (int) AppSetting::getValue('practicum_default_max_score', 100);

        return view('practicum.modules.index', [
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'otherClasses' => $otherClasses,
            'assessmentTypes' => Assessment::typeOptions(),
            'defaultMaxScore' => $defaultMaxScore,
        ]);
    }

    public function storeModule(StoreModuleRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $nextOrder = ((int) Module::query()->where('practicum_class_id', $validated['practicum_class_id'])->max('sort_order')) + 1;

        $module = Module::query()->create([
            'practicum_class_id' => $validated['practicum_class_id'],
            'module_number' => $validated['module_number'],
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'scheduled_at' => $validated['scheduled_at'] ?? null,
            'status' => $validated['status'],
            'sort_order' => $nextOrder,
        ]);

        ActivityLog::record(
            action: 'practicum_module.created',
            description: "Modul {$module->module_number} ({$module->name}) ditambahkan.",
            entityType: 'module',
            entityId: $module->id,
        );

        return Redirect::route('practicum.modules', ['class_id' => $module->practicum_class_id])
            ->with('status', 'Modul praktikum berhasil ditambahkan.');
    }

    public function updateModule(StoreModuleRequest $request, Module $module): RedirectResponse
    {
        $module->update($request->validated());

        return Redirect::route('practicum.modules', ['class_id' => $module->practicum_class_id])
            ->with('status', "Modul \"{$module->name}\" diperbarui.");
    }

    public function moveModule(Request $request, Module $module): RedirectResponse
    {
        $direction = $request->input('direction') === 'up' ? 'up' : 'down';

        $siblings = Module::query()
            ->where('practicum_class_id', $module->practicum_class_id)
            ->orderBy('sort_order')
            ->orderBy('module_number')
            ->get()
            ->values();

        $index = $siblings->search(fn (Module $item): bool => $item->id === $module->id);

        if ($index !== false) {
            $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;

            if ($swapIndex >= 0 && $swapIndex < $siblings->count()) {
                $target = $siblings->get($swapIndex);

                DB::transaction(function () use ($module, $target): void {
                    $moduleOrder = $module->sort_order;
                    $module->update(['sort_order' => $target->sort_order]);
                    $target->update(['sort_order' => $moduleOrder]);
                });
            }
        }

        return Redirect::route('practicum.modules', ['class_id' => $module->practicum_class_id]);
    }

    public function destroyModule(Module $module): RedirectResponse
    {
        $classId = $module->practicum_class_id;
        $name = $module->name;
        $module->delete();

        return Redirect::route('practicum.modules', ['class_id' => $classId])
            ->with('status', "Modul \"{$name}\" dihapus.");
    }

    public function storeAssessment(StoreAssessmentRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if (! empty($validated['module_id'])) {
            $belongsToClass = Module::query()
                ->where('id', (int) $validated['module_id'])
                ->where('practicum_class_id', (int) $validated['practicum_class_id'])
                ->exists();

            if (! $belongsToClass) {
                return Redirect::back()->withInput()->withErrors([
                    'module_id' => 'Modul yang dipilih bukan milik kelas praktikum ini.',
                ]);
            }
        }

        $nextOrder = ((int) Assessment::query()->where('practicum_class_id', $validated['practicum_class_id'])->max('sort_order')) + 1;

        $assessment = Assessment::query()->create([
            'practicum_class_id' => $validated['practicum_class_id'],
            'module_id' => $validated['module_id'] ?? null,
            'name' => $validated['name'],
            'assessment_type' => $validated['assessment_type'],
            'max_score' => $validated['max_score'],
            'included_in_final' => $request->has('included_in_final') ? $request->boolean('included_in_final') : true,
            'is_required' => $request->boolean('is_required'),
            'sort_order' => $nextOrder,
            'status' => $validated['status'],
            'description' => $validated['description'] ?? null,
        ]);

        ActivityLog::record(
            action: 'practicum_assessment.created',
            description: "Komponen penilaian \"{$assessment->name}\" ditambahkan.",
            entityType: 'assessment',
            entityId: $assessment->id,
        );

        return Redirect::route('practicum.modules', ['class_id' => $assessment->practicum_class_id])
            ->with('status', 'Komponen penilaian berhasil ditambahkan.');
    }

    public function updateAssessment(StoreAssessmentRequest $request, Assessment $assessment): RedirectResponse
    {
        $validated = $request->validated();

        $assessment->update([
            'module_id' => $validated['module_id'] ?? null,
            'name' => $validated['name'],
            'assessment_type' => $validated['assessment_type'],
            'max_score' => $validated['max_score'],
            'included_in_final' => $request->boolean('included_in_final'),
            'is_required' => $request->boolean('is_required'),
            'status' => $validated['status'],
            'description' => $validated['description'] ?? null,
        ]);

        return Redirect::route('practicum.modules', ['class_id' => $assessment->practicum_class_id])
            ->with('status', "Assessment \"{$assessment->name}\" diperbarui.");
    }

    public function destroyAssessment(Assessment $assessment): RedirectResponse
    {
        $classId = $assessment->practicum_class_id;
        $name = $assessment->name;
        $assessment->delete();

        return Redirect::route('practicum.modules', ['class_id' => $classId])
            ->with('status', "Assessment \"{$name}\" dihapus.");
    }

    public function copyStructure(Request $request, PracticumClass $practicumClass): RedirectResponse
    {
        $validated = $request->validate([
            'source_class_id' => ['required', 'integer', 'exists:practicum_classes,id', 'different:'.$practicumClass->id],
        ]);

        $source = PracticumClass::query()
            ->with(['modules', 'assessments'])
            ->findOrFail((int) $validated['source_class_id']);

        DB::transaction(function () use ($source, $practicumClass): void {
            $moduleMap = [];
            $baseModuleOrder = (int) $practicumClass->modules()->max('sort_order');

            foreach ($source->modules as $srcModule) {
                $baseModuleOrder++;
                $newModule = Module::query()->create([
                    'practicum_class_id' => $practicumClass->id,
                    'module_number' => $srcModule->module_number,
                    'name' => $srcModule->name,
                    'description' => $srcModule->description,
                    'scheduled_at' => $srcModule->scheduled_at,
                    'status' => $srcModule->status,
                    'sort_order' => $baseModuleOrder,
                ]);
                $moduleMap[$srcModule->id] = $newModule->id;
            }

            $baseAssessmentOrder = (int) $practicumClass->assessments()->max('sort_order');

            foreach ($source->assessments as $srcAssessment) {
                $baseAssessmentOrder++;
                Assessment::query()->create([
                    'practicum_class_id' => $practicumClass->id,
                    'module_id' => $srcAssessment->module_id ? ($moduleMap[$srcAssessment->module_id] ?? null) : null,
                    'name' => $srcAssessment->name,
                    'assessment_type' => $srcAssessment->assessment_type,
                    'max_score' => $srcAssessment->max_score,
                    'included_in_final' => $srcAssessment->included_in_final,
                    'is_required' => $srcAssessment->is_required,
                    'sort_order' => $baseAssessmentOrder,
                    'status' => $srcAssessment->status,
                    'description' => $srcAssessment->description,
                ]);
            }

            ActivityLog::record(
                action: 'practicum_structure.copied',
                description: "Struktur modul & penilaian disalin dari \"{$source->name}\" ke \"{$practicumClass->name}\".",
                entityType: 'practicum_class',
                entityId: $practicumClass->id,
            );
        });

        return Redirect::route('practicum.modules', ['class_id' => $practicumClass->id])
            ->with('status', "Struktur modul & assessment berhasil disalin dari \"{$source->name}\".");
    }
}

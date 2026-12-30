<?php

namespace App\Http\Controllers\Practicum;

use App\Http\Controllers\Controller;
use App\Models\GradeChangeLog;
use App\Models\PracticumClass;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScoreController extends Controller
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
            ? PracticumClass::query()->with(['subject.period'])->find($selectedClassId)
            : null;

        $recentLogs = $selectedClass
            ? GradeChangeLog::query()
                ->whereHas('assessmentScore.enrollment', fn ($q) => $q->where('practicum_class_id', $selectedClass->id))
                ->with(['assessmentScore.enrollment.practicant', 'assessmentScore.assessment'])
                ->orderByDesc('changed_at')
                ->orderByDesc('id')
                ->limit(15)
                ->get()
            : collect();

        return view('practicum.scores.index', [
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'recentLogs' => $recentLogs,
        ]);
    }
}

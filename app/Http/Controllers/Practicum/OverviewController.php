<?php

namespace App\Http\Controllers\Practicum;

use App\Http\Controllers\Controller;
use App\Services\Practicum\PracticumOverviewService;
use Illuminate\View\View;

class OverviewController extends Controller
{
    public function __invoke(PracticumOverviewService $overviewService): View
    {
        $summary = $overviewService->summary();

        return view('practicum.overview', [
            'summary' => $summary,
        ]);
    }
}

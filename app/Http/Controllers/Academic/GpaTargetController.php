<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class GpaTargetController extends Controller
{
    public function index(): View
    {
        return view('academic.gpa-target', [
            'savedTargetGpa' => (float) AppSetting::getValue('academic_target_gpa', 3.50),
        ]);
    }

    public function saveTarget(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'target_gpa' => ['required', 'numeric', 'min:0', 'max:4'],
        ]);

        AppSetting::setValue('academic_target_gpa', number_format((float) $validated['target_gpa'], 2, '.', ''), 'float');

        ActivityLog::record(
            action: 'academic_target_gpa.updated',
            description: 'Target IPK diperbarui menjadi '.number_format((float) $validated['target_gpa'], 2).'.',
            entityType: 'app_settings',
        );

        return Redirect::route('academic.gpa-target')->with('status', 'Target IPK berhasil disimpan.');
    }
}

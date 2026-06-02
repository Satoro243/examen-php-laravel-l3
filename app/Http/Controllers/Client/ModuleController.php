<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\TrainingModule;

class ModuleController extends Controller
{
    public function show(TrainingModule $module)
    {
        abort_unless($module->status === 'published', 404);

        $enrollment = Enrollment::where('user_id', auth()->id())
            ->where('training_module_id', $module->id)
            ->first();

        $module->load(['lessons', 'quiz']);

        return view('client.module-show', compact('module', 'enrollment'));
    }

    public function updateProgress(TrainingModule $module)
    {
        $enrollment = Enrollment::where('user_id', auth()->id())
            ->where('training_module_id', $module->id)
            ->firstOrFail();

        $totalLessons = $module->lessons()->count();
        $newProgress = min(100, $enrollment->progress_percent + ($totalLessons > 0 ? (int) (100 / $totalLessons) : 25));

        $enrollment->update([
            'progress_percent' => $newProgress,
            'status' => $newProgress >= 100 ? 'completed' : 'active',
        ]);

        return back()->with('success', 'Progression mise à jour ('.$newProgress.'%).');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrainingModuleRequest;
use App\Http\Requests\UpdateTrainingModuleRequest;
use App\Models\ActivityLog;
use App\Models\TrainingModule;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TrainingModuleController extends Controller
{
    public function index(Request $request)
    {
        $modules = TrainingModule::with('manager')
            ->filter($request->only(['search', 'category', 'status']))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $categories = TrainingModule::distinct()->pluck('category');

        return view('admin.modules.index', compact('modules', 'categories'));
    }

    public function create()
    {
        return view('admin.modules.create');
    }

    public function store(StoreTrainingModuleRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = Str::slug($data['title']).'-'.Str::random(4);
        $data['manager_id'] = auth()->id();

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('modules', 'public');
        }

        $module = TrainingModule::create($data);
        ActivityLog::record(auth()->id(), 'module_create', "Module créé : {$module->title}", $request->ip());

        return redirect()->route('admin.modules.index')->with('success', 'Module créé.');
    }

    public function edit(TrainingModule $module)
    {
        return view('admin.modules.edit', compact('module'));
    }

    public function update(UpdateTrainingModuleRequest $request, TrainingModule $module)
    {
        $data = $request->validated();

        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = $request->file('thumbnail')->store('modules', 'public');
        }

        $module->update($data);
        ActivityLog::record(auth()->id(), 'module_update', "Module modifié : {$module->title}", $request->ip());

        return redirect()->route('admin.modules.index')->with('success', 'Module mis à jour.');
    }

    public function destroy(TrainingModule $module)
    {
        ActivityLog::record(auth()->id(), 'module_delete', "Module supprimé : {$module->title}", request()->ip());
        $module->delete();

        return redirect()->route('admin.modules.index')->with('success', 'Module supprimé.');
    }
}

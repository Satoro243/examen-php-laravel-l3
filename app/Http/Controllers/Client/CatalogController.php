<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\TrainingModule;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $modules = TrainingModule::published()
            ->filter($request->only(['search', 'category']))
            ->latest()
            ->paginate(9)
            ->withQueryString();

        $categories = TrainingModule::published()->distinct()->pluck('category');
        $enrolledIds = Enrollment::where('user_id', auth()->id())->pluck('training_module_id');

        return view('client.catalog', compact('modules', 'categories', 'enrolledIds'));
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Module;
use Illuminate\Http\JsonResponse;

class ModuleController extends Controller
{
    /**
     * List published curriculum modules with ordered lessons and vocabulary terms.
     */
    public function index(): JsonResponse
    {
        $modules = Module::query()
            ->where('is_published', true)
            ->orderBy('order_index')
            ->with(['lessons', 'terms'])
            ->get();

        return response()->json(['data' => $modules]);
    }

    /**
     * Show a single module with its lessons and terms.
     */
    public function show(Module $module): JsonResponse
    {
        $module->load(['lessons', 'terms']);

        return response()->json(['data' => $module]);
    }
}

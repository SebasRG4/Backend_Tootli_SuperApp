<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DynamicSection;
use App\Models\Item;
use App\Models\Module;
use Illuminate\Http\Request;
use Brian2694\Toastr\Facades\Toastr;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;


class DynamicSectionController extends Controller
{
    public function index()
    {
        $sections = DynamicSection::with('module')->withCount('items')->latest()->paginate(15);
        return view('admin-views.dynamic-section.index', compact('sections'));
    }

    public function create()
    {
        $current_module_id = config('module.current_module_id');
        $items = Item::where('module_id', $current_module_id)->where('status', 1)->select('id', 'name')->orderBy('name')->get();
        $modules = Module::get();
        return view('admin-views.dynamic-section.create', compact('items', 'modules'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'subtitle' => 'nullable|string|max:255',
            'image' => 'nullable|image|max:2048',
            'module_id' => 'required|integer|exists:modules,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'priority' => 'required|integer|min:0',
            'is_active' => 'nullable|boolean',
            'items' => 'required|array|min:1',
            'items.*' => 'integer|exists:items,id',
        ]);

        $data = $request->except('_token', 'items');
        $data = $request->except('_token', 'items', 'image');
        $data['is_active'] = $request->has('is_active') ? 1 : 0;

        if ($request->hasFile('image')) {
            $imageName = \App\CentralLogics\Helpers::upload('dynamic_section', 'png', $request->file('image'));
            $data['image_url'] = $imageName;
        }
    

        $section = DynamicSection::create($data);
        $section->items()->attach($request->input('items'));

        Toastr::success('Sección dinámica creada con éxito.');
        return redirect()->route('admin.dynamic-section.index');
    }

    public function edit(DynamicSection $dynamicSection)
    {
        $items = Item::where('module_id', $dynamicSection->module_id)->where('status', 1)->select('id', 'name')->orderBy('name')->get();
        $modules = Module::get();
        $dynamicSection->load('items');
        return view('admin-views.dynamic-section.edit', compact('dynamicSection', 'items', 'modules'));
    }

    public function update(Request $request, DynamicSection $dynamicSection)
{
    $request->validate([
        'title' => 'required|string|max:255',
        'image' => 'nullable|image|max:2048',
        'module_id' => 'required|integer|exists:modules,id',
        'start_date' => 'required|date',
        'end_date' => 'required|date|after_or_equal:start_date',
        'priority' => 'required|integer|min:0',
        'is_active' => 'nullable|boolean',
        'items' => 'required|array|min:1',
        'items.*' => 'integer|exists:items,id',
    ]);

    $data = $request->except('_token', '_method', 'items', 'image');
    $data['is_active'] = $request->has('is_active') ? 1 : 0;

    // Lógica para actualizar la imagen
    if ($request->hasFile('image')) {
        // Elimina la imagen anterior si existe
        if ($dynamicSection->image_url) {
            // ==========================================================
            // ESTA ES LA LÍNEA CORREGIDA
            // ==========================================================
            if (Storage::disk('public')->exists('dynamic_section/' . $dynamicSection->image_url)) {
                Storage::disk('public')->delete('dynamic_section/' . $dynamicSection->image_url);
            }
            // ==========================================================
        }
        // Sube la nueva imagen usando el helper que sí existe
        $imageName = \App\CentralLogics\Helpers::upload('dynamic_section', 'png', $request->file('image'));
        $data['image_url'] = $imageName;
    }
    
    $dynamicSection->update($data);
    $dynamicSection->items()->sync($request->input('items'));

    Toastr::success('Sección dinámica actualizada con éxito.');
    return redirect()->route('admin.dynamic-section.index');
}

    public function destroy(DynamicSection $dynamicSection)
    {
        $dynamicSection->items()->detach();
        $dynamicSection->delete();

        Toastr::success('Sección dinámica eliminada con éxito.');
        return back();
    }
}
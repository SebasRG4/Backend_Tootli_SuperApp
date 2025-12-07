<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TagDineoutRequest;
use App\Models\TagDineout;
use Illuminate\Http\Request;

class TagDineoutController extends Controller
{
    public function index()
    {
        $tags = TagDineout::orderBy('name')->paginate(50);
        return view('admin.tags.index', compact('tags'));
    }

    public function create()
    {
        return view('admin.tags.create');
    }

    public function store(TagDineoutRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = \Illuminate\Support\Str::slug($data['slug'] ?? $data['name']);
        $tag = TagDineout::firstOrCreate(['slug' => $data['slug']], $data);
        return redirect()->route('admin.tags.index')->with('success', 'Tag creado.');
    }

    public function edit(TagDineout $tag)
    {
        return view('admin.tags.edit', compact('tag'));
    }

    public function update(TagDineoutRequest $request, TagDineout $tag)
    {
        $data = $request->validated();
        $data['slug'] = \Illuminate\Support\Str::slug($data['slug'] ?? $data['name']);
        $tag->update($data);
        return redirect()->route('admin.tags.index')->with('success', 'Tag actualizado.');
    }

    public function destroy(TagDineout $tag)
    {
        // Si quieres prevenir eliminación cuando existan pivots, revisa antes:
        if ($tag->stores()->exists()) {
            return redirect()->route('admin.tags.index')->with('error', 'El tag está asociado a tiendas. Desasócielo primero.');
        }
        $tag->delete();
        return redirect()->route('admin.tags.index')->with('success', 'Tag eliminado.');
    }
}
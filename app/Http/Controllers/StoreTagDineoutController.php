<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Models\TagDineout;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StoreTagDineoutController extends Controller
{
    // Listar tags de un store
    public function index($storeId)
    {
        $store = Store::with(['tagsDineout'])->findOrFail($storeId);
        return response()->json($store->tagsDineout);
    }

    // Asociar un tag (por tag_id o tag_name). Crea tag si no existe.
    public function attach(Request $request, $storeId)
    {
        $request->validate([
            'tag_id' => 'nullable|integer|exists:tags_dineout,id',
            'tag_name' => 'nullable|string',
            'category' => 'nullable|string',
            'weight' => 'nullable|integer',
            'is_primary' => 'nullable|boolean',
            'source' => 'nullable|in:manual,auto',
            'confidence' => 'nullable|numeric|min:0|max:1',
        ]);

        $store = Store::findOrFail($storeId);

        if ($request->tag_id) {
            $tag = TagDineout::findOrFail($request->tag_id);
        } else {
            $name = trim($request->tag_name ?? '');
            if ($name === '') {
                return response()->json(['message' => 'tag_id or tag_name required'], 422);
            }
            $slug = Str::slug($name);
            $tag = TagDineout::firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'category' => $request->category ?? null]
            );
        }

        $store->tagsDineout()->syncWithoutDetaching([
            $tag->id => [
                'added_by' => $request->user()->id ?? null,
                'weight' => $request->weight ?? 0,
                'is_primary' => $request->is_primary ?? false,
                'source' => $request->source ?? 'manual',
                'confidence' => $request->confidence ?? null,
            ]
        ]);

        return response()->json(['message' => 'Tag dineout asociado', 'tag' => $tag]);
    }

    // Desasociar
    public function detach(Request $request, $storeId, $tagId)
    {
        $store = Store::findOrFail($storeId);
        $store->tagsDineout()->detach($tagId);
        return response()->json(['message' => 'Tag dineout removido']);
    }
}
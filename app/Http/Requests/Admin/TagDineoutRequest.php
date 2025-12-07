<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TagDineoutRequest extends FormRequest
{
    public function authorize()
    {
        // Ajusta según política/permiso
        return $this->user('admin') !== null;
    }

    public function rules()
    {
        $tagId = $this->route('tag') ? $this->route('tag')->id : null;

        return [
            'name' => ['required','string','max:191'],
            'slug' => ['nullable','string','max:191','regex:/^[a-z0-9\-]+$/','unique:tags_dineout,slug' . ($tagId ? ",$tagId" : '')],
            'category' => ['nullable','string','max:50'],
            'description' => ['nullable','string']
        ];
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DynamicSection extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'title',
        'subtitle',
        'image_url',
        'start_date',
        'end_date',
        'is_active',
        'priority',
        'module_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Define la relación "muchos a muchos" con los productos (Items).
     */
    public function items(): BelongsToMany
    {
        // Asumiendo que tu modelo de producto se llama 'Item'
        // y la tabla pivote es 'dynamic_section_products'
        return $this->belongsToMany(Item::class, 'dynamic_section_products', 'dynamic_section_id', 'item_id');
    }

    public function module()
    {
        // Una sección dinámica pertenece a un módulo.
        return $this->belongsTo(Module::class, 'module_id');
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class TagDineout extends Model
{
    protected $table = 'tags_dineout';

    protected $fillable = [
        'name',
        'slug',
        'category',
        'description',
        'canonical_tag_id',
    ];

    protected static function booted()
    {
        static::creating(function ($tag) {
            if (empty($tag->slug) && !empty($tag->name)) {
                $tag->slug = Str::slug($tag->name);
            }
        });

        static::updating(function ($tag) {
            if (empty($tag->slug) && !empty($tag->name)) {
                $tag->slug = Str::slug($tag->name);
            }
        });
    }

    // Relación many-to-many con stores través de store_tag_dineout
    public function stores()
    {
        return $this->belongsToMany(Store::class, 'store_tag_dineout', 'tag_id', 'store_id')
                    ->withPivot(['added_by','weight','is_primary','source','confidence','created_at','updated_at'])
                    ->withTimestamps();
    }

    public function canonical()
    {
        return $this->belongsTo(self::class, 'canonical_tag_id');
    }

    public function aliases()
    {
        return $this->hasMany(self::class, 'canonical_tag_id');
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str; // <--- ¡IMPORTANTE!

class DineoutPaymentApproval extends Model
{
    use HasFactory;

    protected $table = 'dineout_payment_approvals';

    protected $fillable = [
        'uuid',
        'user_id',
        'store_id',
        'amount',
        'status',
        'expires_at',
        'failure_reason', 
    ];

    protected $casts = [
        'amount' => 'float',
        'expires_at' => 'datetime',
    ];

    // CORRECCIÓN FINAL: Este bloque genera el UUID automáticamente
    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
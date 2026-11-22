<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessorSaving extends Model
{
    use HasFactory;

    protected $fillable = [
        'assessor_id',
        'year',
        'saved_amount',
        'used_amount',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'saved_amount' => 'decimal:2',
            'used_amount' => 'decimal:2',
        ];
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function getEndingBalanceAttribute(): float
    {
        return max(0, (float) $this->saved_amount - (float) $this->used_amount);
    }
}

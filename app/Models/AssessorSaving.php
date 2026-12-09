<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Model pencatatan saldo tabungan asesor per tahun (total simpanan dan pemakaian).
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

    // Menghitung sisa saldo akhir tabungan (simpanan dikurangi pemakaian).
    public function getEndingBalanceAttribute(): float
    {
        return max(0, (float) $this->saved_amount - (float) $this->used_amount);
    }
}

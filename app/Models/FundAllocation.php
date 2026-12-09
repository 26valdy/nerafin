<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Model pos alokasi dana (anggaran) tahunan beserta perhitungan realisasi dan sisa pagunya.
class FundAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'year',
        'name',
        'description',
        'budget_amount',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'budget_amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function getFormattedCodeAttribute(): string
    {
        return $this->code ?? sprintf('AL-%d-%03d', $this->year ?? date('Y'), $this->id);
    }

    // Menghitung total pengeluaran yang sudah disetujui (approved) pada alokasi ini.
    public function getSpentAmountAttribute(): float
    {
        return (float) $this->transactions()
            ->where('status', 'approved')
            ->where('type', 'Pengeluaran')
            ->sum('amount');
    }

    // Menghitung sisa pagu anggaran (minimal 0 agar tidak bernilai negatif).
    public function getRemainingAmountAttribute(): float
    {
        return max(0, (float) $this->budget_amount - $this->spent_amount);
    }

    // Menghitung persentase serapan anggaran (maksimal 100%).
    public function getPercentageUsedAttribute(): float
    {
        if ($this->budget_amount <= 0) {
            return 0.0;
        }
        return min(100.0, round(($this->spent_amount / (float) $this->budget_amount) * 100, 1));
    }
}

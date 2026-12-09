<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Model master data asesor beserta relasi tabungan dan transaksi terkait.
class Assessor extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'no_registration',
        'competency_field',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function savings(): HasMany
    {
        return $this->hasMany(AssessorSaving::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function getFormattedCodeAttribute(): string
    {
        return $this->code ?? sprintf('ASR-%03d', $this->id);
    }

    // Mengambil catatan tabungan asesor untuk tahun tertentu.
    public function savingForYear(int $year): ?AssessorSaving
    {
        return $this->savings()->where('year', $year)->first();
    }

    // Mengambil saldo akhir tabungan dari tahun terbaru yang tersedia.
    public function getBalanceAttribute(): float
    {
        $saving = $this->savings()->orderByDesc('year')->first();
        return $saving ? (float) $saving->ending_balance : 0.0;
    }
}

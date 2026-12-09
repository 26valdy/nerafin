<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Model kategori transaksi keuangan (Penerimaan / Pengeluaran).
class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'type',
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // Relasi ke daftar transaksi yang memakai kategori ini.
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    // Mengembalikan kode kategori (atau format default KAT-XXX jika kode kosong).
    public function getFormattedCodeAttribute(): string
    {
        return $this->code ?? sprintf('KAT-%03d', $this->id);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

// Model pencatatan saldo awal kas untuk setiap tahun buku.
class OpeningBalance extends Model
{
    use HasFactory;

    protected $fillable = [
        'year',
        'date',
        'amount',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'date' => 'date',
            'amount' => 'decimal:2',
        ];
    }
}

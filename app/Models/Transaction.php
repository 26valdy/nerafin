<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Model transaksi keuangan utama yang mencakup penerimaan, pengeluaran, bukti, dan status persetujuan.
class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_code',
        'transaction_date',
        'type',
        'description',
        'amount',
        'category_id',
        'fund_allocation_id',
        'assessor_id',
        'assessor_saving_id',
        'saving_used_amount',
        'proof_document',
        'status',
        'rejection_note',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'amount' => 'decimal:2',
            'saving_used_amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    // Hook model: otomatis membuat kode transaksi unik (TRX-YYMMDD-XXX) saat data baru dibuat.
    protected static function booted(): void
    {
        static::creating(function (Transaction $transaction) {
            if (empty($transaction->transaction_code)) {
                $datePart = $transaction->transaction_date
                    ? date('ymd', strtotime((string) $transaction->transaction_date))
                    : date('ymd');
                $countToday = static::whereDate('created_at', now()->toDateString())->count() + 1;
                $transaction->transaction_code = sprintf('TRX-%s-%03d', $datePart, $countToday);
            }
        });
    }

    // Relasi ke entitas pendukung (kategori, alokasi dana, asesor, tabungan, pembuat, dan penyetuju).
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function fundAllocation(): BelongsTo
    {
        return $this->belongsTo(FundAllocation::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(Assessor::class);
    }

    public function assessorSaving(): BelongsTo
    {
        return $this->belongsTo(AssessorSaving::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Helper pengecekan status persetujuan transaksi.
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
}

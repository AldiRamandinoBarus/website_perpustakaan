<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fine extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_item_id',
        'member_id',
        'reason',
        'amount',
        'is_paid',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'is_paid' => 'boolean',
            'paid_at' => 'datetime',
        ];
    }

    public function loanItem(): BelongsTo
    {
        return $this->belongsTo(LoanItem::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'member_id');
    }

    public function getReasonLabelAttribute(): string
    {
        return match ($this->reason) {
            'late' => 'Keterlambatan',
            'damaged' => 'Buku Rusak',
            'lost' => 'Buku Hilang',
            default => ucfirst($this->reason),
        };
    }
}

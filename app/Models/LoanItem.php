<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LoanItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_id',
        'copy_id',
        'returned_at',
        'return_condition',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'returned_at' => 'datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function copy(): BelongsTo
    {
        return $this->belongsTo(BookCopy::class, 'copy_id')->withTrashed();
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }

    public function getDaysOverdueAttribute(): int
    {
        if (! $this->loan || ! $this->loan->due_date) {
            return 0;
        }

        $compareTime = $this->returned_at ?? now();
        if ($compareTime->lte($this->loan->due_date)) {
            return 0;
        }

        $secondsLate = $this->loan->due_date->diffInSeconds($compareTime);

        return (int) ceil($secondsLate / 86400);
    }
}

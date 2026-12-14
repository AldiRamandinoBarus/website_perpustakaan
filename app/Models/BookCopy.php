<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookCopy extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'book_id',
        'barcode',
        'condition',
        'status',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class)->withTrashed();
    }

    public function loanItems(): HasMany
    {
        return $this->hasMany(LoanItem::class, 'copy_id');
    }

    public function activeLoanItem(): HasOne
    {
        return $this->hasOne(LoanItem::class, 'copy_id')
            ->whereIn('status', ['borrowed', 'overdue'])
            ->latestOfMany();
    }
}

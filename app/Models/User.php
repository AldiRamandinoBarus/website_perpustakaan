<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'member_code',
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isMember(): bool
    {
        return $this->role === 'member';
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class, 'member_id');
    }

    public function managedLoans(): HasMany
    {
        return $this->hasMany(Loan::class, 'admin_id');
    }

    public function loanItems(): HasManyThrough
    {
        return $this->hasManyThrough(LoanItem::class, Loan::class, 'member_id', 'loan_id');
    }

    public function activeLoanItems(): HasManyThrough
    {
        return $this->loanItems()->whereIn('loan_items.status', ['borrowed', 'overdue']);
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class, 'member_id');
    }

    public function unpaidFines(): HasMany
    {
        return $this->fines()->where('is_paid', false);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class, 'member_id');
    }

    public function activeReservations(): HasMany
    {
        return $this->reservations()->whereIn('status', ['waiting', 'ready']);
    }
}

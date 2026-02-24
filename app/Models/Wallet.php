<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    protected $fillable = [
        'user_id',
        'currency',
        'balance',
        'hold_balance',
    ];

    protected $casts = [
        'balance'      => 'decimal:8',
        'hold_balance' => 'decimal:8',
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function getAvailableBalanceAttribute(): string
    {
        return bcsub($this->balance, $this->hold_balance, 8);
    }
}



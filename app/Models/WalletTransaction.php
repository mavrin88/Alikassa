<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    protected $fillable = [
        'wallet_id',
        'direction',
        'amount',
        'status',
        'external_id',
        'reason',
        'meta',
    ];

    protected $casts = [
        'amount' => 'decimal:8',
        'meta'   => 'array',
    ];

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }
}



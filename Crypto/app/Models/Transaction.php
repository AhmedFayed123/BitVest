<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'wallet_id', 'transaction_type', 'amount', 'currency', 'status',
        'unit_price', 'quote_amount', 'quote_currency', 'fee_amount'
    ];

    protected $casts = [
        'amount' => 'decimal:8',
        'unit_price' => 'decimal:8',
        'quote_amount' => 'decimal:8',
        'fee_amount' => 'decimal:8',
    ];

    // A transaction belongs to one wallet
    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }
}

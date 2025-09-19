<?php
// ARQUIVO: app/Models/Transaction.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'reference_id',
        'user_id',
        'pagseguro_order_id',
        'payment_method',
        'status',
        'amount',
        'customer_data',
        'api_response',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

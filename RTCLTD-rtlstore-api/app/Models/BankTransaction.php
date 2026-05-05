<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankTransaction extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'company_id',
        'external_id',
        'transaction_reference',
        'payment_type',
        'customer_id',
        'bank_id',
        'amount',
        'currency',
        'description',
        'transaction_date',
        'status',
        'raw_data'
    ];
    
    protected $casts = [
        'transaction_date' => 'datetime',
        'raw_data' => 'array',
        'amount' => 'decimal:2'
    ];
    
    public function company()
    {
        return $this->belongsTo(Company::class);
    }
    
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
    
    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }
}
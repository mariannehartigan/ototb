<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// A transaction imported from a bank's download file, for Reconcile
// Expense's "To reconcile" list.
class BankTransaction extends Model
{
    protected $fillable = ['account_id', 'bank_account', 'date', 'description', 'amount', 'fingerprint', 'skipped', 'receipt_id'];

    protected $casts = ['date' => 'date', 'amount' => 'float', 'skipped' => 'boolean'];
}

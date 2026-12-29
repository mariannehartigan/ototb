<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Which of the account's bank and credit card accounts an account in a bank's
// download file is (e.g. "Chequing 0567" is Chequing).
class BankAccountLink extends Model
{
    protected $fillable = ['account_id', 'bank_account', 'debit_credit_account_id'];
}

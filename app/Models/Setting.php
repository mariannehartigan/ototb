<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Setting extends Model
{
    protected $fillable = ['tithe', 'tithe_all_incomes', 'split_expenses', 'split_expenses_minimum', 'weekly_budget_name', 'weekly_budget_account', 'show_mortgage', 'balance_order', 'show_minimum_payment', 'account_id'];

    // Tithe (from all incomes), split expenses and the Mortgage tab are on by
    // default for a new account.
    protected $attributes = [
        'tithe' => true,
        'tithe_all_incomes' => true,
        'split_expenses' => true,
        'show_mortgage' => true,
    ];

    protected $casts = [
        'tithe' => 'boolean',
        'tithe_all_incomes' => 'boolean',
        'balance_order' => 'array',
        'split_expenses' => 'boolean',
        'show_mortgage' => 'boolean',
        'show_minimum_payment' => 'boolean',
    ];

    public function settingChanges(): HasMany {
        return $this->hasMany(\App\Models\SettingChange::class);
    }
}

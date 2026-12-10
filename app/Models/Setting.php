<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Setting extends Model
{
    protected $fillable = ['tithe', 'split_expenses', 'split_expenses_minimum', 'show_mortgage', 'account_id'];

    // Tithe, split expenses and the Mortgage tab are on by default.
    protected $attributes = [
        'tithe' => true,
        'split_expenses' => true,
        'show_mortgage' => true,
    ];

    protected $casts = [
        'tithe' => 'boolean',
        'split_expenses' => 'boolean',
        'show_mortgage' => 'boolean',
    ];

    public function settingChanges(): HasMany {
        return $this->hasMany(\App\Models\SettingChange::class);
    }
}

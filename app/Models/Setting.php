<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Setting extends Model
{
    protected $fillable = ['tithe', 'split_expenses', 'split_expenses_minimum', 'account_id'];

    // Tithe and split expenses are on by default.
    protected $attributes = [
        'tithe' => true,
        'split_expenses' => true,
    ];

    protected $casts = [
        'tithe' => 'boolean',
        'split_expenses' => 'boolean',
    ];

    public function settingChanges(): HasMany {
        return $this->hasMany(\App\Models\SettingChange::class);
    }
}

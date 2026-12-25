<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SettingChange extends Model
{
    protected $fillable = ['tithe', 'use_budget', 'budget_day_of_week', 'save_for_five_budget_months', 'budget_type'];

    protected $casts = ['tithe' => 'boolean', 'use_budget' => 'boolean', 'save_for_five_budget_months' => 'boolean'];    

    public function setting(): BelongsTo {
        return $this->belongsTo(\App\Models\Setting::class);
    }
}
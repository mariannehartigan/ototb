<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Income extends Model
{
    protected $fillable = ['date', 'description', 'amount', 'remaining', 'received', 'tithe', 'planned_income_id', 'user_id'];

    protected $casts = [
        'date' => 'date',
        'tithe' => 'boolean',
    ];

    public function plannedIncome() {
        return $this->belongsTo(\App\Models\PlannedIncome::class);
    }

    public function expenses(): HasMany {
        return $this->hasMany(\App\Models\Expense::class);
    } 

}

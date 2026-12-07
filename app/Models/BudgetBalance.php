<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetBalance extends Model
{
    protected $fillable = ['planned_budget_id', 'description', 'amount', 'date', 'account_id'];

    protected $attributes = [
        'amount' => 0,
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
    ];

    public function plannedBudget(): BelongsTo {
        return $this->belongsTo(\App\Models\PlannedBudget::class);
    }
}

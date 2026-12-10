<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlannedExpense extends Model
{
    // amount_owing, interest_rate and amortization_years are only filled in
    // for bills marked is_mortgage (from the Mortgage tab). A mortgage's
    // amortization date is its end_date.
    protected $fillable = [
        'description', 'start_date', 'end_date', 'tithe', 'is_mortgage', 'notes', 'account_id',
        'amount_owing', 'interest_rate', 'amortization_years',
    ];

    protected $casts = ['tithe' => 'boolean', 'is_mortgage' => 'boolean'];

    public function plannedExpenseDetails(): HasMany {
        return $this->hasMany(\App\Models\PlannedExpenseDetail::class)
            ->orderBy('day_due_for_monthly');
    }

    public function expenses() {
        return $this->hasMany(Expense::class);
    }

    public function plannedIncome(): BelongsTo {
        return $this->belongsTo(\App\Models\PlannedIncome::class);
    }
}

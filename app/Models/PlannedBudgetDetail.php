<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlannedBudgetDetail extends Model
{
    // (These match the planned_budget_details columns. The tithe is on the
    // budget item itself.)
    protected $fillable = ['planned_budget_id', 'planned_income_id', 'frequency', 'amount', 'account_taken_from', 'day_of_week_for_weekly', 'day_for_monthly', 'date_for_biweekly_quarterly_yearly_onetime', 'last_date_before_change', 'first_date_of_change'];

    public function plannedBudget(): BelongsTo {
        return $this->belongsTo(\App\Models\PlannedBudget::class);
    }

    public function expenses() {
        return $this->hasMany(Expense::class);
    }
}

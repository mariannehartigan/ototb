<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    protected $fillable = ['month_year', 'description', 'tithe', 'automatically_generated_tithe', 'amount', 'date', 'frequency', 'manual_or_automatic', 'account_taken_from', 'notes', 'paid', 'income_id', 'planned_expense_id', 'planned_budget_id', 'planned_budget_detail_id', 'is_weekly_budget', 'split_group', 'account_id'];
    
    public function plannedExpense() {
        return $this->belongsTo(PlannedExpense::class);
    }

    public function income(): BelongsTo {
        return $this->belongsTo(\App\Models\Income::class);
    }
}

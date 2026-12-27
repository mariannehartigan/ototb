<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges;

    public function changeLogSection(): string { return 'Plan'; }
    public function changeLogItem(): string { return trim($this->description . ' (' . \App\Support\ChangeRecorder::date($this->date) . ')'); }

    protected $fillable = ['month_year', 'description', 'tithe', 'automatically_generated_tithe', 'tithe_part', 'from_five_week_savings', 'amount', 'date', 'frequency', 'manual_or_automatic', 'account_taken_from', 'notes', 'paid', 'income_id', 'planned_expense_id', 'planned_budget_id', 'planned_budget_detail_id', 'is_weekly_budget', 'weekly_budget_id', 'split_group', 'added_by_hand', 'position', 'still_to_come_position', 'account_id'];

    // (true/false, so the Plan tab's Paid box shows it ticked)
    protected $casts = ['paid' => 'boolean', 'added_by_hand' => 'boolean'];
    
    public function plannedExpense() {
        return $this->belongsTo(PlannedExpense::class);
    }

    public function income(): BelongsTo {
        return $this->belongsTo(\App\Models\Income::class);
    }
}

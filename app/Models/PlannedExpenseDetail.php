<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlannedExpenseDetail extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges { changeLogDiff as defaultChangeLogDiff; }

    // A new details row for an existing expense is a change from the row before it.
    public function changeLogAction(string $action): string { return $this->changeLogActionForDetails($action, 'planned_expense_id'); }
    public function changeLogDiff(string $action): array
    {
        return ($action === 'added' ? $this->changeLogDiffFromPrevious('planned_expense_id') : null) ?? $this->defaultChangeLogDiff($action);
    }

    public function changeLogSection(): string { return $this->plannedExpense?->is_mortgage ? 'Mortgage' : 'Bills'; }
    public function changeLogItem(): string { return (string) ($this->plannedExpense?->description ?? ''); }

    protected $fillable = ['planned_expense_id', 'planned_income_id', 'frequency', 'amount', 'account_taken_from', 'fixed_or_variable', 'manual_or_automatic', 'is_five_budget_month_savings', 'day_of_week_for_weekly_biweekly', 'day_due_for_monthly', 'due_date_for_biweekly_quarterly_yearly_onetime', 'effective_date', 'one_time', 'revert_of_detail_id'];

    protected $casts = ['one_time' => 'boolean'];

    public function plannedExpense(): BelongsTo {
        return $this->belongsTo(\App\Models\PlannedExpense::class);
    }
}

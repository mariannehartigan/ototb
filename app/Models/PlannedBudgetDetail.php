<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlannedBudgetDetail extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges { changeLogDiff as defaultChangeLogDiff; }

    // A new details row for an existing budget is a change from the row before it.
    public function changeLogAction(string $action): string { return $this->changeLogActionForDetails($action, 'planned_budget_id'); }
    public function changeLogDiff(string $action): array
    {
        return ($action === 'added' ? $this->changeLogDiffFromPrevious('planned_budget_id') : null) ?? $this->defaultChangeLogDiff($action);
    }

    public function changeLogSection(): string { return 'Budget'; }
    public function changeLogItem(): string { return (string) ($this->plannedBudget?->description ?? ''); }

    // (These match the planned_budget_details columns. The tithe is on the
    // budget item itself.)
    protected $fillable = ['planned_budget_id', 'planned_income_id', 'frequency', 'amount', 'account_taken_from', 'day_of_week_for_weekly', 'day_for_monthly', 'date_for_biweekly_quarterly_yearly_onetime', 'last_date_before_change', 'first_date_of_change', 'one_time', 'revert_of_detail_id'];

    protected $casts = ['one_time' => 'boolean'];

    public function plannedBudget(): BelongsTo {
        return $this->belongsTo(\App\Models\PlannedBudget::class);
    }

    public function expenses() {
        return $this->hasMany(Expense::class);
    }
}

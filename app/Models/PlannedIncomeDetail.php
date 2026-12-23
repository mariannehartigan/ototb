<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlannedIncomeDetail extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges { changeLogDiff as defaultChangeLogDiff; }

    // A new details row for an existing income is a change from the row before it.
    public function changeLogAction(string $action): string { return $this->changeLogActionForDetails($action, 'planned_income_id'); }
    public function changeLogDiff(string $action): array
    {
        return ($action === 'added' ? $this->changeLogDiffFromPrevious('planned_income_id') : null) ?? $this->defaultChangeLogDiff($action);
    }

    public function changeLogSection(): string { return 'Income'; }
    public function changeLogItem(): string { return (string) ($this->plannedIncome?->description ?? ''); }
    public function changeLogIgnored(): array { return ['planned_income_id']; }

    protected $fillable = ['planned_income_id', 'amount', 'frequency', 'day_of_week_for_weekly', 'day_deposited_for_monthly', 'deposit_date_for_biweekly_quarterly_yearly_onetime', 'effective_date', 'tithe', 'assign_no_expenses_except_tithe', 'notes', 'one_time', 'revert_of_detail_id'];

    protected $casts = [
        'tithe' => 'boolean',
        'assign_no_expenses_except_tithe' => 'boolean',
        'one_time' => 'boolean',
    ];

    public function plannedIncome(): BelongsTo {
        return $this->belongsTo(\App\Models\PlannedIncome::class);
    }
}

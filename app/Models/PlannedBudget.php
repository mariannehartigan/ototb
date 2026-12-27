<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlannedBudget extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges;

    public function changeLogSection(): string { return 'Budget'; }

    protected $fillable = ['description', 'weekly_budget_id', 'end_date', 'is_five_budget_month_savings', 'budget_position', 'tithe', 'notes', 'account_id'];

    protected $casts = ['tithe' => 'boolean',];

    protected static function booted(): void
    {
        // Every planned budget gets a budget balance with the same description.
        static::created(function (PlannedBudget $plannedBudget) {
            BudgetBalance::create([
                'planned_budget_id' => $plannedBudget->id,
                'description' => $plannedBudget->description,
                'account_id' => $plannedBudget->account_id,
            ]);
        });

        static::updated(function (PlannedBudget $plannedBudget) {
            if ($plannedBudget->wasChanged('description')) {
                rowByRow($plannedBudget->budgetBalances(), ['description' => $plannedBudget->description]);
            }
        });
    }

    // Every amount change adds an entry, so there can be many.
    public function budgetBalances(): HasMany {
        return $this->hasMany(\App\Models\BudgetBalance::class);
    }

    // For a weekly item: which weekly budget it's in (null: the first one, on
    // the settings).
    public function weeklyBudget(): BelongsTo {
        return $this->belongsTo(\App\Models\WeeklyBudget::class);
    }

    public function plannedBudgetDetails(): HasMany {
        return $this->hasMany(\App\Models\PlannedBudgetDetail::class);
    }

    public function budgets() {
        return $this->hasMany(\App\Models\Budget::class);
    }

    public function plannedIncome(): BelongsTo {
        return $this->belongsTo(\App\Models\PlannedIncome::class);
    }
}

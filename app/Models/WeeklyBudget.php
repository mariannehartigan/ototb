<?php

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// An extra weekly budget (the first one is on the settings): a name, the
// day of the week it's available and the account it's taken from. Its items are the weekly budget items
// (planned_budgets) with its weekly_budget_id.
class WeeklyBudget extends Model
{
    // Changes show on the Change Log tab.
    use LogsChanges;

    public const DEFAULT_NAME = 'Weekly Budget';

    // "Save for 5-Friday months": what's put aside each week, as a share of
    // the weekly budget. A month has 365.2425 / 7 / 12 = 4.348125 weeks, so
    // 0.348125 of a week more than the 4 budgets; each of the 4 saves a
    // quarter of that: 0.08703125. (The Budget tab uses the same:
    // WeeklyBudgetGroup.vue.)
    public const FIVE_WEEK_SAVINGS_FACTOR = ((365.2425 / (7 * 12)) - 4) / 4;

    // The line's name, e.g. "5-Friday".
    public static function fiveWeekSavingsName(?string $dayOfWeek): string
    {
        return '5-' . ($dayOfWeek ?: 'week');
    }

    protected $fillable = ['name', 'day_of_week', 'account_taken_from', 'save_for_five_budget_months', 'account_id'];

    protected $casts = ['save_for_five_budget_months' => 'boolean'];

    public function changeLogSection(): string { return 'Budget'; }

    public function changeLogItem(): string
    {
        return $this->displayName();
    }

    // The name, or "Weekly Budget" if it hasn't got one.
    public function displayName(): string
    {
        return $this->name ?: self::DEFAULT_NAME;
    }

    // The name for a weekly budget left without one: "Weekly Budget" if no
    // other weekly budget of the account is called that, else "Weekly
    // Budget 2", "Weekly Budget 3", ... (the first one not taken).
    public static function nextDefaultName(int $accountId, ?int $exceptId = null): string
    {
        $firstName = Setting::where('account_id', $accountId)->value('weekly_budget_name') ?: self::DEFAULT_NAME;

        $taken = self::where('account_id', $accountId)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->get()
            ->map(fn ($weeklyBudget) => mb_strtolower($weeklyBudget->displayName()))
            ->push(mb_strtolower($firstName));

        $name = self::DEFAULT_NAME;
        for ($number = 2; $taken->contains(mb_strtolower($name)); $number++) {
            $name = self::DEFAULT_NAME . ' ' . $number;
        }

        return $name;
    }

    public function plannedBudgets(): HasMany {
        return $this->hasMany(PlannedBudget::class);
    }
}

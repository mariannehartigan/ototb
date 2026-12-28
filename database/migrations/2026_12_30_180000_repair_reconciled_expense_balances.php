<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Reconciling an expense against a balance that isn't a plain budget
     * item (a line typed into the Plan tab's Balances, Tithe, a weekly
     * budget...) made its change a balance of its own, with none of what
     * ties it to the one it was taken off. It goes back with that one: of
     * the balances of that name made before it in the same account, the one
     * it was worked out from (the latest date, then the last made, as the
     * expense chose it).
     */
    public function up(): void
    {
        $kind = ['planned_budget_id', 'is_five_week_savings', 'is_weekly_budget_tally', 'weekly_budget_id',
            'is_tithe', 'is_month_surplus', 'is_plan_only', 'plan_only_group'];

        $strays = DB::table('budget_balances')
            ->whereIn('source', ['Reconciled expense', 'Added Receipt'])
            ->whereNull('planned_budget_id')
            ->where('is_five_week_savings', false)->where('is_weekly_budget_tally', false)
            ->where('is_tithe', false)->where('is_month_surplus', false)->where('is_plan_only', false)
            ->orderBy('id')
            ->get();

        foreach ($strays as $stray) {
            $belongsTo = DB::table('budget_balances')
                ->where('account_id', $stray->account_id)
                ->where('description', $stray->description)
                ->where('id', '<', $stray->id)
                ->where(fn ($query) => $query->whereNotNull('planned_budget_id')
                    ->orWhere('is_five_week_savings', true)->orWhere('is_weekly_budget_tally', true)
                    ->orWhere('is_tithe', true)->orWhere('is_month_surplus', true)->orWhere('is_plan_only', true))
                // (No date counts as the oldest: MySQL puts it last here.)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->first();

            if ($belongsTo) {
                DB::table('budget_balances')->where('id', $stray->id)
                    ->update(collect($kind)->mapWithKeys(fn ($column) => [$column => $belongsTo->$column])->all());
            }
        }
    }

    public function down(): void
    {
        // (Nothing to put back: they were never meant to be apart.)
    }
};

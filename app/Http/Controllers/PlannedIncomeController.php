<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\DebitCreditAccount;
use App\Models\PlannedIncome;
use App\Models\PlannedIncomeDetail;
use App\Models\Income;
use App\Models\Expense;
use App\Models\PlannedExpenseDetail;
use App\Models\PlannedBudgetDetail;
use Illuminate\Support\Facades\DB;

use Carbon\Carbon;
use App\Services\MakePlanService;
use App\Services\OneTimeChangeService;

class PlannedIncomeController extends Controller
{
    public function __construct(
        private MakePlanService $makePlanService,
        private OneTimeChangeService $oneTimeChangeService,
    ) {}

    public function store(Request $request)
    {
        if ($request->type === 'addFutureChangeToCurrentIncome') {

            // Use the existing PlannedIncome
            $plannedIncome = PlannedIncome::findOrFail($request->plannedIncomeId);
            abort_unless((int) $plannedIncome->account_id === activeAccountId(), 403);

            // A one-time change applies to one pay, then it goes back.
            $oneTime = $request->boolean('oneTime');

            if ($request->frequency === 'monthly') {

                foreach ($request->monthlyPays as $pay) {

                    PlannedIncomeDetail::create([
                        'planned_income_id' => $plannedIncome->id,
                        'amount' => $pay['amount'],
                        'frequency' => $request->frequency,
                        'day_of_week_for_weekly' => $request->dayOfWeekForWeeklyBiweekly,
                        'same_each_pay_for_monthly' => $request->sameEachPayForMonthly,
                        'day_deposited_for_monthly' => $pay['dayDepositedForMonthly'],
                        'effective_date' => $request->effectiveDate,
                        'tithe' => $request->tithe,
                        'one_time' => $oneTime,
                    ]);
                }

            } else {

                PlannedIncomeDetail::create([
                    'planned_income_id' => $plannedIncome->id,
                    'amount' => $request->amount,
                    'frequency' => $request->frequency,
                    'day_of_week_for_weekly' => $request->dayOfWeekForWeeklyBiweekly,
                    'deposit_date_for_biweekly_quarterly_yearly_onetime' =>
                        $request->depositDateForBiweeklyQuarterlyYearlyOnetime,
                    'tithe' => $request->tithe,
                    'effective_date' => $request->effectiveDate,
                    'one_time' => $oneTime,
                ]);
            }

            $this->oneTimeChangeService->refreshIncome($plannedIncome->id);

        } else {

            // NEW income — create a brand-new PlannedIncome

            // The form has no first-pay date, so a new income starts at the
            // beginning of this month unless dates are sent.
            $startDate = $request->startDate ?: now()->startOfMonth()->toDateString();
            // Deposited To: the account picked (none: the first bank account).
            $depositAccountId = $this->depositAccountId($request->depositAccountId);
            $effectiveDate = $request->effectiveDate ?: $startDate;
            if ($request->frequency === 'monthly') {

                foreach ($request->monthlyPays as $pay) {

                    $plannedIncome = PlannedIncome::create([
                        'description' => $request->description,
                        'start_date' => $startDate,
                        'end_date' => $request->endDate,
                        'notes' => $request->notes,
                        'debit_credit_account_id' => $depositAccountId,
                        'account_id' => activeAccountId(),
                    ]);

                    PlannedIncomeDetail::create([
                        'planned_income_id' => $plannedIncome->id,
                        'amount' => $pay['amount'],
                        'frequency' => $request->frequency,
                        'day_of_week_for_weekly' => $request->dayOfWeekForWeeklyBiweekly,
                        'same_each_pay_for_monthly' => $request->sameEachPayForMonthly,
                        'day_deposited_for_monthly' => $pay['dayDepositedForMonthly'],
                        'effective_date' => $effectiveDate,
                        'tithe' => $request->tithe,
                    ]);
                }

            } else {

                $plannedIncome = PlannedIncome::create([
                    'description' => $request->description,
                    'start_date' => $startDate,
                    'end_date' => $request->endDate,
                    'notes' => $request->notes,
                    'debit_credit_account_id' => $depositAccountId,
                    'account_id' => activeAccountId(),
                ]);

                PlannedIncomeDetail::create([
                    'planned_income_id' => $plannedIncome->id,
                    'amount' => $request->amount,
                    'frequency' => $request->frequency,
                    'day_of_week_for_weekly' => $request->dayOfWeekForWeeklyBiweekly,
                    'deposit_date_for_biweekly_quarterly_yearly_onetime' =>
                        $request->depositDateForBiweeklyQuarterlyYearlyOnetime,
                    'tithe' => $request->tithe,
                    'effective_date' => $effectiveDate,
                ]);
            }
        }

        // Re-plan the months that already have a plan (e.g. a pay next month,
        // or one added from the Current tab), as a new bill does. With no
        // plan yet, make one.
        $hasPlan = \App\Models\Expense::where('account_id', activeAccountId())
            ->whereDate('month_year', '>=', now()->startOfMonth()->toDateString())
            ->exists();

        if ($hasPlan) {
            $this->makePlanService->rerunPlans();
        } else {
            $this->makePlanService->makePlan(
                Carbon::parse($request->effectiveDate ?: ($effectiveDate ?? null))
            );
        }

        return redirect('/');
    }
/*     public function store(Request $request)
    {
        if ($request->frequency === 'monthly') {
            foreach ($request->monthlyPays as $pay) {
                $plannedIncome = PlannedIncome::create([
                    'description' => $request->description,
                    'start_date' => $request->startDate,
                    'end_date' => $request->endDate,
                    'notes' => $request->notes,
                    'account_id' => activeAccountId(),
                ]);

                PlannedIncomeDetail::create([
                    'planned_income_id' => $plannedIncome->id,
                    'amount' => $pay['amount'],
                    'frequency' => $request->frequency,
                    'day_of_week_for_weekly' => $request->dayOfWeekForWeeklyBiweekly,
                    'same_each_pay_for_monthly' => $request->sameEachPayForMonthly,
                    'day_deposited_for_monthly' => $pay['dayDepositedForMonthly'],
                    'effective_date' => $request->effectiveDate,
                    'tithe' => $request->tithe,
                ]);
            }
        } else {

            $plannedIncome = PlannedIncome::create([
                'description' => $request->description,
                'start_date' => $request->startDate,
                'end_date' => $request->endDate,
                'notes' => $request->notes,
                'account_id' => activeAccountId(),
            ]);

            PlannedIncomeDetail::create([
                'planned_income_id' => $plannedIncome->id,
                'amount' => $request->amount,
                'frequency' => $request->frequency,
                'day_of_week_for_weekly' => $request->dayOfWeekForWeeklyBiweekly,
                'deposit_date_for_biweekly_quarterly_yearly_onetime' => $request->depositDateForBiweeklyQuarterlyYearlyOnetime,
                'tithe' => $request->tithe,
                'effective_date' => $request->effectiveDate,
            ]);
        }

/*         Income::where('received', false)->each(function ($income) {
            rowByRow($income->expenses());
            $income->delete();
        }); */
/*
        $this->makePlanService->makePlan(
            Carbon::parse($request->effectiveDate)
        );

        return redirect('/');     
    } */

public function update(Request $request, PlannedIncome $plannedincome)
{
    abort_unless((int) $plannedincome->account_id === activeAccountId(), 403);

    $oldDepositAccountId = $plannedincome->debit_credit_account_id;

    $plannedincome->update([
        'description' => $request->description,
        'start_date' => $request->startDate,
        'end_date' => $request->endDate,
        'notes' => $request->notes,
        'debit_credit_account_id' => $request->has('depositAccountId')
            ? $this->depositAccountId($request->depositAccountId)
            : $oldDepositAccountId,
    ]);

    if ((int) $plannedincome->debit_credit_account_id !== (int) $oldDepositAccountId) {
        $this->followDepositAccount($plannedincome, $oldDepositAccountId);
    }

    // Details are normally saved one at a time (PlannedIncomeDetailController),
    // so the Income page doesn't send them here.
    foreach ($request->input('details', []) as $detailData) {

        $detail = $plannedincome->plannedIncomeDetails()
            ->find($detailData['id']);

        if ($detail) {
            $detail->update([
                'amount' => $detailData['amount'],
                'frequency' => $detailData['frequency'],
                'effective_date' => $detailData['effective_date'],
                'day_of_week_for_weekly' => $detailData['day_of_week_for_weekly'],
                'day_deposited_for_monthly' => $detailData['day_deposited_for_monthly'],
                'tithe' => $detailData['tithe'],
            ]);
        }
    }

/*         Income::where('received', false)->each(function ($income) {
            rowByRow($income->expenses());
            $income->delete();
        }); */

        $this->makePlanService->makePlan(
            Carbon::parse($request->effectiveDate)
        );

    return back();
}


// Deposited To: one of the account's bank (debit) accounts (none picked, or
// not one of them: the first one).
private function depositAccountId($picked): ?int
{
    $debits = DebitCreditAccount::where('account_id', activeAccountId())
        ->where('type', 'debit')
        ->orderBy('id')
        ->pluck('id');

    return $debits->contains((int) $picked) ? (int) $picked : $debits->first();
}

// Deposited To changed: the plan's pays of it not received yet go to the new
// account, and so do their Tithes not paid that were taken from the old one
// (or from none). (Received pays and paid Tithes stay as they were.)
private function followDepositAccount(PlannedIncome $plannedIncome, $oldAccountId): void
{
    $names = DebitCreditAccount::where('account_id', activeAccountId())->pluck('description', 'id');
    $oldName = $oldAccountId ? $names->get($oldAccountId) : null;
    $newName = $names->get($plannedIncome->debit_credit_account_id);

    $incomes = Income::where('account_id', activeAccountId())
        ->where('planned_income_id', $plannedIncome->id)
        ->where('received', false);

    rowByRow(Expense::where('account_id', activeAccountId())
        ->whereIn('income_id', (clone $incomes)->pluck('id'))
        ->where('automatically_generated_tithe', true)
        ->where('paid', false)
        ->where(fn ($query) => $query->whereNull('account_taken_from')
            ->orWhere('account_taken_from', '')
            ->when($oldName, fn ($query) => $query->orWhere('account_taken_from', $oldName))),
        ['account_taken_from' => $newName]);

    rowByRow($incomes, ['debit_credit_account_id' => $plannedIncome->debit_credit_account_id]);
}


// Deletes an income from the Income tab.
// - Its incomes from this month on that haven't been received are taken out
//   of the plan. Unpaid expenses on them are planned again (re-run below);
//   paid ones stay, no longer on an income.
// - Received incomes, and anything in earlier months, are kept as history
//   (no longer linked to it).
// - Bills and budget items assigned to it are no longer assigned to an income.
public function destroy(PlannedIncome $plannedincome)
{
    abort_unless((int) $plannedincome->account_id === activeAccountId(), 403);

    DB::transaction(function () use ($plannedincome) {
        $incomeIds = Income::where('account_id', activeAccountId())
            ->where('planned_income_id', $plannedincome->id)
            ->where('received', false)
            ->whereDate('date', '>=', Carbon::now()->startOfMonth()->toDateString())
            ->pluck('id');

        rowByRow(Expense::whereIn('income_id', $incomeIds)->where('paid', false));
        rowByRow(Expense::whereIn('income_id', $incomeIds), ['income_id' => null]);
        rowByRow(Income::whereIn('id', $incomeIds));

        rowByRow(Income::where('planned_income_id', $plannedincome->id), ['planned_income_id' => null]);
        rowByRow(PlannedExpenseDetail::where('planned_income_id', $plannedincome->id), ['planned_income_id' => null]);
        rowByRow(PlannedBudgetDetail::where('planned_income_id', $plannedincome->id), ['planned_income_id' => null]);

        rowByRow($plannedincome->plannedIncomeDetails());
        $plannedincome->delete();
    });

    $this->makePlanService->rerunPlans();

    return back();
}

}

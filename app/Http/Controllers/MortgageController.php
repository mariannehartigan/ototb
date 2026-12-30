<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PlannedExpense;
use App\Models\PlannedExpenseDetail;
use App\Models\Expense;
use App\Services\MakePlanService;
use Carbon\Carbon;

// The Mortgage tab. A mortgage is a bill (planned_expenses, is_mortgage) with
// its payment in a planned_expense_details row, plus the amount owing,
// interest rate and amortization on the bill. The amortization date is the
// bill's end_date: given directly, or worked out as amortization_years and
// amortization_months from the first due date.
class MortgageController extends Controller
{
    public function __construct(
        private MakePlanService $makePlanService
    ) {}

    // Adds a mortgage (the add row on the Mortgage tab).
    public function store(Request $request)
    {
        $data = $this->validated($request);

        // Like a new bill, it starts at the beginning of this month.
        $startDate = now()->startOfMonth()->toDateString();

        $mortgage = PlannedExpense::create([
            ...$this->billFields($data),
            'start_date' => $startDate,
            'is_mortgage' => true,
            'tithe' => false,
            'account_id' => activeAccountId(),
        ]);

        PlannedExpenseDetail::create([
            ...$this->paymentFields($data),
            'planned_expense_id' => $mortgage->id,
            'effective_date' => $startDate,
        ]);

        $this->setEndDate($mortgage, $data);
        $this->plan();

        return back();
    }

    // Saves a change to a mortgage's row on the Mortgage tab.
    public function update(Request $request, PlannedExpense $mortgage)
    {
        abort_unless((int) $mortgage->account_id === activeAccountId() && $mortgage->is_mortgage, 403);

        $data = $this->validated($request);

        $mortgage->update($this->billFields($data));

        // The payment in effect now (or the first one, if none has started yet).
        $today = now()->toDateString();
        $details = $mortgage->plannedExpenseDetails()->reorder('effective_date')->get();
        $current = $details->filter(fn ($detail) => $detail->effective_date <= $today)->last() ?? $details->first();

        if ($current) {
            $current->update($this->paymentFields($data));
        }

        $this->setEndDate($mortgage, $data);
        $this->plan();

        return back();
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'frequency' => ['required', 'in:weekly,biweekly,monthly,quarterly,yearly,onetime'],
            'amount' => ['required', 'numeric', 'min:0'],
            'dayOfWeekForWeeklyBiweekly' => ['required_if:frequency,weekly', 'nullable', 'string'],
            'dayDueForMonthly' => ['required_if:frequency,monthly', 'nullable', 'integer'],
            'dueDateForBiweeklyQuarterlyYearlyOnetime' => ['required_if:frequency,biweekly,quarterly,yearly,onetime', 'nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'amountOwing' => ['nullable', 'numeric', 'min:0'],
            'interestRate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'amortizationYears' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'amortizationMonths' => ['nullable', 'integer', 'min:0', 'max:11'],
            'amortizationDate' => ['nullable', 'date'],
            'homeValue' => ['nullable', 'numeric', 'min:0'],
        ], [
            'description.required' => 'Enter a description.',
            'frequency.required' => 'Choose the frequency.',
            'amount.required' => 'Enter the amount.',
            'dayOfWeekForWeeklyBiweekly.required_if' => 'Choose the day due.',
            'dayDueForMonthly.required_if' => 'Choose the day of month.',
            'dueDateForBiweeklyQuarterlyYearlyOnetime.required_if' => 'Choose a due date.',
        ]);
    }

    private function billFields(array $data): array
    {
        return [
            'description' => $data['description'],
            'notes' => $data['notes'] ?? null,
            'amount_owing' => $data['amountOwing'] ?? null,
            'interest_rate' => $data['interestRate'] ?? null,
            'amortization_years' => ($data['amortizationYears'] ?? null) ?: null,
            'amortization_months' => ($data['amortizationMonths'] ?? null) ?: null,
            'home_value' => $data['homeValue'] ?? null,
        ];
    }

    private function paymentFields(array $data): array
    {
        $frequency = $data['frequency'];

        return [
            'frequency' => $frequency,
            'amount' => $data['amount'],
            'day_of_week_for_weekly_biweekly' => $frequency === 'weekly' ? $data['dayOfWeekForWeeklyBiweekly'] : null,
            'day_due_for_monthly' => $frequency === 'monthly' ? $data['dayDueForMonthly'] : null,
            'due_date_for_biweekly_quarterly_yearly_onetime' =>
                in_array($frequency, ['biweekly', 'quarterly', 'yearly', 'onetime'])
                    ? $data['dueDateForBiweeklyQuarterlyYearlyOnetime'] : null,
        ];
    }

    // The amortization date (end_date): the period in years and months from
    // the first due date, or else the date given.
    private function setEndDate(PlannedExpense $mortgage, array $data): void
    {
        $months = (int) round((float) ($data['amortizationYears'] ?? 0) * 12) + (int) ($data['amortizationMonths'] ?? 0);

        $endDate = $months > 0
            ? $this->firstDueDate($mortgage, $data)->addMonthsNoOverflow($months)->toDateString()
            : ($data['amortizationDate'] ?? null);

        $mortgage->update(['end_date' => $endDate]);
    }

    // The first payment on or after the mortgage's start date.
    private function firstDueDate(PlannedExpense $mortgage, array $data): Carbon
    {
        $start = Carbon::parse($mortgage->start_date)->startOfDay();

        switch ($data['frequency']) {
            case 'monthly':
                $day = (int) $data['dayDueForMonthly']; // 100 is the last day of the month
                return $start->copy()->day(min($day, $start->daysInMonth));

            case 'weekly':
                $dayName = $data['dayOfWeekForWeeklyBiweekly'];
                return $start->format('l') === $dayName ? $start : $start->copy()->next($dayName);

            default:
                return Carbon::parse($data['dueDateForBiweeklyQuarterlyYearlyOnetime']);
        }
    }

    // Re-plan the months that already have a plan; with no plan yet, make one.
    private function plan(): void
    {
        $hasPlan = Expense::where('account_id', activeAccountId())
            ->whereDate('month_year', '>=', now()->startOfMonth()->toDateString())
            ->exists();

        if ($hasPlan) {
            $this->makePlanService->rerunPlans();
        } else {
            $this->makePlanService->makePlan(now()->startOfMonth());
        }
    }
}

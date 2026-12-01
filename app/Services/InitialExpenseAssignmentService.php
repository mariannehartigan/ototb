<?php

namespace App\Services;

use Carbon\Carbon;

class InitialExpenseAssignmentService
{
    // Expects $expenses to have already been run through AddTithesService,
    // which sets the 'excess_tithe' flag on each expense.
    public function initialExpenseAssignment(Carbon $date, array $expenses): array {

        // FIRST PASS: Assign required tithe expenses.
        foreach ($expenses as $index => $expense) {

            if (($expense['tithe'] ?? false) && !($expense['excess_tithe'] ?? false)) {
                $expenses[$index] = $this->assignExpenseToIncome($date, $expense);
            }
        }

        // SECOND PASS: Assign ordinary expenses and excess tithe expenses.
        foreach ($expenses as $index => $expense) {
            if (!($expense['tithe'] ?? false) || ($expense['excess_tithe'] ?? false)) {
                $expenses[$index] = $this->assignExpenseToIncome($date, $expense);
            }
        }

        return $expenses;
    }


    private function assignExpenseToIncome(Carbon $date, array $expense): array {

        // Determine which income should fund this expense.

        // Assign the selected income ID.
        // $expense['income_id'] = $income->id;

        return $expense;
    }
}

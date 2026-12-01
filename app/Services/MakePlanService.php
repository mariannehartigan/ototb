<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class MakePlanService
{
    public function __construct(      
        private InsertIncomesService $insertIncomesService,
        private GetExpensesService $getExpensesService,
        private AddTithesService $addTithesService,
        private InitialExpenseAssignmentService $initialExpenseAssignmentService,
        private BalanceExpensesService $balanceExpensesService,
        private InsertExpensesIntoDatabaseService $insertExpensesIntoDatabaseService,
    ) {}

    public function makePlan(Carbon $date): void {
        $this->insertIncomesService->insertIncomes($date);
        $expenses = $this->getExpensesService->getExpenses($date);
        $expenses = $this->addTithesService->addTithes($date, $expenses);
        $expenses = $this->initialExpenseAssignmentService->initialExpenseAssignment($date, $expenses);
        // $expenses = $this->balanceExpensesService->balanceExpenses($date, $expenses);
        $this->insertExpensesIntoDatabaseService->insertExpensesIntoDatabase($expenses);
    }
}
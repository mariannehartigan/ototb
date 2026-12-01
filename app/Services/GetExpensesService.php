<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Services\GetExpensesService\GenerateBillsService;
use App\Services\GetExpensesService\GenerateBudgetsService;

class GetExpensesService
{
    public function __construct(
        private GenerateBillsService $generateBillsService,
        private GenerateBudgetsService $generateBudgetsService,
    ) {}

    public function getExpenses(Carbon $date):array {

        $expenses = [];

        // Budgets first: GenerateBillsService needs them for the expense/income ratio.
        $this->generateBudgetsService->generateBudgetsArray($date, $expenses);

        $this->generateBillsService->generateBillsArray($date, $expenses);

        return $expenses;

    }

}
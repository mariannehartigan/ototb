<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PlanViewController;
use App\Http\Controllers\GraphController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\BudgetNoticeController;
use App\Http\Controllers\Authentication\LoginController;
use App\Http\Controllers\Authentication\CreateAccountController;
use App\Http\Controllers\Authentication\ForgotPasswordController;
use App\Http\Controllers\Authentication\ResetPasswordController;
use App\Http\Controllers\PlannedIncomeController;
use App\Http\Controllers\PlannedIncomeDetailController;
use App\Http\Controllers\PlannedFixedExpenseController;
use App\Http\Controllers\PlannedFixedExpenseDetailController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\BudgetBalanceController;
use App\Http\Controllers\PlannedBudgetController;
use App\Http\Controllers\WeeklyBudgetController;
use App\Http\Controllers\PlannedBudgetDetailController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\ActiveAccountController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\BankTransactionController;
use App\Http\Controllers\MortgageController;
use App\Http\Controllers\AccountInvitationController;
use App\Http\Controllers\UndoController;
use App\Http\Controllers\BalanceNoteController;
use App\Http\Controllers\BalanceChangeController;
use App\Http\Controllers\BalanceDateController;
use App\Http\Controllers\StoreController;
use App\Http\Controllers\SpreadsheetController;
use App\Http\Controllers\BalanceOrderController;
use App\Http\Controllers\CreditColumnsController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\UserEmailController;
use App\Http\Controllers\CustomBackgroundController;
use App\Http\Controllers\CashflowSummaryController;
use App\Http\Middleware\EnsureAccountIsEditable;
use App\Http\Middleware\RecordUndo;

Route::get('/', [HomeController::class, 'index']);

Route::get('/login', [LoginController::class, 'create']);
Route::post('/login', [LoginController::class, 'store']);
Route::delete('/logout', [LoginController::class, 'destroy']);
Route::get('/createaccount', [CreateAccountController::class, 'create']);
Route::post('/createaccount', [CreateAccountController::class, 'store']);
Route::get('/forgotpassword', [ForgotPasswordController::class, 'create']);
Route::post('/forgotpassword', [ForgotPasswordController::class, 'store'])->name('password.email');
Route::get('/resetpassword/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
Route::post('/resetpassword', [ResetPasswordController::class, 'store']);

// Switch which account is shown (account tabs), or add a new one (the + tab).
// Adding is allowed even while a read-only account is shown.
Route::post('/activeaccount', [ActiveAccountController::class, 'update']);
Route::post('/newaccount', [ActiveAccountController::class, 'store']);

// Inviting someone to share an account (by email), and the link they open.
Route::post('/accountinvitations', [AccountInvitationController::class, 'store'])->middleware('throttle:10,1');
Route::get('/invitation/{token}', [AccountInvitationController::class, 'accept']);
// Another account's page data (JSON), loaded ahead so switching to it is instant.
Route::get('/accountdata/{account}', [HomeController::class, 'accountData'])->whereNumber('account');

// Where the person left the Plan tab on an account (read-only accounts too).
Route::get('/planview/{account}', [PlanViewController::class, 'show'])->whereNumber('account');
Route::put('/planview/{account}', [PlanViewController::class, 'update'])->whereNumber('account');

// "Weekly Budget December 30th was applied" closed with its × (read-only
// accounts too).
Route::post('/budgetnotices/{release}/dismiss', [BudgetNoticeController::class, 'dismiss'])->whereNumber('release');

// A balance's changes (the Plan tab's arrow beside a budget balance or a
// credit account), for looking at: read-only accounts too.
Route::get('/budgetbalance/{budgetbalance}/history', [BudgetBalanceController::class, 'history'])->whereNumber('budgetbalance');
Route::get('/account/{account}/history', [AccountController::class, 'history'])->whereNumber('account');

// The Graphs tab: each month's income, spending and net change, what was
// spent on each bill and budget, and what's owed each month (read-only
// accounts too).
Route::get('/graphs/net', [GraphController::class, 'net']);
Route::get('/graphs/debts', [GraphController::class, 'debts']);
Route::get('/graphs/overall', [GraphController::class, 'overall']);
Route::get('/graphs/spending', [GraphController::class, 'spending']);

// The Plan tab's Spreadsheet: its sheets, for looking at (read-only accounts
// too); and, on an account that can be changed, sheets added, renamed,
// typed in and removed. (Not part of Undo or the Change Log.)
Route::get('/spreadsheets', [SpreadsheetController::class, 'index']);
Route::middleware(EnsureAccountIsEditable::class)->group(function () {
    Route::post('/spreadsheets', [SpreadsheetController::class, 'store']);
    Route::put('/spreadsheets/{spreadsheet}', [SpreadsheetController::class, 'update'])->whereNumber('spreadsheet');
    Route::delete('/spreadsheets/{spreadsheet}', [SpreadsheetController::class, 'destroy'])->whereNumber('spreadsheet');
});

// Reconcile Expense's "To reconcile" list: transactions imported from a
// bank's download file (read-only accounts can look); on an account that can
// be changed, files imported, transactions skipped or put back, and which
// account each account in the files is. (Not part of Undo or the Change Log.)
Route::get('/banktransactions', [BankTransactionController::class, 'index']);

// Income & Expenses' month by month totals (income less bills and tithe),
// from this month on (read-only accounts can look too).
Route::get('/cashflowsummary', [CashflowSummaryController::class, 'index']);
// The Budget tab's Amount available for budget (a month's, day by day as
// pays come in).
Route::get('/budgetavailable', [CashflowSummaryController::class, 'available']);
Route::middleware(EnsureAccountIsEditable::class)->group(function () {
    Route::post('/banktransactions/import', [BankTransactionController::class, 'import']);
    Route::put('/banktransactions/link', [BankTransactionController::class, 'link']);
    Route::put('/banktransactions/skipall', [BankTransactionController::class, 'skipAll']);
    Route::put('/banktransactions/{transaction}', [BankTransactionController::class, 'update'])->whereNumber('transaction');
});

// Colour theme, in the avatar menu: the person's own, on every account
// (read-only ones too; not part of Undo or the Change Log).
Route::put('/theme', [ThemeController::class, 'update']);
// Account (avatar menu): the email address they sign in with changed (their
// password asked for).
Route::put('/user/email', [UserEmailController::class, 'update'])->middleware('throttle:6,1');
// Their own backgrounds (the word typed, and its picture), and the icon
// search for them.
Route::get('/backgrounds/icons', [CustomBackgroundController::class, 'icons'])->middleware('throttle:30,1');
Route::post('/backgrounds', [CustomBackgroundController::class, 'store']);
Route::delete('/backgrounds/{background}', [CustomBackgroundController::class, 'destroy'])->whereNumber('background');

// Undo: puts back the person's latest change (not itself noted for undo).
Route::post('/undo', [UndoController::class, 'store'])->middleware(EnsureAccountIsEditable::class);
// A Change Log entry's Undo: that change.
Route::post('/undo/{undoAction}', [UndoController::class, 'one'])
    ->middleware(EnsureAccountIsEditable::class)->whereNumber('undoAction');

// Everything below changes data, so it is blocked when the active account is
// read only. Each save is noted so Undo can put it back.
Route::middleware([EnsureAccountIsEditable::class, RecordUndo::class])->group(function () {
    Route::resource('/plannedincome', PlannedIncomeController::class)->only(['store', 'update', 'destroy']);
    Route::resource('/plannedincomedetail', PlannedIncomeDetailController::class)
        ->only(['update']);

    Route::resource('/plannedfixedexpense', PlannedFixedExpenseController::class)->only(['store', 'update', 'destroy']);
    Route::resource('/plannedfixedexpensedetail', PlannedFixedExpenseDetailController::class)
        ->only(['update', 'destroy']);

    Route::resource('/income', IncomeController::class)->only(['store', 'update', 'destroy']);
    Route::resource('/expense', ExpenseController::class)->only(['store', 'update', 'destroy']);
    Route::put('/reorderexpenses', [ExpenseController::class, 'reorder']);
    Route::put('/stilltocomeorder', [ExpenseController::class, 'stillToComeOrder']);
    // The Plan tab's "Redo this month's plan".
    Route::post('/plan/redo', [PlanController::class, 'redo']);

    Route::resource('/setting', SettingController::class)->only(['update']);
    Route::put('/setting/{setting}/budget', [SettingController::class, 'budget']);
    // Delete the first weekly budget (the next one, if any, takes its place).
    Route::delete('/setting/{setting}/budget', [SettingController::class, 'deleteBudget']);
    // Rename the account being shown (in its settings).
    Route::put('/activeaccount/name', [ActiveAccountController::class, 'rename']);
    Route::resource('/plannedbudget', PlannedBudgetController::class)->only(['store', 'update', 'destroy']);
    // Extra weekly budgets (the first one is on the settings).
    Route::resource('/weeklybudget', WeeklyBudgetController::class)->only(['store', 'update', 'destroy']);
    Route::resource('/plannedbudgetdetail', PlannedBudgetDetailController::class)->only(['update', 'destroy']);

    // (store and destroy: lines typed straight into the Plan tab's Balances)
    Route::resource('/budgetbalance', BudgetBalanceController::class)->only(['store', 'update', 'destroy']);
    // The Plan tab's budget balances dragged into a new order.
    Route::put('/balanceorder', [BalanceOrderController::class, 'update']);
    // The Credit box's cog: Show minimum payment.
    Route::put('/creditcolumns', [CreditColumnsController::class, 'update']);
    // An explanation on one change of a balance (its history on the Plan tab).
    Route::put('/balancenote/{kind}/{entry}', [BalanceNoteController::class, 'update'])
        ->whereIn('kind', ['budget', 'account'])->whereNumber('entry');
    // One change of a balance opened in Reconcile Expense: it and its
    // edits, and edited there.
    Route::get('/balanceedit/{kind}/{entry}', [\App\Http\Controllers\BalanceEditController::class, 'show'])
        ->whereIn('kind', ['budget', 'account'])->whereNumber('entry');
    Route::put('/balanceedit/{kind}/{entry}', [\App\Http\Controllers\BalanceEditController::class, 'update'])
        ->whereIn('kind', ['budget', 'account'])->whereNumber('entry');
    // The day of one change of a balance (and the rest of its reconciled
    // expense, if it came from one).
    Route::put('/balancedate/{kind}/{entry}', [BalanceDateController::class, 'update'])
        ->whereIn('kind', ['budget', 'account'])->whereNumber('entry');
    // A change typed into the line at the top of a balance's history.
    Route::post('/balancechange/{kind}/{id}', [BalanceChangeController::class, 'store'])
        ->whereIn('kind', ['budget', 'account'])->whereNumber('id');
    Route::resource('/account', AccountController::class)->only(['store', 'update']);
    Route::resource('/receipt', ReceiptController::class)->only(['store', 'show', 'update']);
    // Reconcile Expense's stores: renamed (or merged into another of the same name).
    Route::put('/stores/{store}', [StoreController::class, 'update'])->whereNumber('store');
    Route::resource('/mortgage', MortgageController::class)->only(['store', 'update']);
});

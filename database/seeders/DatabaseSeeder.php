<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // All three get the factory's default password: "password".
        // The data below belongs to the accounts, not to users.
        User::factory()->create([
            'name' => 'Marianne',
            'email' => 'mariannehartigan@yahoo.ca',
        ]);
        User::factory()->create([
            'name' => 'Allan',
            'email' => 'allan.hartigan@gmail.com',
        ]);
        User::factory()->create([
            'name' => 'Brianna',
            'email' => 'bchartig82@gmail.com',
        ]);

        // Accounts shared by users (readonly: can view but not change).
        // All the data below belongs to an account (account_id): Mom & Dad is 1, Brianna is 2.
        \App\Models\Account::create(['description' => 'Mom & Dad'])
            ->users()->attach([
                1 => ['readonly' => false], // Marianne
                2 => ['readonly' => false], // Allan
                3 => ['readonly' => true],  // Brianna can view it
            ]);
        \App\Models\Account::create(['description' => 'Brianna'])
            ->users()->attach([
                3 => ['readonly' => false], // Brianna
                1 => ['readonly' => true],  // Marianne can view it
                2 => ['readonly' => true],  // Allan can view it
            ]);


        \App\Models\Setting::create([
            'account_id'       => 1,
        ]);
        \App\Models\SettingChange::create([
            'setting_id'    => 1,
            'tithe'         => true,
            'use_budget'    => true,
            'budget_day_of_week'    => 'Friday',
            'save_for_five_budget_months'   => true,
            'last_date_before_change'      => null,
            'first_date_of_change'         => null,            
        ]);      
        \App\Models\SettingChange::create([
            'setting_id'    => 1,
            'tithe'         => true,
            'use_budget'    => true,
            'budget_day_of_week'    => 'Monday',
            'save_for_five_budget_months'   => true,
            'last_date_before_change'   => '2026-11-06',
            'first_date_of_change'  => '2026-11-09',
        ]);   
        \App\Models\SettingChange::create([
            'setting_id'    => 1,
            'tithe'         => true,
            'use_budget'    => true,
            'budget_day_of_week'    => 'Wednesday',
            'save_for_five_budget_months'   => true,
            'last_date_before_change'   => '2026-11-16',
            'first_date_of_change'  => '2026-11-25',
        ]);   



/*         \App\Models\PlannedIncome::create([
            'description'   => 'IncomeOne',
            'start_date'  => '2026-01-01',
            'end_date'    => '2029-08-01',
            'notes'         => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 1,
            'amount'        => 200.00,
            'frequency'     => 'monthly',
            'day_deposited_for_monthly' => '1',
            'tithe'         => true,
            'effective_date'    => '2026-08-01',
        ]);
        
        \App\Models\PlannedIncome::create([
            'description'   => 'IncomeTwo',
            'start_date'  => '2026-01-01',
            'end_date'    => '2029-08-01',
            'notes'         => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 2,
            'amount'        => 150.00,
            'frequency'     => 'monthly',
            'day_deposited_for_monthly' => '14',
            'tithe'         => true,
            'effective_date'    => '2026-08-01',
        ]);
        
        \App\Models\PlannedIncome::create([
            'description'   => 'IncomeThree',
            'start_date'  => '2026-01-01',
            'end_date'    => '2029-08-01',
            'notes'         => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 3,
            'amount'        => 650.00,
            'frequency'     => 'monthly',
            'day_deposited_for_monthly' => '25',
            'tithe'         => true,
            'effective_date'    => '2026-08-01',
        ]);     

        \App\Models\PlannedIncome::create([
            'description'   => 'IncomeFour',
            'start_date'  => '2026-01-01',
            'end_date'    => '2029-08-01',
            'notes'         => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 4,
            'amount'        => 650.00,
            'frequency'     => 'monthly',
            'day_deposited_for_monthly' => '27',
            'tithe'         => true,
            'effective_date'    => '2026-08-01',
        ]); */



/*           \App\Models\PlannedIncome::create([
            'description'   => 'Silver Lining Ventures',
            'start_date'  => '2026-01-01',
            'end_date'    => '2029-08-01',
            'notes'         => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 1,
            'amount'        => 900.00,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Wednesday',
            'tithe'         => true,
            'effective_date'    => '2026-08-01',
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 1,
            'amount'        => 850.00,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Thursday',
            'tithe'         => true,
            'effective_date'    => '2026-10-01',
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 1,
            'amount'        => 800.00,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Tuesday',
            'effective_date'    => '2027-01-01',
            'tithe'         => true,
        ]);

        \App\Models\PlannedIncome::create([
            'description' => 'Solid Ground Landscaping',
            'start_date'  => '2026-01-01',
            'end_date'    => '2029-08-01',
            'notes'       => 'notes',
            'account_id'   => 1,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 2,
            'amount'        => 800.00,
            'frequency'     => 'biweekly',
            'deposit_date_for_biweekly_quarterly_yearly_onetime'    => '2026-08-01',
            'effective_date'    => '2026-08-01',
            'tithe'         => true,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 2,
            'amount'        => 850.00,
            'frequency'     => 'biweekly',
            'deposit_date_for_biweekly_quarterly_yearly_onetime'    => '2026-10-01',
            'effective_date'    => '2026-10-01',
            'tithe'         => true,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 2,
            'amount'        => 900.00,
            'frequency'     => 'biweekly',
            'deposit_date_for_biweekly_quarterly_yearly_onetime'    => '2027-01-01',
            'effective_date'    => '2027-01-01',
            'tithe'         => true,
        ]);

        \App\Models\PlannedIncome::create([
            'description' => 'Bright Side Analytics',
            'start_date'  => '2026-01-01',
            'end_date'    => '2029-08-01',
            'notes'       => 'notes',
            'account_id' => 1,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 3,
            'amount'        => 750.00,
            'frequency'     => 'monthly',
            'day_deposited_for_monthly' => '15',
            'effective_date'    => '2026-08-01',
            'tithe'         => true,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 3,
            'amount'        => 1750.00,
            'frequency'     => 'monthly',
            'day_deposited_for_monthly' => '1',
            'effective_date'    => '2026-10-01',
            'tithe'         => true,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 3,
            'amount'        => 2750.00,
            'frequency'     => 'monthly',
            'day_deposited_for_monthly' => '25',
            'effective_date'    => '2027-01-01',
            'tithe'         => true,
        ]);

        \App\Models\PlannedIncome::create([
            'description' => 'Bright Side Analytics',
            'start_date'  => '2026-01-01',
            'end_date'    => '2029-08-01',
            'notes'       => 'notes',
            'account_id' => 1,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 4,
            'amount'        => 750.00,
            'frequency'     => 'monthly',
            'day_deposited_for_monthly' => '30',
            'effective_date'    => '2026-08-01',
            'tithe'         => true,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 4,
            'amount'        => 1750.00,
            'frequency'     => 'monthly',
            'day_deposited_for_monthly' => '20',
            'effective_date'    => '2026-10-01',
            'tithe'         => true,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 4,
            'amount'        => 2750.00,
            'frequency'     => 'monthly',
            'day_deposited_for_monthly' => '25',
            'effective_date'    => '2027-01-01',
            'tithe'         => true,
        ]);

        \App\Models\PlannedIncome::create([
            'description' => 'Brain Wave Tutoring',
            'start_date'  => '2026-01-01',
            'end_date'    => '2029-08-01',
            'notes'       => 'notes',
            'account_id' => 1,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 5,
            'amount'        => 1000.00,
            'frequency'     => 'quarterly',
            'deposit_date_for_biweekly_quarterly_yearly_onetime'    => '2026-08-01',
            'effective_date'    => '2026-08-01',
            'tithe'         => true,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 5,
            'amount'        => 2000.00,
            'frequency'     => 'quarterly',
            'deposit_date_for_biweekly_quarterly_yearly_onetime'    => '2026-10-01',
            'effective_date'    => '2026-10-01',
            'tithe'         => true,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 5,
            'amount'        => 3000.00,
            'frequency'     => 'quarterly',
            'deposit_date_for_biweekly_quarterly_yearly_onetime'    => '2027-01-01',
            'effective_date'    => '2027-01-01',
            'tithe'         => true,
        ]);

        \App\Models\PlannedIncome::create([
            'description' => 'Good Sport Fitness',
            'start_date'  => '2026-01-01',
            'end_date'    => '2029-08-01',
            'notes'       => 'notes',
            'account_id' => 1,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 6,
            'amount'        => 1000.00,
            'frequency' => 'yearly', 
            'deposit_date_for_biweekly_quarterly_yearly_onetime'    => '2026-08-01',
            'effective_date'    => '2026-08-01',
            'tithe'         => true,
        ]);

        \App\Models\PlannedIncome::create([
            'description' => 'Balancing Act Bookkeeping',
            'start_date'  => '2026-01-01',
            'end_date'    => '2029-08-01',
            'notes'       => 'notes',
            'account_id' => 1,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 7,
            'amount'        => 250.00,
            'frequency'     => 'onetime',
            'deposit_date_for_biweekly_quarterly_yearly_onetime'    => '2026-09-01',
            'effective_date'    => '2026-09-01',
            'tithe'         => true,
        ]);
        
        \App\Models\PlannedIncome::create([
            'description' => 'Lapcats R Us',
            'start_date'  => '2026-10-01',
            'end_date'    => '2026-11-15',
            'notes'       => 'notes',
            'account_id' => 1,
        ]);
        \App\Models\PlannedIncomeDetail::create([
            'planned_income_id' => 8,
            'amount'        => 200.00,
            'frequency'     => 'biweekly',
            'deposit_date_for_biweekly_quarterly_yearly_onetime'    => '2026-01-01',
            'effective_date'    => '2026-01-01',
            'tithe'         => true,
        ]);  
 */



        // Incomes. All go into RBC (linked once the accounts exist, below).
        $plannedIncomes = [
            // description, amount, frequency, day of month (monthly) or date (yearly)
            ['HTB',      2511.99, 'monthly', 30],
            ['CPP',      1922.68, 'monthly', 30],
            ['HTB',      2477.54, 'monthly', 15],
            ['CCB',      1246.96, 'monthly', 20],
            ['Trillium',   55.10, 'yearly',  '2026-07-10'],
        ];

        foreach ($plannedIncomes as [$description, $amount, $frequency, $when]) {
            $plannedIncome = \App\Models\PlannedIncome::create([
                'description'   => $description,
                'start_date'    => '2026-01-01',
                'end_date'      => '2029-11-15',
                'notes'         => 'notes',
                'account_id'       => 1,
            ]);
            \App\Models\PlannedIncomeDetail::create([
                'planned_income_id' => $plannedIncome->id,
                'amount'        => $amount,
                'frequency'     => $frequency,
                'day_deposited_for_monthly' => $frequency === 'monthly' ? $when : null,
                'deposit_date_for_biweekly_quarterly_yearly_onetime' => $frequency === 'yearly' ? $when : null,
                // Yearly incomes recur on the anniversary of the effective date.
                'effective_date'    => $frequency === 'yearly' ? $when : '2026-01-01',
                'tithe'         => true,
            ]);
        }


        // Bills. All monthly, taken from RBC unless listed otherwise.
        $plannedExpenses = [
            // description, amount, day due, account taken from, tithe, manual or automatic
            ['Mortgage',        1961.43, 30, 'RBC',          false, 'automatic'],
            ['House Insurance',  159.46,  5, 'RBC',          false, 'automatic'],
            ['Car Insurance',    138.37, 25, 'RBC',          false, 'automatic'],
            ['Property Tax',     368.44, 15, 'RBC',          false, 'automatic'],
            ['Hydro',            315.00, 25, 'RBC',          false, 'manual'],
            ['Enbridge',          86.00,  5, 'RBC',          false, 'manual'],
            ['Water',            200.00, 25, 'RBC',          false, 'automatic'],
            ['Water heater',      22.78, 20, 'RBC',          false, 'automatic'],
            ['Bell',             420.00, 20, 'RBC',          false, 'automatic'],
            ['Allan giving',      50.00, 31, 'RBC',          true,  'manual'],
            ['St. Peter',         90.00,  1, 'RBC',          true,  'automatic'],
            ['St. Francis',       20.00, 27, 'Walmart card', true,  'automatic'],
            ['St. Joseph',        20.00, 15, 'RBC',          true,  'automatic'],
            ['Netflix',           27.11, 22, 'Walmart card', false, 'automatic'],
            ['YouTube 1',         25.98, 26, 'Walmart card', false, 'automatic'],
            ['YouTube 2',         14.68, 10, 'Walmart card', false, 'automatic'],
            ['Spotify',           27.11, 12, 'Walmart card', false, 'automatic'],
        ];

        foreach ($plannedExpenses as [$description, $amount, $day, $account, $tithe, $manualOrAutomatic]) {
            $plannedExpense = \App\Models\PlannedExpense::create([
                'description'   => $description,
                'start_date'    => '2026-01-01',
                'end_date'      => '2029-08-01',
                'tithe'         => $tithe,
                'is_mortgage'   => $description === 'Mortgage',
                'notes'         => 'notes',
                'account_id'       => 1,
            ]);
            \App\Models\PlannedExpenseDetail::create([
                'planned_expense_id'    => $plannedExpense->id,
                'frequency'     => 'monthly',
                'amount'        => $amount,
                'manual_or_automatic'  => $manualOrAutomatic,
                'day_due_for_monthly'  => $day,
                'account_taken_from'   => $account,
                'effective_date'    => '2026-01-01',
            ]);
        }



         
        \App\Models\PlannedBudget::create([
            'description'   => 'Tithe',
            'tithe'         => true,
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 1,
            'amount'        => 200,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Friday',
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 1,
            'amount'        => 150,
            'frequency'     => 'weekly',
            'last_date_before_change' => '2026-11-20',
            'first_date_of_change'  => '2026-11-21'
        ]); 

        \App\Models\PlannedBudget::create([
            'description'   => 'Groceries',
            'tithe'         => false,
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 2,
            'amount'        => 200,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Friday',
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 2,
            'amount'        => 150,
            'frequency'     => 'weekly',
            'last_date_before_change' => '2026-11-20',
            'first_date_of_change'  => '2026-11-21'
        ]);

        \App\Models\PlannedBudget::create([
            'description'   => 'Garbage tags',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 3,
            'amount'        => 10,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Friday',
        ]);

        \App\Models\PlannedBudget::create([
            'description'   => 'Gas',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 4,
            'amount'        => 85,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Friday',
        ]);

        \App\Models\PlannedBudget::create([
            'description'   => 'Allan',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 5,
            'amount'        => 80,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Friday',
        ]);

        \App\Models\PlannedBudget::create([
            'description'   => 'Marianne',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 6,
            'amount'        => 60,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Friday',
        ]);

        \App\Models\PlannedBudget::create([
            'description'   => 'Brianna',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 7,
            'amount'        => 0,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Friday',
        ]);

        \App\Models\PlannedBudget::create([
            'description'   => 'Autumn',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 8,
            'amount'        => 0,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Friday',
        ]);

        \App\Models\PlannedBudget::create([
            'description'   => 'Kristen',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 9,
            'amount'        => 20,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Friday',
        ]);

        \App\Models\PlannedBudget::create([
            'description'   => 'Caragh',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 10,
            'amount'        => 20,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Friday',
        ]);

        \App\Models\PlannedBudget::create([
            'description'   => 'Angelica',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 11,
            'amount'        => 20,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Friday',
        ]);

        \App\Models\PlannedBudget::create([
            'description'   => 'Kids school',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 12,
            'amount'        => 50,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Friday',
        ]);

        \App\Models\PlannedBudget::create([
            'description'   => 'Mass',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 13,
            'amount'        => 20,
            'frequency'     => 'weekly',
            'day_of_week_for_weekly'    => 'Friday',
        ]);

        \App\Models\PlannedBudget::create([
            'description'   => 'Gifts',
            'tithe'        => true,
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 14,
            'amount'        => 630,
            'frequency'     => 'monthly',
            'day_for_monthly'   => 31,
        ]);

        \App\Models\PlannedBudget::create([
            'description'   => 'Prescriptions',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 15,
            'amount'        => 35,
            'frequency'     => 'monthly',
            'day_for_monthly'   => 31,
        ]);

        \App\Models\PlannedBudget::create([
            'description'   => 'Quarterly budget item',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 16,
            'amount'        => 35,
            'frequency'     => 'quarterly',
            'date_for_biweekly_quarterly_yearly_onetime'   => '2026-11-20',
        ]);
        
        \App\Models\PlannedBudget::create([
            'description'   => 'Yearly budget item',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 17,
            'amount'        => 36,
            'frequency'     => 'quarterly',
            'date_for_biweekly_quarterly_yearly_onetime'   => '2026-11-21',
        ]);
        
        \App\Models\PlannedBudget::create([
            'description'   => 'One-time budget item',
            'notes'       => 'notes',
            'account_id'       => 1,
        ]);
        \App\Models\PlannedBudgetDetail::create([
            'planned_budget_id' => 18,
            'amount'        => 37,
            'frequency'     => 'quarterly',
            'date_for_biweekly_quarterly_yearly_onetime'   => '2026-11-22',
        ]);


        // One-time budgets that are only tracked in Balances (no date, so they
        // aren't put in the plan).
        $oneTimeBudgets = [
            '5-friday', 'cash', 'budget', 'Month surplus/shortage', 'misc', 'Tracy',
            'belmont', 'commodore phone', 'kimiss', 'plex monthly', 'braces',
            'manulife', 'refinance',
        ];

        foreach ($oneTimeBudgets as $description) {
            $plannedBudget = \App\Models\PlannedBudget::create([
                'description'   => $description,
                'notes'         => 'notes',
                'account_id'       => 1,
            ]);
            \App\Models\PlannedBudgetDetail::create([
                'planned_budget_id' => $plannedBudget->id,
                'amount'        => 0,
                'frequency'     => 'onetime',
            ]);
        }


        // Budget balances. Each planned budget already got one (amount 0) when it
        // was created; set the amounts.
        $budgetBalances = [
            'Tithe'                  => -29.27,
            'Groceries'              => -492.55,
            'Garbage tags'           => 78.75,
            'Gas'                    => -582.70,
            'Kids school'            => -1099.84,
            'Allan'                  => -615.65,
            'Marianne'               => -662.16,
            'Brianna'                => -245.63,
            'Autumn'                 => -577.78,
            'Kristen'                => 16.87,
            'Caragh'                 => -713.98,
            'Angelica'               => -28.83,
            'Mass'                   => 0,
            '5-friday'               => 270.00,
            'cash'                   => 0,
            'budget'                 => 1250.00,
            'Month surplus/shortage' => -32.62,
            'Gifts'                  => 2549.34,
            'Prescriptions'          => -94.61,
            'misc'                   => 0,
            'Tracy'                  => -1500,
            'belmont'                => -2130,
            'commodore phone'        => -591.37,
            'kimiss'                 => -3635.08,
            'plex monthly'           => -9.02,
            'braces'                 => 3157.50,
            'manulife'               => -21.83,
            'refinance'              => 1064.23,
        ];

        foreach ($budgetBalances as $description => $amount) {
            \App\Models\BudgetBalance::where('account_id', 1)
                ->where('description', $description)
                ->update(['amount' => $amount]);
        }



/*         \App\Models\Expense::create([
            'description'   => 'Budget Oct 16',
            'date'          => '2026-10-16',
            'is_weekly_budget'   => true,
            'amount'        => 350,
            'account_id'       => 1,
        ]);
                \App\Models\Expense::create([
            'description'   => 'Budget Oct 23',
            'date'          => '2026-10-23',
            'is_weekly_budget'   => true,
            'amount'        => 350,
            'account_id'       => 1,
        ]);
                \App\Models\Expense::create([
            'description'   => 'Budget Oct 30',
            'date'          => '2026-10-30',
            'is_weekly_budget'   => true,
            'amount'        => 350,
            'account_id'       => 1,
        ]);
                \App\Models\Expense::create([
            'description'   => 'Budget Nov 6',
            'date'          => '2026-11-6',
            'is_weekly_budget'   => true,
            'amount'        => 350,
            'account_id'       => 1,
        ]);
                \App\Models\Expense::create([
            'description'   => 'Budget Nov 13',
            'date'          => '2026-11-13',
            'is_weekly_budget'   => true,
            'amount'        => 350,
            'account_id'       => 1,
        ]); */

        \App\Models\Expense::create([
            'description'   => 'Budget Nov 6',
            'account_id'       => 1,
            'month_year'    => '2026-10-01',
            'date'          => '2026-11-06',
            'amount'        => 625,
            'is_weekly_budget' => true,
        ]);


       
        \App\Models\DebitCreditAccount::create([
            'description'   => 'RBC',
            'type'         => 'debit',
            'account_id'       => 1,
        ])->balances()->create([
            'amount'        => 1782.28,
            'account_id'       => 1,
        ]);
        
/*         \App\Models\DebitCreditAccount::create([
            'description'   => 'CIBC',
            'type'         => 'debit',
            'account_id'       => 1,
        ])->balances()->create([
            'amount'        => 3256.87,
            'account_id'       => 1,
        ]); */
        \App\Models\DebitCreditAccount::create([
            'description'   => 'Walmart card',
            'type'         => 'credit',
            'account_id'       => 1,
        ])->balances()->create([
            'amount'        => 5647.35,
            'account_id'       => 1,
        ]);
        \App\Models\DebitCreditAccount::create([
            'description'   => 'PC MC',
            'type'         => 'credit',
            'account_id'       => 1,
        ])->balances()->create([
            'amount'        => 328.74,
            'account_id'       => 1,
        ]);
        \App\Models\DebitCreditAccount::create([
            'description'   => 'Home Depot',
            'type'         => 'credit',
            'account_id'       => 1,
        ])->balances()->create([
            'amount'        => 0,
            'account_id'       => 1,
        ]);
        \App\Models\DebitCreditAccount::create([
            'description'   => 'Costco MC',
            'type'         => 'credit',
            'account_id'       => 1,
        ])->balances()->create([
            'amount'        => 670.23,
            'account_id'       => 1,
        ]);
        \App\Models\DebitCreditAccount::create([
            'description'   => 'Triangle MC 1',
            'type'         => 'credit',
            'account_id'       => 1,
        ])->balances()->create([
            'amount'        => 0,
            'account_id'       => 1,
        ]);
        \App\Models\DebitCreditAccount::create([
            'description'   => 'Triangle MC 2',
            'type'         => 'credit',
            'account_id'       => 1,
        ])->balances()->create([
            'amount'        => 271.56,
            'account_id'       => 1,
        ]);
        \App\Models\DebitCreditAccount::create([
            'description'   => 'Secured LOC',
            'type'         => 'credit',
            'account_id'       => 1,
        ])->balances()->create([
            'amount'        => -614.17,
            'account_id'       => 1,
        ]);
        \App\Models\DebitCreditAccount::create([
            'description'   => 'Unsecured LOC',
            'type'         => 'credit',
            'account_id'       => 1,
        ])->balances()->create([
            'amount'        => -19.12,
            'account_id'       => 1,
        ]);

        // All incomes go into RBC.
        \App\Models\PlannedIncome::where('account_id', 1)->update([
            'debit_credit_account_id' => \App\Models\DebitCreditAccount::where('description', 'RBC')->value('id'),
        ]);


        // ------------------------------------------------------------------
        // The Brianna account's data (account 2). Made-up test data, same kinds as above.
        // ------------------------------------------------------------------
        $briannaId = 2; // the Brianna account

        $briannaSetting = \App\Models\Setting::create([
            'account_id'       => $briannaId,
        ]);
        \App\Models\SettingChange::create([
            'setting_id'    => $briannaSetting->id,
            'tithe'         => true,
            'use_budget'    => true,
            'budget_day_of_week'    => 'Friday',
            'save_for_five_budget_months'   => true,
            'last_date_before_change'      => null,
            'first_date_of_change'         => null,
        ]);

        // Incomes. All go into TD.
        $briannaIncomes = [
            // description, amount, frequency, day of month (monthly) or date (yearly)
            ['Paycheque',   1385.42, 'monthly', 15],
            ['Paycheque',   1385.42, 'monthly', 30],
            ['Tax refund',   412.00, 'yearly',  '2026-04-30'],
        ];

        foreach ($briannaIncomes as [$description, $amount, $frequency, $when]) {
            $plannedIncome = \App\Models\PlannedIncome::create([
                'description'   => $description,
                'start_date'    => '2026-01-01',
                'end_date'      => '2029-11-15',
                'notes'         => 'notes',
                'account_id'       => $briannaId,
            ]);
            \App\Models\PlannedIncomeDetail::create([
                'planned_income_id' => $plannedIncome->id,
                'amount'        => $amount,
                'frequency'     => $frequency,
                'day_deposited_for_monthly' => $frequency === 'monthly' ? $when : null,
                'deposit_date_for_biweekly_quarterly_yearly_onetime' => $frequency === 'yearly' ? $when : null,
                'effective_date'    => $frequency === 'yearly' ? $when : '2026-01-01',
                'tithe'         => true,
            ]);
        }

        // Bills. All monthly, taken from TD unless listed otherwise.
        $briannaBills = [
            // description, amount, day due, account taken from, tithe, manual or automatic
            ['Rent',           950.00,  1, 'TD',      false, 'manual'],
            ['Car payment',    289.15, 12, 'TD',      false, 'automatic'],
            ['Car Insurance',  176.40, 25, 'TD',      false, 'automatic'],
            ['Phone',           65.00, 18, 'TD',      false, 'automatic'],
            ['Internet',        55.00, 10, 'TD',      false, 'automatic'],
            ['Tenant insurance', 21.50,  5, 'TD',      false, 'automatic'],
            ['Gym',             32.77,  3, 'TD Visa', false, 'automatic'],
            ['Netflix',         18.64, 22, 'TD Visa', false, 'automatic'],
            ['Spotify',         12.99, 12, 'TD Visa', false, 'automatic'],
            ['St. Mary',        40.00,  1, 'TD',      true,  'automatic'],
        ];

        foreach ($briannaBills as [$description, $amount, $day, $account, $tithe, $manualOrAutomatic]) {
            $plannedExpense = \App\Models\PlannedExpense::create([
                'description'   => $description,
                'start_date'    => '2026-01-01',
                'end_date'      => '2029-08-01',
                'tithe'         => $tithe,
                'notes'         => 'notes',
                'account_id'       => $briannaId,
            ]);
            \App\Models\PlannedExpenseDetail::create([
                'planned_expense_id'    => $plannedExpense->id,
                'frequency'     => 'monthly',
                'amount'        => $amount,
                'manual_or_automatic'  => $manualOrAutomatic,
                'day_due_for_monthly'  => $day,
                'account_taken_from'   => $account,
                'effective_date'    => '2026-01-01',
            ]);
        }

        // Budgets. Weekly ones are on Friday; monthly ones on the last day.
        $briannaBudgets = [
            // description, tithe, frequency, amount
            ['Tithe',          true,  'weekly',  30],
            ['Groceries',      false, 'weekly',  110],
            ['Gas',            false, 'weekly',  60],
            ['Eating out',     false, 'weekly',  40],
            ['Gifts',          true,  'monthly', 75],
            ['Clothes',        false, 'monthly', 50],
            ['Car maintenance', false, 'onetime', 0],
            ['Vacation',       false, 'onetime', 0],
        ];

        foreach ($briannaBudgets as [$description, $tithe, $frequency, $amount]) {
            $plannedBudget = \App\Models\PlannedBudget::create([
                'description'   => $description,
                'tithe'         => $tithe,
                'notes'         => 'notes',
                'account_id'       => $briannaId,
            ]);
            \App\Models\PlannedBudgetDetail::create([
                'planned_budget_id' => $plannedBudget->id,
                'amount'        => $amount,
                'frequency'     => $frequency,
                'day_of_week_for_weekly' => $frequency === 'weekly' ? 'Friday' : null,
                'day_for_monthly'        => $frequency === 'monthly' ? 31 : null,
            ]);
        }

        $briannaBudgetBalances = [
            'Tithe'           => 12.50,
            'Groceries'       => -38.21,
            'Gas'             => 14.60,
            'Eating out'      => -22.85,
            'Gifts'           => 186.00,
            'Clothes'         => 64.30,
            'Car maintenance' => 450.00,
            'Vacation'        => 1200.00,
        ];

        foreach ($briannaBudgetBalances as $description => $amount) {
            \App\Models\BudgetBalance::where('account_id', $briannaId)
                ->where('description', $description)
                ->update(['amount' => $amount]);
        }

        \App\Models\Expense::create([
            'description'   => 'Budget Nov 6',
            'account_id'       => $briannaId,
            'month_year'    => '2026-10-01',
            'date'          => '2026-11-06',
            'amount'        => 240,
            'is_weekly_budget' => true,
        ]);

        $td = \App\Models\DebitCreditAccount::create([
            'description'   => 'TD',
            'type'         => 'debit',
            'account_id'       => $briannaId,
        ]);
        $td->balances()->create([
            'amount'        => 846.19,
            'account_id'       => $briannaId,
        ]);
        \App\Models\DebitCreditAccount::create([
            'description'   => 'TD Visa',
            'type'         => 'credit',
            'account_id'       => $briannaId,
        ])->balances()->create([
            'amount'        => 412.88,
            'account_id'       => $briannaId,
        ]);

        // All of Brianna's incomes go into TD.
        \App\Models\PlannedIncome::where('account_id', $briannaId)->update([
            'debit_credit_account_id' => $td->id,
        ]);


        // A made-up family with about three years of history (bills paid,
        // pays received, receipts, bank and credit card balances): the
        // "Sample family" account. See SampleFamilySeeder.
        $this->call(SampleFamilySeeder::class);


    }
}

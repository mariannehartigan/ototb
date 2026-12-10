<template>
  <!-- Prototype: pick an income, bill or budget item and see every entry for it.
       Bills and budget come from the expenses table; incomes from the incomes table. -->
  <div class="incomePage">
    <h2 class="addIncomeTitle">History</h2>

    <!-- Pick from one or the other: choosing in one clears the other. -->
    <div class="historyPickers">
      <div class="historyPicker">
        <label class="addIncomeLabel">Income</label>
        <select v-model="selectedIncome" @change="selectedExpense = ''">
          <option value="">--select--</option>
          <option v-for="item in incomeOptions" :key="item.value" :value="item.value">{{ item.label }}</option>
        </select>
      </div>

      <div class="historyPicker">
        <label class="addIncomeLabel">Expense</label>
        <select v-model="selectedExpense" @change="selectedIncome = ''">
          <option value="">--select--</option>
          <optgroup v-for="group in expenseGroups" :key="group.label" :label="group.label">
            <option v-for="item in group.items" :key="item.value" :value="item.value">{{ item.label }}</option>
          </optgroup>
        </select>
      </div>
    </div>

    <template v-if="selected">
      <!-- An income: its paycheques. -->
      <template v-if="kind === 'income'">
        <div class="historyRow historyIncomeRow upcomingIncomeHeading">
          <div>Date</div>
          <div>Description</div>
          <div class="historyAmount">Amount</div>
          <div class="historyAmount">Left over</div>
          <div>Received</div>
          <div>Tithe</div>
        </div>

        <div v-for="income in incomeRows" :key="income.id" class="historyRow historyIncomeRow incomeTableRow">
          <div>{{ shortDate(income.date) }}</div>
          <div>{{ income.description }}</div>
          <div class="historyAmount">{{ money(income.amount) }}</div>
          <div class="historyAmount">{{ money(income.remaining) }}</div>
          <div>{{ income.received ? 'yes' : '' }}</div>
          <div>{{ income.tithe ? 'yes' : '' }}</div>
        </div>
      </template>

      <!-- A bill, budget item, the weekly budget or tithe: its rows in the expenses table. -->
      <template v-else>
        <div class="historyRow upcomingIncomeHeading">
          <div>Date</div>
          <div>Description</div>
          <div class="historyAmount">Amount</div>
          <div>Paid</div>
          <div>From account</div>
          <div>Paid from income</div>
          <div>Notes</div>
        </div>

        <div v-for="expense in expenseRows" :key="expense.id" class="historyRow incomeTableRow">
          <div>{{ shortDate(expense.date) }}</div>
          <div>{{ expense.description }}</div>
          <div class="historyAmount">{{ money(expense.amount) }}</div>
          <div>{{ expense.paid ? 'yes' : '' }}</div>
          <div>{{ expense.account_taken_from }}</div>
          <div>{{ incomeName(expense.income_id) }}</div>
          <div>{{ expense.notes }}</div>
        </div>
      </template>

      <p v-if="!rows.length" class="historyEmpty">Nothing yet.</p>

      <div v-else class="historyTotal">
        {{ rows.length }} {{ rows.length === 1 ? 'entry' : 'entries' }}, totalling {{ money(total) }}
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'

const page = usePage()

const plannedIncomes = computed(() => page.props.plannedIncomes ?? [])
const bills = computed(() => page.props.plannedFixedExpenses ?? [])
const budgets = computed(() => page.props.plannedBudgets ?? [])
const incomes = computed(() => page.props.incomes ?? [])
const expenses = computed(() => page.props.expenses ?? [])

// What's chosen in each dropdown, as "kind:id", e.g. "income:3", "bill:4" or "weekly".
const selectedIncome = ref('')
const selectedExpense = ref('')
const selected = computed(() => selectedIncome.value || selectedExpense.value)
const kind = computed(() => selected.value.split(':')[0])
const id = computed(() => Number(selected.value.split(':')[1]))

const byName = (a, b) => a.label.localeCompare(b.label)

const incomeOptions = computed(() =>
  plannedIncomes.value.map(i => ({ value: `income:${i.id}`, label: i.description })).sort(byName)
)

const expenseGroups = computed(() => [
  {
    label: 'Bills',
    items: bills.value.map(b => ({ value: `bill:${b.id}`, label: b.description })).sort(byName),
  },
  {
    label: 'Budget',
    items: [
      { value: 'weekly', label: 'Weekly budget (all weeks)' },
      ...budgets.value.map(b => ({ value: `budget:${b.id}`, label: b.description })).sort(byName),
    ],
  },
  {
    label: 'Other',
    items: [{ value: 'tithe', label: 'Tithe (worked out from income)' }],
  },
])

const newestFirst = (a, b) => String(b.date).localeCompare(String(a.date)) || b.id - a.id

const incomeRows = computed(() =>
  incomes.value.filter(i => i.planned_income_id === id.value).sort(newestFirst)
)

const expenseRows = computed(() => {
  const match = {
    bill: e => e.planned_expense_id === id.value,
    budget: e => e.planned_budget_id === id.value,
    weekly: e => !!e.is_weekly_budget,
    tithe: e => !!e.automatically_generated_tithe,
  }[kind.value]

  return match ? expenses.value.filter(match).sort(newestFirst) : []
})

const rows = computed(() => (kind.value === 'income' ? incomeRows.value : expenseRows.value))
const total = computed(() => rows.value.reduce((sum, row) => sum + Number(row.amount || 0), 0))

// "Dec 15, 2026" for a paycheque an expense was paid from.
function incomeName(incomeId) {
  const income = incomes.value.find(i => i.id === incomeId)
  return income ? `${income.description}, ${shortDate(income.date)}` : ''
}

const money = value => '$' + Number(value ?? 0).toLocaleString('en-CA', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const shortDate = value =>
  value ? new Date(String(value).slice(0, 10) + 'T00:00:00').toLocaleDateString('en-CA', { month: 'short', day: 'numeric', year: 'numeric' }) : ''
</script>

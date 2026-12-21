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

      <!-- Spreadsheets (.xlsx): what's shown here, or every income and expense
           with entries, each on its own tab. From and To (either can be left
           blank) limit both to the entries dated in between. -->
      <div class="historyDownloads">
        <div class="historyPicker historyDatePicker">
          <label class="addIncomeLabel">From</label>
          <VueDatePicker
            auto-apply
            v-model="fromDate"
            model-type="yyyy-MM-dd"
            placeholder="earliest"
            :time-config="{ enableTimePicker: false }"
            :formats="{ input: 'MMM d, yyyy' }"
          />
        </div>
        <div class="historyPicker historyDatePicker">
          <label class="addIncomeLabel">To</label>
          <VueDatePicker
            auto-apply
            v-model="toDate"
            model-type="yyyy-MM-dd"
            placeholder="latest"
            :time-config="{ enableTimePicker: false }"
            :formats="{ input: 'MMM d, yyyy' }"
          />
        </div>
        <button type="button" class="addIncomeButton" :disabled="!shownSheet?.rows.length" @click="downloadShown">Download</button>
        <button type="button" class="addIncomeButton" :disabled="!allSheets.length" @click="downloadAll">Download all</button>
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
import { downloadWorkbook } from '../xlsx.js'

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

// The entries for a choice ("income:3", "bill:4", "weekly", ...), newest first.
function incomeRowsFor(incomeId) {
  return incomes.value.filter(i => i.planned_income_id === incomeId).sort(newestFirst)
}

function expenseRowsFor(choiceKind, choiceId) {
  const match = {
    bill: e => e.planned_expense_id === choiceId,
    budget: e => e.planned_budget_id === choiceId,
    weekly: e => !!e.is_weekly_budget,
    tithe: e => !!e.automatically_generated_tithe,
  }[choiceKind]

  return match ? expenses.value.filter(match).sort(newestFirst) : []
}

const incomeRows = computed(() => incomeRowsFor(id.value))
const expenseRows = computed(() => expenseRowsFor(kind.value, id.value))

const rows = computed(() => (kind.value === 'income' ? incomeRows.value : expenseRows.value))
const total = computed(() => rows.value.reduce((sum, row) => sum + Number(row.amount || 0), 0))

// "Dec 15, 2026" for a paycheque an expense was paid from.
function incomeName(incomeId) {
  const income = incomes.value.find(i => i.id === incomeId)
  return income ? `${income.description}, ${shortDate(income.date)}` : ''
}

// ---- Downloads ----

const incomeColumns = [
  { header: 'Date', type: 'date', width: 14 },
  { header: 'Description', width: 28 },
  { header: 'Amount', type: 'money', width: 14 },
]

const expenseColumns = [
  { header: 'Date', type: 'date', width: 14 },
  { header: 'Description', width: 28 },
  { header: 'Amount', type: 'money', width: 14 },
]

// The download's date range: 'YYYY-MM-DD', or '' for no limit on that side.
const fromDate = ref('')
const toDate = ref('')

function inRange(row) {
  const date = String(row.date ?? '').slice(0, 10)
  return (!fromDate.value || date >= fromDate.value) && (!toDate.value || date <= toDate.value)
}

// One spreadsheet tab: date, description and amount, for the entries in the
// date range; for an income only the paycheques received.
function sheetFor(choice, name) {
  const [choiceKind, choiceId] = [choice.split(':')[0], Number(choice.split(':')[1])]

  if (choiceKind === 'income') {
    return {
      name,
      columns: incomeColumns,
      total: 'Amount',
      rows: incomeRowsFor(choiceId).filter(i => i.received && inRange(i)).map(i => [i.date, i.description, i.amount]),
    }
  }

  return {
    name,
    columns: expenseColumns,
    total: 'Amount',
    rows: expenseRowsFor(choiceKind, choiceId).filter(inRange).map(e => [e.date, e.description, e.amount]),
  }
}

// Every income, then every expense, in the dropdowns' order; ones with no entries left out.
const allSheets = computed(() =>
  [...incomeOptions.value, ...expenseGroups.value.flatMap(group => group.items)]
    .map(item => sheetFor(item.value, item.label))
    .filter(sheet => sheet.rows.length)
)

const accountName = computed(() => page.props.activeAccount?.description ?? '')
// e.g. "History - Mom & Dad - Hydro - Jan 1, 2026 to Dec 31, 2026.xlsx"
const rangeName = computed(() => {
  if (!fromDate.value && !toDate.value) return ''
  if (!toDate.value) return `from ${shortDate(fromDate.value)}`
  if (!fromDate.value) return `to ${shortDate(toDate.value)}`
  return `${shortDate(fromDate.value)} to ${shortDate(toDate.value)}`
})
const fileName = what => `History - ${[accountName.value, what, rangeName.value].filter(Boolean).join(' - ')}.xlsx`

// What Download saves: the item picked.
const shownSheet = computed(() => {
  if (!selected.value) return null
  const label = [...incomeOptions.value, ...expenseGroups.value.flatMap(group => group.items)]
    .find(item => item.value === selected.value)?.label ?? 'History'
  return sheetFor(selected.value, label)
})

function downloadShown() {
  downloadWorkbook(fileName(shownSheet.value.name), [shownSheet.value])
}

function downloadAll() {
  downloadWorkbook(fileName('All'), allSheets.value)
}

const money = value => '$' + Number(value ?? 0).toLocaleString('en-CA', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
const shortDate = value =>
  value ? new Date(String(value).slice(0, 10) + 'T00:00:00').toLocaleDateString('en-CA', { month: 'short', day: 'numeric', year: 'numeric' }) : ''
</script>

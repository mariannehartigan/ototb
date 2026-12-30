<template>
  <!-- Prototype: pick an income, bill or credit account and see every entry
       for it. Bills come from the expenses table; incomes from the incomes
       table; a credit account's from its balance history. -->
  <div class="incomePage historyPage">
    <h2 class="addIncomeTitle">History</h2>

    <!-- Pick from one of them: choosing in one clears the others. -->
    <div class="historyPickers">
      <div class="historyPicker">
        <label class="addIncomeLabel">Income</label>
        <select v-model="selectedIncome" @change="selectedExpense = ''; selectedCredit = ''">
          <option value="">--select--</option>
          <option v-for="item in incomeOptions" :key="item.value" :value="item.value">{{ item.label }}</option>
        </select>
      </div>

      <div class="historyPicker">
        <label class="addIncomeLabel">Bills</label>
        <select v-model="selectedExpense" @change="selectedIncome = ''; selectedCredit = ''">
          <option value="">--select--</option>
          <option v-for="item in billOptions" :key="item.value" :value="item.value">{{ item.label }}</option>
        </select>
      </div>

      <div class="historyPicker">
        <label class="addIncomeLabel">Credit accounts</label>
        <select v-model="selectedCredit" @change="selectedIncome = ''; selectedExpense = ''">
          <option value="">--select--</option>
          <option v-for="item in creditOptions" :key="item.value" :value="item.value">{{ item.label }}</option>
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
          <div>Received</div>
        </div>

        <div v-for="income in incomeRows" :key="income.id" class="historyRow historyIncomeRow incomeTableRow">
          <div>{{ shortDate(income.date) }}</div>
          <div>{{ income.description }}</div>
          <DollarAmount class="historyAmount" :amount="income.amount" commas />
          <div>{{ income.received ? 'yes' : '' }}</div>
        </div>
      </template>

      <!-- A credit account: every change of its balance. -->
      <template v-else-if="kind === 'credit'">
        <div class="historyRow historyCreditRow upcomingIncomeHeading">
          <div>Date</div>
          <div>What</div>
          <div class="historyAmount">Change</div>
          <div class="historyAmount">Balance</div>
        </div>

        <div v-for="entry in creditRows" :key="entry.id" class="historyRow historyCreditRow incomeTableRow">
          <div>{{ shortDate(entry.date) }}</div>
          <div class="historyWhat" :title="creditWhat(entry)">{{ creditWhat(entry) }}</div>
          <DollarAmount v-if="entry.change !== null" class="historyAmount" :amount="entry.change" commas />
          <div v-else class="historyAmount">Starting</div>
          <DollarAmount class="historyAmount" :amount="entry.amount" commas />
        </div>
      </template>

      <!-- A bill: its rows in the expenses table. -->
      <template v-else>
        <div class="historyRow upcomingIncomeHeading">
          <div>Date</div>
          <div>Description</div>
          <div class="historyAmount">Amount</div>
          <div>Paid</div>
        </div>

        <div v-for="expense in expenseRows" :key="expense.id" class="historyRow incomeTableRow">
          <div>{{ shortDate(expense.date) }}</div>
          <div>{{ expense.description }}</div>
          <DollarAmount class="historyAmount" :amount="expense.amount" commas />
          <div>{{ expense.paid ? 'yes' : '' }}</div>
        </div>
      </template>

      <p v-if="kind === 'credit' && loadingCredit" class="historyEmpty">Loading…</p>

      <p v-else-if="!rows.length" class="historyEmpty">Nothing yet.</p>

      <div v-else-if="kind === 'credit'" class="historyTotal">
        {{ rows.length }} {{ rows.length === 1 ? 'entry' : 'entries' }}, balance now {{ money(rows[0].amount) }}
      </div>

      <div v-else class="historyTotal">
        {{ rows.length }} {{ rows.length === 1 ? 'entry' : 'entries' }}, totalling {{ money(total) }}
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { downloadWorkbook } from '../xlsx.js'

const page = usePage()

const plannedIncomes = computed(() => page.props.plannedIncomes ?? [])
const bills = computed(() => page.props.plannedFixedExpenses ?? [])
const incomes = computed(() => page.props.incomes ?? [])
const expenses = computed(() => page.props.expenses ?? [])
const creditAccounts = computed(() => page.props.creditAccounts ?? [])

// What's chosen in each dropdown, as "kind:id", e.g. "income:3", "bill:4" or "credit:2".
const selectedIncome = ref('')
const selectedExpense = ref('')
const selectedCredit = ref('')
const selected = computed(() => selectedIncome.value || selectedExpense.value || selectedCredit.value)
const kind = computed(() => selected.value.split(':')[0])
const id = computed(() => Number(selected.value.split(':')[1]))

const byName = (a, b) => a.label.localeCompare(b.label)

const incomeOptions = computed(() =>
  plannedIncomes.value.map(i => ({ value: `income:${i.id}`, label: i.description })).sort(byName)
)

const billOptions = computed(() =>
  bills.value.map(b => ({ value: `bill:${b.id}`, label: b.description })).sort(byName)
)

// (In the order they were added, as on the Plan tab.)
const creditOptions = computed(() =>
  creditAccounts.value.map(a => ({ value: `credit:${a.id}`, label: a.description }))
)

// Each credit account's balance history (newest first), fetched the first
// time it's needed: { [account id]: rows }.
const creditHistories = ref({})
const loadingCredit = ref(false)

async function loadCredit(accountId) {
  if (!creditHistories.value[accountId]) {
    const { data } = await window.axios.get(`/account/${accountId}/history`)
    creditHistories.value = { ...creditHistories.value, [accountId]: data }
  }
  return creditHistories.value[accountId]
}

watch(selectedCredit, async choice => {
  if (!choice) return
  loadingCredit.value = true
  try {
    await loadCredit(Number(choice.split(':')[1]))
  } finally {
    loadingCredit.value = false
  }
})

const creditRowsFor = accountId => creditHistories.value[accountId] ?? []
const creditRows = computed(() => (kind.value === 'credit' ? creditRowsFor(id.value) : []))

// What a change was: why it happened (e.g. "Reconciled expense"), and its
// explanation, if there is one.
const creditWhat = entry => [entry.source, entry.note].filter(Boolean).join(': ') || (entry.change === null ? '' : 'Typed in')

const newestFirst = (a, b) => String(b.date).localeCompare(String(a.date)) || b.id - a.id

// The entries for a choice ("income:3" or "bill:4"), newest first.
function incomeRowsFor(incomeId) {
  return incomes.value.filter(i => i.planned_income_id === incomeId).sort(newestFirst)
}

function expenseRowsFor(choiceKind, choiceId) {
  if (choiceKind !== 'bill') return []
  return expenses.value.filter(e => e.planned_expense_id === choiceId).sort(newestFirst)
}

const incomeRows = computed(() => incomeRowsFor(id.value))
const expenseRows = computed(() => expenseRowsFor(kind.value, id.value))

const rows = computed(() => ({ income: incomeRows.value, credit: creditRows.value })[kind.value] ?? expenseRows.value)
const total = computed(() => rows.value.reduce((sum, row) => sum + Number(row.amount || 0), 0))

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

const creditColumns = [
  { header: 'Date', type: 'date', width: 14 },
  { header: 'What', width: 40 },
  { header: 'Change', type: 'money', width: 14 },
  { header: 'Balance', type: 'money', width: 14 },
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

  if (choiceKind === 'credit') {
    return {
      name,
      columns: creditColumns,
      total: 'Change',
      rows: creditRowsFor(choiceId).filter(inRange).map(e => [e.date, creditWhat(e), e.change, e.amount]),
    }
  }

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

// Every income, then every expense, then every credit account, in the
// dropdowns' order; ones with no entries left out. (A credit account's
// history counts once it's been fetched: Download all fetches them first.)
const allSheets = computed(() =>
  [...incomeOptions.value, ...billOptions.value, ...creditOptions.value]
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
  const label = [...incomeOptions.value, ...billOptions.value, ...creditOptions.value]
    .find(item => item.value === selected.value)?.label ?? 'History'
  return sheetFor(selected.value, label)
})

function downloadShown() {
  downloadWorkbook(fileName(shownSheet.value.name), [shownSheet.value])
}

async function downloadAll() {
  await Promise.all(creditAccounts.value.map(a => loadCredit(a.id)))
  downloadWorkbook(fileName('All'), allSheets.value)
}

import { dollarsWithCommas } from '../money.js'
const money = value => dollarsWithCommas(value)
const shortDate = value =>
  value ? new Date(String(value).slice(0, 10) + 'T00:00:00').toLocaleDateString('en-CA', { month: 'short', day: 'numeric', year: 'numeric' }) : ''
</script>

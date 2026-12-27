<template>
  <div class="current-container">

    <!-- One heading row for incomes and the expenses under them (they share
         the columns; an expense has no Remaining, an income has no account,
         preauthorized or manual, or notes). -->
    <div class="currentHeading currentGrid">
      <div>Rec'd/Paid</div>
      <div>Date</div>
      <div>Description</div>
      <div>Amount</div>
      <div>Remaining</div>
      <div>Account Taken From</div>
      <div>Preauthorized or Manual</div>
      <div>Notes</div>
    </div>

    <div v-for="income in incomesWithExpenses" :key="income.id">
      <!-- Each month starts with its name and e.g. "Rerun December's plan"
           (this month and later ones; not for a read-only account). -->
      <div v-if="monthStarts.has(income.id)" class="currentMonth">
        <span class="currentMonthName">{{ monthName(income.date) }}</span>
        <button
          v-if="!readonly && monthKey(income.date) >= thisMonth"
          type="button"
          class="current-redo hasTooltip"
          data-tooltip="Received income and paid expenses will not be affected"
          :disabled="rerunning !== null"
          @click="rerunMonth(monthKey(income.date))"
        >{{ rerunning === monthKey(income.date) ? 'Rerunning plan...' : `Rerun ${monthOnly(income.date)}'s plan` }}</button>
      </div>
      <CurrentIncomeReadUpdateDelete :income="income" class="currentIncomeRow" />
      <Draggable 
        v-model="income.expenses" 
        item-key="id"
        :group="{ name: 'expenses' }"
        animation = "200"
        :disabled="readonly"
        class="currentExpenseRow"
        @end = "onDragEnd"
      >
        <template #item="{ element }">
          <ExpenseReadUpdateDelete :expense="element" />
        </template>
      </Draggable>
      <!-- After a month's last income: its incomes' Remainings added up. -->
      <div v-if="monthTotals.has(income.id)" class="currentGrid currentMonthTotal">
        <div></div>
        <div></div>
        <div class="currentMonthTotalLabel">{{ monthOnly(income.date) }} total remaining</div>
        <div></div>
        <div class="currentMonthTotalAmount">{{ monthTotals.get(income.id).toFixed(2) }}</div>
      </div>
      <br />
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import Draggable from 'vuedraggable'
import CurrentIncomeReadUpdateDelete from './CurrentIncomeReadUpdateDelete.vue'
import ExpenseReadUpdateDelete from './ExpenseReadUpdateDelete.vue'

// Read-only accounts can't reorder expenses.
const readonly = computed(() => !!usePage().props.activeAccount?.readonly)

// "2026-12" for an income's date (as sent: "2026-12-15T00:00:00.000000Z").
const monthKey = date => String(date ?? '').slice(0, 7)
const monthName = date => new Date(`${monthKey(date)}-01T00:00:00`)
  .toLocaleString('en-CA', { month: 'long', year: 'numeric' })
// "December" for the Rerun button.
const monthOnly = date => new Date(`${monthKey(date)}-01T00:00:00`)
  .toLocaleString('en-CA', { month: 'long' })
const thisMonth = monthKey(new Date().toISOString())

// The first income of each month (the list is in date order).
const monthStarts = computed(() => {
  const starts = new Set()
  let month = null
  for (const income of incomesWithExpenses.value) {
    if (monthKey(income.date) !== month) starts.add(income.id)
    month = monthKey(income.date)
  }
  return starts
})

// Each month's Remainings added up, by the id of its last income.
const monthTotals = computed(() => {
  const totals = new Map()
  let month = null
  let lastId = null
  let sum = 0
  for (const income of incomesWithExpenses.value) {
    if (monthKey(income.date) !== month && lastId !== null) {
      totals.set(lastId, Math.round(sum * 100) / 100)
      sum = 0
    }
    month = monthKey(income.date)
    lastId = income.id
    sum += Number(income.remaining ?? 0)
  }
  if (lastId !== null) totals.set(lastId, Math.round(sum * 100) / 100)
  return totals
})

// Plans the month again straight away: its incomes not received and
// expenses not paid are taken out and planned again (see PlanController).
const rerunning = ref(null)
function rerunMonth(month) {
  rerunning.value = month
  router.post('/plan/redo', { month }, {
    preserveScroll: true,
    preserveState: true,
    onFinish: () => { rerunning.value = null },
  })
}

const incomesWithExpenses = ref(usePage().props.incomesWithExpenses.map(income => ({ ...income, expenses: [...income.expenses] })) )

watch(
  () => usePage().props.incomesWithExpenses,
  (val) => {
    incomesWithExpenses.value = val.map(c => ({ ...c }))
  }
)

function onDragEnd() {
  const newExpenseData = []
  incomesWithExpenses.value.forEach(income => {
    income.expenses.forEach((expense, index) => {
      newExpenseData.push({
        id: expense.id,
        position: index,
        income_id: income.id
      })
    })
  })
  router.put('/reorderexpenses', { expenses: newExpenseData })
}
</script>
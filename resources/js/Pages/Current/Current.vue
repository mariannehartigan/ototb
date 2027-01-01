<template>
  <div ref="box" v-more-below class="current-container" @scroll.passive="onScroll">

    <!-- Expanded: everything. Condensed: an income already received isn't
         shown, only what under it isn't paid yet (an income not received
         shows everything, as a bill is sometimes paid early). Remembered
         for next time. -->
    <!-- Stays at the top while the rest scrolls. -->
    <div class="currentTop">
    <div class="currentToolbar">
      <div class="currentViewToggle" role="group" aria-label="View">
        <button type="button" :class="{ active: !condensed }" :aria-pressed="!condensed" @click="pickView(false)">Expanded</button>
        <button type="button" :class="{ active: condensed }" :aria-pressed="condensed" @click="pickView(true)">Condensed</button>
      </div>
    </div>
    <!-- One heading row for incomes and the expenses under them (they share
         the columns; an expense has no Remaining, and its notes open on a
         line below it; an income has no account or preauthorized or
         manual). -->
    <div class="currentHeading currentGrid">
      <div>Date</div>
      <div>Description</div>
      <div>Amount</div>
      <div>From Account</div>
      <div title="Preauthorized or Manual">Preauth/Manual</div>
      <div>Remaining</div>
      <div></div>
      <div class="currentHeadingPaid">Rec'd/Paid</div>
    </div>
    </div>

    <!-- Expanded: each income with its expenses under it (they can be
         dragged to another income). -->
    <template v-if="!condensed">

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
      <!-- A card for each income: the income on a pale green band, its
           expenses under it. -->
      <div class="currentIncomeCard" :class="{ received: income.received }">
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
          <ExpenseReadUpdateDelete :expense="element" :income-received="!!income.received" />
        </template>
      </Draggable>
      </div>
      <!-- After a month's last income: its incomes' Remainings added up. -->
      <div v-if="monthTotals.has(income.id)" class="currentGrid currentMonthTotal">
        <div></div>
        <div class="currentMonthTotalLabel">{{ monthOnly(income.date) }} total remaining</div>
        <div></div>
        <div></div>
        <div></div>
        <DollarAmount class="currentMonthTotalAmount" :amount="monthTotals.get(income.id)" />
      </div>
    </div>
    </template>

    <!-- Condensed: first "Current pending bills", what's not paid yet
         under the incomes already received (not shown), in date order. Then
         each month's incomes not received yet, each with
         all its expenses under it as in Expanded, with no gaps. (These are
         not dragged: drag in Expanded.) -->
    <template v-else>
    <div class="currentStillToComeTitle" data-anchor="bills">Current pending bills</div>
    <!-- (Dragged into an order of its own; see stillToCome.) -->
    <Draggable
      v-model="orderedStillToCome"
      item-key="id"
      animation="200"
      :force-fallback="true"
      :disabled="readonly"
      @end="saveStillToComeOrder"
    >
      <template #item="{ element }">
        <div class="currentExpenseRow">
          <ExpenseReadUpdateDelete :expense="element" income-received />
        </div>
      </template>
    </Draggable>
    <p v-if="!stillToCome.length" class="currentStillToComeEmpty">Nothing to come out.</p>
    <!-- Under them: their amounts added up (in the Amount column). -->
    <div v-else class="currentGrid currentMonthTotal currentStillToComeTotal">
      <div class="currentStillToComeTotalLabel">Current pending bills total</div>
      <DollarAmount class="currentMonthTotalAmount" :amount="stillToComeTotal" />
    </div>


    <div v-for="month in condensedMonths" :key="month.key" class="currentCondensedMonth">
      <div class="currentMonth">
        <span class="currentMonthName">{{ monthName(month.first.date) }}</span>
        <button
          v-if="!readonly && monthKey(month.first.date) >= thisMonth"
          type="button"
          class="current-redo hasTooltip"
          data-tooltip="Received income and paid expenses will not be affected"
          :disabled="rerunning !== null"
          @click="rerunMonth(monthKey(month.first.date))"
        >{{ rerunning === monthKey(month.first.date) ? 'Rerunning plan...' : `Rerun ${monthOnly(month.first.date)}'s plan` }}</button>
      </div>
      <template v-for="row in month.rows" :key="row.kind + row.item.id">
        <CurrentIncomeReadUpdateDelete v-if="row.kind === 'income'" :income="row.item" class="currentIncomeRow" />
        <div v-else class="currentExpenseRow">
          <ExpenseReadUpdateDelete :expense="row.item" />
        </div>
      </template>
      <div class="currentGrid currentMonthTotal">
        <div></div>
        <div class="currentMonthTotalLabel">{{ monthOnly(month.last.date) }} total remaining</div>
        <div></div>
        <div></div>
        <div></div>
        <DollarAmount class="currentMonthTotalAmount" :amount="monthTotals.get(month.last.id)" />
      </div>
    </div>
    </template>
  </div>
</template>

<script setup>
import { computed, nextTick, onActivated, onBeforeUnmount, onDeactivated, onMounted, ref, watch } from 'vue'
import axios from 'axios'
import { router, usePage } from '@inertiajs/vue3'
import Draggable from 'vuedraggable'
import CurrentIncomeReadUpdateDelete from './CurrentIncomeReadUpdateDelete.vue'
import ExpenseReadUpdateDelete from './ExpenseReadUpdateDelete.vue'
// Expanded or Condensed (see the template and planView.js).
import { condensed, chooseView, autoState, useSaved, onSwitchBack } from './planView.js'

// Where it starts (when the Plan opens, and when a view is chosen with the
// buttons): Expanded with the first income with an expense not paid yet
// just under the headings (none: at the top); Condensed at the top, with
// "Current pending bills" first.
const box = ref(null)
function scrollToStart() {
  nextTick(() => {
    if (!box.value) return
    const income = !condensed.value
      && incomesWithExpenses.value.find(income => income.expenses.some(expense => !expense.paid))
    const row = income && box.value.querySelector(`[data-income-id="${income.id}"]`)
    if (!row) { box.value.scrollTop = 0; return }
    const below = box.value.querySelector('.currentTop').getBoundingClientRect().bottom
    const top = (row.closest('.currentIncomeCard') ?? row).getBoundingClientRect().top
    // (Right under the headings: the month's row above it is all under them,
    // not peeking out.)
    box.value.scrollTop += top - below
  })
}
function pickView(value) {
  chooseView(value)
  scrollToStart()
}

// Where it was left is kept on the server (for this person and account): the
// view, and the row at the top (each income and expense row, and "Bills to
// come out", has a data-anchor), with how far down that row the top was, so
// it's the same on another screen size. Opening the Plan goes back there;
// with nothing kept (or that row gone), it starts as above.
const accountId = () => usePage().props.activeAccount?.id
let shownAccount = null
let restoring = true

const headerBottom = () => box.value.querySelector('.currentTop').getBoundingClientRect().bottom

function topRow() {
  if (box.value.scrollTop < 1) return { anchor: 'top', fraction: 0 }
  const below = headerBottom()
  for (const row of box.value.querySelectorAll('[data-anchor]')) {
    const rect = row.getBoundingClientRect()
    if (rect.bottom > below) {
      return { anchor: row.dataset.anchor, fraction: rect.height ? (below - rect.top) / rect.height : 0 }
    }
  }
  return null
}

function scrollToRow(top) {
  if (top.anchor === 'top') {
    box.value.scrollTop = 0
    return true
  }
  const row = box.value.querySelector(`[data-anchor="${CSS.escape(top.anchor)}"]`)
  if (!row) return false
  const rect = row.getBoundingClientRect()
  // (A sliver of what's above it, less than its top gap, is left out: it'd
  // just be the edge of the month's row peeking out.)
  const shift = top.fraction * rect.height
  box.value.scrollTop += rect.top - headerBottom() + (shift < 0 && shift > -14 ? 0 : shift)
  return true
}

// Saved a moment after scrolling stops (and when the view changes).
let saveTimer = null
const payload = () => ({ condensed: condensed.value, auto: autoState(), top: topRow() })
function send() {
  clearTimeout(saveTimer)
  saveTimer = null
  if (!box.value || accountId() !== shownAccount) return
  axios.put(`/planview/${shownAccount}`, payload()).catch(() => {})
}
function save() {
  if (restoring) return
  clearTimeout(saveTimer)
  saveTimer = setTimeout(send, 800)
}
watch(condensed, save)

// Leaving the page (a refresh, or closing it) with a save still waiting.
function sendNow() {
  if (!saveTimer || !box.value || accountId() !== shownAccount) return
  clearTimeout(saveTimer)
  saveTimer = null
  const token = decodeURIComponent(document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/)?.[1] ?? '')
  fetch(`/planview/${shownAccount}`, {
    method: 'PUT',
    keepalive: true,
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify(payload()),
  }).catch(() => {})
}

onMounted(async () => {
  shownAccount = accountId()
  window.addEventListener('pagehide', sendNow)
  onSwitchBack(scrollToStart)
  let saved = null
  try {
    saved = shownAccount && (await axios.get(`/planview/${shownAccount}`)).data.planView
  } catch {
    // Not kept: it starts as usual.
  }
  if (!box.value) return
  const stillThere = saved ? useSaved(saved) : false
  await nextTick()
  if (!(stillThere && saved.top && scrollToRow(saved.top))) scrollToStart()
  // (After the scroll it makes.)
  setTimeout(() => { restoring = false }, 100)
})

// Another of the Plan's tabs shown (Reconcile Expense, Add Income/Expense)
// and Cash Flow again: just where it was.
// (Noted as it scrolls: once another tab shows, it's off the page, at 0.)
let scrolledTo = null
let away = false
function onScroll() {
  if (!away && box.value?.isConnected) scrolledTo = box.value.scrollTop
  save()
}
onDeactivated(() => { away = true })
onActivated(async () => {
  away = false
  if (scrolledTo === null || !box.value) return
  restoring = true
  await nextTick()
  box.value.scrollTop = scrolledTo
  setTimeout(() => { restoring = false }, 100)
})

onBeforeUnmount(() => {
  window.removeEventListener('pagehide', sendNow)
  onSwitchBack(null)
  if (saveTimer) send()
})

// Rows in date order (an income before its expenses on the same day;
// otherwise in the Expanded order).
const day = date => String(date).slice(0, 10)
const byDate = rows => rows
  .map((row, index) => ({ ...row, index }))
  .sort((a, b) => a.day.localeCompare(b.day) || a.order - b.order || a.index - b.index)

// Condensed, "Current pending bills": what's not paid yet under the
// incomes already received.
const stillToCome = computed(() => byDate(incomesWithExpenses.value
  .filter(income => income.received)
  .flatMap(income => income.expenses.filter(expense => !expense.paid))
  .map(expense => ({ item: expense, day: day(expense.date), order: 1 })))
  .map(row => row.item))

// Their amounts added up (to the cent).
const stillToComeTotal = computed(() => Math.round(stillToCome.value
  .reduce((sum, expense) => sum + (Number(expense.amount) || 0) * 100, 0)) / 100)

// Dragged into an order of their own (each bill's still_to_come_position).
// One not dragged yet goes by its date: just after the last bill on or
// before its date (none: at the top).
const stillToComeInOrder = computed(() => {
  const placed = stillToCome.value
    .filter(expense => expense.still_to_come_position != null)
    .sort((a, b) => a.still_to_come_position - b.still_to_come_position)
  if (!placed.length) return stillToCome.value
  const list = [...placed]
  for (const expense of stillToCome.value) {
    if (expense.still_to_come_position != null) continue
    let at = 0
    list.forEach((other, index) => { if (day(other.date) <= day(expense.date)) at = index + 1 })
    list.splice(at, 0, expense)
  }
  return list
})
const orderedStillToCome = ref([])

// Saves the new order (all of the list, top first).
function saveStillToComeOrder(event) {
  if (event.oldIndex === event.newIndex) return
  router.put('/stilltocomeorder', { ids: orderedStillToCome.value.map(expense => expense.id) }, {
    preserveScroll: true,
    preserveState: true,
  })
}

// Condensed, under the headings: each month with incomes not received yet,
// each of those incomes with all its expenses under it, as in Expanded (in
// date order of the incomes). (Its total: all the month's incomes', as in
// Expanded.)
const condensedMonths = computed(() => {
  const months = []
  for (const income of incomesWithExpenses.value) {
    const key = monthKey(income.date)
    let month = months.at(-1)
    if (month?.key !== key) {
      month = { key, first: null, last: income, rows: [] }
      months.push(month)
    }
    month.last = income
    if (income.received) continue
    month.first ??= income
    month.rows.push({ kind: 'income', item: income })
    for (const expense of income.expenses) {
      month.rows.push({ kind: 'expense', item: expense })
    }
  }
  return months.filter(month => month.first)
})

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

// (Here, after incomesWithExpenses, which it's made from.)
watch(stillToComeInOrder, list => { orderedStillToCome.value = [...list] }, { immediate: true })

// (Not when it was let go where it started: a click or a nudge isn't a move.)
function onDragEnd(event) {
  if (event.from === event.to && event.oldIndex === event.newIndex) return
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
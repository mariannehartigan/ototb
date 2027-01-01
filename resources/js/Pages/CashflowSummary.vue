<template>
  <!-- Income & Expenses, across the bottom: Income minus bills. From this month
       on, each month's income less its bills (and the tithe, when it's on),
       as the incomes and bills stand, changes that take effect later
       included (CashflowSummaryController): e.g. January +$7,228.34, green
       (red when below nothing). Hovered (or focused), how it's worked out,
       and what's different from the month before (e.g. a third pay, a bill
       gone up).
       8 months to start; how many months or years is chosen in its title
       bar, and remembered. Months: side by side, more than fit scrolling
       sideways; years: twelve to a row, scrolling up and down, as tall as
       the bar along its top is dragged. -->
  <section class="dataBox cashflowSummary">
    <!-- Years: along its top (in the gap above it, unseen but for the
         cursor), a bar to drag for more rows in sight: no fewer than one, no
         more than there are. -->
    <div
      v-if="byYear"
      class="cashflowSummaryGrip"
      role="separator"
      aria-orientation="horizontal"
      aria-label="Drag to make Income minus bills taller or shorter"
      title="Drag to make it taller or shorter"
      tabindex="0"
      @pointerdown="startDrag"
      @keydown.up.prevent="nudge(1)"
      @keydown.down.prevent="nudge(-1)"
    />
    <div class="dataBoxTitle">
      <h3>Income minus bills</h3>
      <label class="cashflowSummaryHow">
        Show
        <input v-model.number="count" type="number" min="1" :max="unit === 'years' ? 10 : 120" class="cashflowSummaryCount" aria-label="How many" />
        <select v-model="unit" aria-label="Months or years">
          <option value="months">{{ count === 1 ? 'month' : 'months' }}</option>
          <option value="years">{{ count === 1 ? 'year' : 'years' }}</option>
        </select>
      </label>
    </div>
    <div class="cashflowSummaryBody">
      <p v-if="failed" class="cashflowSummaryNote">Couldn't work them out just now.</p>
      <p v-else-if="!months.length" class="cashflowSummaryNote">Working them out...</p>
      <div v-else ref="list" class="cashflowSummaryRow" :class="{ loading, byYear }" :style="byYear && height ? { height: height + 'px' } : null">
        <div v-for="month in cards" :key="month.month" class="cashflowMonth">
          <div class="cashflowMonthName">{{ month.label }}</div>
          <div
            class="cashflowMonthLeft"
            :class="month.left < 0 ? 'negative' : 'positive'"
            tabindex="0"
            @mouseenter="show(month, $event)"
            @focus="show(month, $event)"
            @mouseleave="hovered = null"
            @blur="hovered = null"
          >{{ signed(month.left) }}</div>
        </div>
      </div>
    </div>
    <!-- How it's worked out: over the page (so the row's scrolling doesn't
         cut it off), above the amount. -->
    <div v-if="hovered" class="cashflowWorking" role="tooltip" :style="hovered.place">
      <div>Income</div><div>{{ dollarsWithCommas(hovered.month.income) }}</div>
      <div>− Bills</div><div>{{ dollarsWithCommas(hovered.month.bills) }}</div>
      <template v-if="tithing"><div>− Tithe</div><div>{{ dollarsWithCommas(hovered.month.tithe) }}</div></template>
      <div class="cashflowWorkingResult">=</div><div class="cashflowWorkingResult">{{ signed(hovered.month.left) }}</div>
      <!-- What's different from the month before, and how much it changes
           what's left. -->
      <template v-if="hovered.month.changes?.length">
        <div class="cashflowWorkingSince">Since {{ lastMonthName(hovered.month.month) }}:</div>
        <template v-for="(change, c) in hovered.month.changes" :key="c">
          <div class="cashflowWorkingChange">{{ change.name }} <span class="cashflowWorkingWhat">({{ change.what }})</span></div>
          <div :class="change.effect < 0 ? 'cashflowWorkingDown' : 'cashflowWorkingUp'">{{ signed(change.effect) }}</div>
        </template>
      </template>
    </div>
  </section>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { dollarsWithCommas } from '../money.js'
import { CASHFLOW_KEPT, fetchCashflow, keptCashflow } from '../cashflowData.js'

const KEPT = CASHFLOW_KEPT
const kept = (() => { try { return JSON.parse(localStorage.getItem(KEPT) ?? 'null') } catch { return null } })()
const count = ref(kept?.count ?? 8)
const unit = ref(kept?.unit === 'years' ? 'years' : 'months')
const months = ref([])
const tithing = ref(false)
const loading = ref(false)
const failed = ref(false)

// Months or years changed: the number made the same length, about (8
// months -> 1 year; 2 years -> 24 months).
watch(unit, (now, before) => {
  const n = Math.max(1, Math.floor(Number(count.value) || 1))
  if (now === 'years' && before === 'months') count.value = Math.min(10, Math.max(1, Math.round(n / 12)))
  if (now === 'months' && before === 'years') count.value = Math.min(120, n * 12)
})

// How many months that is (1 to 120).
const monthCount = computed(() => {
  const n = Math.max(1, Math.floor(Number(count.value) || 1))
  return Math.min(120, unit.value === 'years' ? n * 12 : n)
})

// (Fetched ahead, cashflowData.js: shown straight away, then fetched
// again quietly.)
const accountId = () => usePage().props.activeAccount?.id ?? null
const ahead = keptCashflow(accountId(), monthCount.value)
if (ahead) {
  months.value = ahead.months
  tithing.value = ahead.tithing
}

let asked = 0
async function load() {
  const mine = ++asked
  loading.value = !months.value.length || mine > 1
  try {
    const data = await fetchCashflow(accountId(), monthCount.value)
    if (mine !== asked) return
    months.value = data.months
    tithing.value = data.tithing
    failed.value = false
  } catch {
    if (mine === asked) failed.value = true
  } finally {
    if (mine === asked) loading.value = false
  }
}

// (Typed in: a moment after the last key.)
let timer = null
const loadSoon = () => { clearTimeout(timer); timer = setTimeout(load, 350) }
onBeforeUnmount(() => clearTimeout(timer))

watch(monthCount, () => {
  localStorage.setItem(KEPT, JSON.stringify({ count: count.value, unit: unit.value }))
  loadSoon()
})
// An income, bill or the tithe setting changed (or another account shown):
// worked out again.
const page = usePage()
watch(() => [page.props.plannedIncomes, page.props.plannedFixedExpenses, page.props.settings, page.props.activeAccount?.id], loadSoon, { deep: true })
load()

// "2027-01" -> "January" (this year), else "January 2028".
const monthName = key => {
  const [year, month] = key.split('-').map(Number)
  const options = year === new Date().getFullYear() ? { month: 'long' } : { month: 'long', year: 'numeric' }
  return new Date(year, month - 1, 1).toLocaleDateString('en-CA', options)
}

// The month before it: "December" (this year), else "December 2026".
const lastMonthName = key => {
  const [year, month] = key.split('-').map(Number)
  const before = new Date(year, month - 2, 1)
  return monthName(before.getFullYear() + '-' + String(before.getMonth() + 1).padStart(2, '0'))
}

// ---- Years: twelve to a row, one under the other ----
// (Scrolling up and down; as tall as the bar above it is dragged, no less
// than a row, remembered.)
const byYear = computed(() => unit.value === 'years')
const list = ref(null)
const HEIGHT = 'cashflowSummaryHeight'
const height = ref(Number(localStorage.getItem(HEIGHT)) || 0)
// One row's height (with the room under it), and the most: all of them (no
// more than 70% of the page).
const oneRow = () => {
  const card = list.value?.querySelector('.cashflowMonth')
  return card ? card.offsetHeight + 6 : 60
}
const allRows = () => {
  const cards = list.value?.querySelectorAll('.cashflowMonth')
  if (!cards?.length) return oneRow()
  return cards[cards.length - 1].getBoundingClientRect().bottom - cards[0].getBoundingClientRect().top + 6
}
const most = () => Math.max(oneRow(), Math.min(allRows(), window.innerHeight * 0.7))
const fit = value => Math.round(Math.min(most(), Math.max(oneRow(), value)))
// (A row to start, or what was kept, once the cards are there.)
watch([byYear, () => months.value.length], async () => {
  if (!byYear.value) return
  await nextTick()
  height.value = fit(height.value || oneRow())
})
function keep() { localStorage.setItem(HEIGHT, String(height.value)) }
function startDrag(event) {
  event.preventDefault()
  const startY = event.clientY
  const startHeight = list.value?.offsetHeight ?? height.value
  const move = e => { height.value = fit(startHeight + (startY - e.clientY)) }
  const stop = () => {
    window.removeEventListener('pointermove', move)
    window.removeEventListener('pointerup', stop)
    keep()
  }
  window.addEventListener('pointermove', move)
  window.addEventListener('pointerup', stop)
}
// (Up and down arrows on the bar: a row at a time.)
function nudge(rows) {
  height.value = fit((list.value?.offsetHeight ?? height.value) + rows * oneRow())
  keep()
}

// Each month, with its name.
const cards = computed(() => months.value.map(month => ({ ...month, label: monthName(month.month) })))

// "+$7,228.34", "−$120.50".
const signed = amount => (amount < 0 ? '−' : '+') + dollarsWithCommas(Math.abs(amount))

// The amount hovered, and where its working goes: just above it.
const hovered = ref(null)
function show(month, event) {
  const place = event.currentTarget.getBoundingClientRect()
  hovered.value = { month, place: { left: place.left + place.width / 2 + 'px', top: place.top + 'px' } }
}
</script>

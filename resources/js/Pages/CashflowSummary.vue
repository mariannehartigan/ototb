<template>
  <!-- Income & Expenses, across the bottom: Income - Bills. From this month
       on, each month's income less its bills (and the tithe, when it's on),
       as the incomes and bills stand, changes that take effect later
       included (CashflowSummaryController): e.g. January +$7,228.34, green
       (red when below nothing). Hovered (or focused), how it's worked out,
       and what's different from the month before (e.g. a third pay, a bill
       gone up).
       8 months to start; how many months or years is chosen in its title
       bar, and remembered. More than fit: it scrolls sideways. -->
  <section class="dataBox cashflowSummary">
    <div class="dataBoxTitle">
      <h3>Income - Bills</h3>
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
      <div v-else class="cashflowSummaryRow" :class="{ loading }">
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
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import axios from 'axios'
import { dollarsWithCommas } from '../money.js'

const KEPT = 'cashflowSummaryLength'
const kept = (() => { try { return JSON.parse(localStorage.getItem(KEPT) ?? 'null') } catch { return null } })()
const count = ref(kept?.count ?? 8)
const unit = ref(kept?.unit === 'years' ? 'years' : 'months')
const months = ref([])
const tithing = ref(false)
const loading = ref(false)
const failed = ref(false)

// How many months that is (1 to 120).
const monthCount = computed(() => {
  const n = Math.max(1, Math.floor(Number(count.value) || 1))
  return Math.min(120, unit.value === 'years' ? n * 12 : n)
})

let asked = 0
async function load() {
  const mine = ++asked
  loading.value = true
  try {
    const { data } = await axios.get('/cashflowsummary', { params: { months: monthCount.value } })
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

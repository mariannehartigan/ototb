<template>
  <!-- The Budget tab, across the bottom: Amount available for budget, from
       Income & Expenses (CashflowSummaryController::available). For a
       budget kept in cash, where money's there only once a pay has come in:
       month by month (as Income minus bills is on Income & Expenses, from
       this month on, how many chosen in its title bar and remembered), each
       day a pay comes in and what's there to budget then (that pay less its
       tithe, then the bills the Plan pays from it), the month's total at the
       bottom. Hovered (or focused), an amount shows how it's worked out. (A
       month the Plan isn't made for yet: estimated from Income & Expenses,
       and says so.) -->
  <section class="dataBox budgetAvailable">
    <div class="dataBoxTitle">
      <h3>Amount available for budget</h3>
      <label class="cashflowSummaryHow">
        Show
        <input v-model.number="count" type="number" min="1" max="24" class="cashflowSummaryCount" aria-label="How many months" />
        {{ count === 1 ? 'month' : 'months' }}
      </label>
    </div>
    <div class="cashflowSummaryBody">
      <p v-if="failed" class="cashflowSummaryNote">Couldn't work it out just now.</p>
      <p v-else-if="!months.length" class="cashflowSummaryNote">Working it out...</p>
      <div v-else class="cashflowSummaryRow budgetAvailableRow" :class="{ loading }">
        <div v-for="month in months" :key="month.month" class="cashflowMonth budgetAvailableCard">
          <div class="cashflowMonthName">{{ monthName(month.month) }}</div>
          <div v-if="month.estimated" class="budgetAvailableEstimated" title="The Plan isn't made for this month yet: worked out from Income & Expenses">Estimated</div>
          <p v-if="!month.days.length" class="cashflowSummaryNote budgetAvailableNone">No pay comes in</p>
          <!-- Each day a pay comes in: its date, and what's there to budget. -->
          <div v-for="day in month.days" :key="day.date" class="budgetAvailableDay">
            <div class="budgetAvailableDate">{{ niceDate(day.date) }}</div>
            <div
              class="budgetAvailableAmount"
              :class="{ negative: day.available < 0 }"
              tabindex="0"
              @mouseenter="show({ day }, $event)"
              @focus="show({ day }, $event)"
              @mouseleave="hovered = null"
              @blur="hovered = null"
            >{{ dollars(day.available) }}</div>
          </div>
          <div class="budgetAvailableDay budgetAvailableTotal">
            <div class="budgetAvailableDate">Total</div>
            <div
              class="budgetAvailableAmount"
              :class="{ negative: month.total < 0 }"
              tabindex="0"
              @mouseenter="show({ month }, $event)"
              @focus="show({ month }, $event)"
              @mouseleave="hovered = null"
              @blur="hovered = null"
            >{{ dollars(month.total) }}</div>
          </div>
        </div>
      </div>
    </div>
    <!-- How it's worked out: over the page (so the row's scrolling doesn't
         cut it off), above the amount. A day: its pay, less its tithe, then
         each bill paid from it. The total: each day's added up. -->
    <div v-if="hovered" class="cashflowWorking" role="tooltip" :style="hovered.place">
      <template v-if="hovered.day">
        <template v-for="(income, i) in hovered.day.incomes" :key="'i' + i">
          <div>{{ income.name || 'Pay' }}</div><div>{{ dollars(income.amount) }}</div>
        </template>
        <template v-if="tithing && hovered.day.tithe">
          <div>− Tithe</div><div>{{ dollars(hovered.day.tithe) }}</div>
        </template>
        <template v-for="(bill, b) in hovered.day.bills" :key="'b' + b">
          <div>− {{ bill.name }} <span class="cashflowWorkingWhat">({{ niceDate(bill.date) }})</span></div><div>{{ dollars(bill.amount) }}</div>
        </template>
        <div v-if="!hovered.day.bills.length" class="budgetAvailableNoBills">No bills paid from this pay</div>
        <div class="cashflowWorkingResult">=</div><div class="cashflowWorkingResult">{{ dollars(hovered.day.available) }}</div>
      </template>
      <template v-else>
        <template v-for="day in hovered.month.days" :key="day.date">
          <div>{{ niceDate(day.date) }}</div><div>{{ dollars(day.available) }}</div>
        </template>
        <template v-if="unpaid(hovered.month)">
          <div>− Bills with no pay to come from</div><div>{{ dollars(unpaid(hovered.month)) }}</div>
        </template>
        <div class="cashflowWorkingResult">Total</div><div class="cashflowWorkingResult">{{ dollars(hovered.month.total) }}</div>
      </template>
    </div>
  </section>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import axios from 'axios'
import { dollarsWithCommas } from '../money.js'
import { shortDate } from '../shortDate.js'

const page = usePage()

// How many months (8 to start; remembered on this computer).
const KEPT = 'budgetAvailableMonths'
const count = ref(Number(localStorage.getItem(KEPT)) || 8)
const monthCount = computed(() => Math.min(24, Math.max(1, Math.floor(Number(count.value) || 1))))

const months = ref([])
const tithing = ref(false)
const loading = ref(false)
const failed = ref(false)

let asked = 0
async function load() {
  const mine = ++asked
  loading.value = true
  try {
    const { data } = await axios.get('/budgetavailable', { params: { months: monthCount.value } })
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
watch(monthCount, n => {
  localStorage.setItem(KEPT, String(n))
  loadSoon()
})
// An income, bill or the tithe setting changed (or another account shown):
// worked out again.
watch(() => [page.props.plannedIncomes, page.props.plannedFixedExpenses, page.props.settings, page.props.activeAccount?.id], loadSoon, { deep: true })
load()

const dollars = amount => (amount < 0 ? '−' : '') + dollarsWithCommas(Math.abs(amount))
const niceDate = date => shortDate(new Date(`${date}T00:00:00`))
// "2027-01" -> "January" (this year), else "January 2028".
const monthName = key => {
  const [year, month] = key.split('-').map(Number)
  const options = year === new Date().getFullYear() ? { month: 'long' } : { month: 'long', year: 'numeric' }
  return new Date(year, month - 1, 1).toLocaleDateString('en-CA', options)
}
// (Bills in a month with no pay to come from: what the total is short by.)
const unpaid = month => Math.round((month.days.reduce((sum, day) => sum + day.available, 0) - month.total) * 100) / 100

// The amount hovered, and where its working goes: just above it.
const hovered = ref(null)
function show(what, event) {
  const place = event.currentTarget.getBoundingClientRect()
  hovered.value = { ...what, place: { left: place.left + place.width / 2 + 'px', top: place.top + 'px' } }
}
</script>

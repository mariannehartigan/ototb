<template>
  <!-- The Budget tab, across the bottom: Amount available for budget, in a
       month (this one to start; ‹ › for the one before or after), from
       Income & Expenses (CashflowSummaryController::available). For a budget
       kept in cash, where money's there only once a pay has come in: each
       day a pay comes in, that pay less its tithe and the bills the Plan
       pays from it, clicked open to show them; then the month's total. (A
       month the Plan isn't made for yet: estimated from Income & Expenses,
       and says so.) -->
  <section class="dataBox budgetAvailable">
    <div class="dataBoxTitle">
      <h3>Amount available for budget</h3>
      <div class="budgetAvailableMonth">
        <button type="button" class="budgetAvailableStep" title="The month before" aria-label="The month before" @click="step(-1)">‹</button>
        <span class="budgetAvailableMonthName">{{ monthName }}</span>
        <button type="button" class="budgetAvailableStep" title="The month after" aria-label="The month after" @click="step(1)">›</button>
      </div>
    </div>
    <div class="budgetAvailableBody" :class="{ loading }">
      <p v-if="failed" class="cashflowSummaryNote">Couldn't work it out just now.</p>
      <p v-else-if="!data" class="cashflowSummaryNote">Working it out...</p>
      <p v-else-if="!data.days.length" class="cashflowSummaryNote">No pay comes in this month.</p>
      <template v-else>
        <p v-if="data.estimated" class="cashflowSummaryNote budgetAvailableEstimated">Estimated: the Plan isn't made for this month yet.</p>
        <div v-for="day in data.days" :key="day.date" class="budgetAvailableDay">
          <button
            type="button"
            class="budgetAvailableLine"
            :aria-expanded="open.includes(day.date)"
            @click="toggle(day.date)"
          >
            <div class="budgetAvailableDate">{{ niceDate(day.date) }}</div>
            <div class="budgetAvailableWhat">
              {{ day.incomes.map(income => income.name).join(', ') }} {{ dollars(day.income) }}
              <span class="budgetAvailableLess">− bills {{ dollars(day.billed) }}<template v-if="data.tithing"> − tithe {{ dollars(day.tithe) }}</template></span>
            </div>
            <div class="budgetAvailableAmount" :class="{ negative: day.available < 0 }">{{ dollars(day.available) }}</div>
            <div class="budgetAvailableGlyph" aria-hidden="true">{{ open.includes(day.date) ? '▾' : '▸' }}</div>
          </button>
          <div v-if="open.includes(day.date)" class="budgetAvailableBills">
            <div v-for="(income, i) in day.incomes" :key="'i' + i" class="budgetAvailableBill">
              <div>{{ niceDate(day.date) }}</div>
              <div>{{ income.name }}</div>
              <div class="budgetAvailableBillAmount">{{ dollars(income.amount) }}</div>
            </div>
            <div v-if="data.tithing && day.tithe" class="budgetAvailableBill">
              <div></div>
              <div>Tithe</div>
              <div class="budgetAvailableBillAmount">−{{ dollars(day.tithe) }}</div>
            </div>
            <div v-for="(bill, i) in day.bills" :key="'b' + i" class="budgetAvailableBill">
              <div>{{ niceDate(bill.date) }}</div>
              <div>{{ bill.name }}</div>
              <div class="budgetAvailableBillAmount">−{{ dollars(bill.amount) }}</div>
            </div>
            <p v-if="!day.bills.length" class="cashflowSummaryNote">No bills paid from this pay.</p>
          </div>
        </div>
        <div class="budgetAvailableTotal">
          <div class="budgetAvailableDate"></div>
          <div class="budgetAvailableWhat">Total budget available</div>
          <div class="budgetAvailableAmount" :class="{ negative: data.total < 0 }">{{ dollars(data.total) }}</div>
          <div class="budgetAvailableGlyph"></div>
        </div>
      </template>
    </div>
  </section>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import axios from 'axios'
import { dollarsWithCommas } from '../money.js'
import { shortDate } from '../shortDate.js'

const page = usePage()

// The month shown: this one to start.
const thisMonth = () => { const d = new Date(); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}` }
const month = ref(thisMonth())
function step(by) {
  const [y, m] = month.value.split('-').map(Number)
  const d = new Date(y, m - 1 + by, 1)
  month.value = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`
}
const monthName = computed(() => {
  const [y, m] = month.value.split('-').map(Number)
  return new Date(y, m - 1, 1).toLocaleDateString('en-CA', { month: 'long', year: 'numeric' })
})

const data = ref(null)
const loading = ref(false)
const failed = ref(false)
const open = ref([])
const toggle = date => { open.value = open.value.includes(date) ? open.value.filter(d => d !== date) : [...open.value, date] }

let asked = 0
async function load() {
  const mine = ++asked
  loading.value = true
  try {
    const { data: got } = await axios.get('/budgetavailable', { params: { month: month.value } })
    if (mine !== asked) return
    data.value = got
    failed.value = false
  } catch {
    if (mine === asked) failed.value = true
  } finally {
    if (mine === asked) loading.value = false
  }
}
watch(month, () => { open.value = []; load() })
// An income, bill or the tithe setting changed (or another account shown):
// worked out again.
let timer = null
watch(() => [page.props.plannedIncomes, page.props.plannedFixedExpenses, page.props.settings, page.props.activeAccount?.id], () => {
  clearTimeout(timer)
  timer = setTimeout(load, 350)
}, { deep: true })
load()

const dollars = amount => dollarsWithCommas(amount)
const niceDate = date => shortDate(new Date(`${date}T00:00:00`))
</script>

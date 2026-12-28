<template>
  <!-- The Graphs tab (below Spreadsheets): four graphs, two by two. Clicking
       one (or its ⤢) shows it on its own, the whole width; "All graphs" (or
       Esc) goes back. -->
  <div class="incomePage graphsPage">
    <h2 class="addIncomeTitle">Graphs</h2>

    <!-- What the months shown are, for the graphs by month and the breakdown. -->
    <div class="graphRange">
      <label class="addIncomeLabel" for="graphRange">Show</label>
      <select id="graphRange" v-model="range">
        <option value="12">Last 12 months</option>
        <option value="24">Last 2 years</option>
        <option value="all">All</option>
      </select>
    </div>

    <div class="graphCards" :class="{ graphCardsOne: expanded }">
      <section
        v-show="!expanded || expanded === 'monthly'"
        class="graph graphCard"
        :class="{ graphCardExpanded: expanded === 'monthly' }"
        @click="expand('monthly', $event)"
      >
        <div class="graphHeader">
          <div>
            <h3 class="graphTitle">Income minus spending monthly</h3>
          </div>
          <div class="graphHeaderRight">
            <button v-if="expanded === 'monthly'" type="button" class="addIncomeButton" @click="expanded = null">← All graphs</button>
            <button v-else type="button" class="graphExpand" title="Show it bigger" aria-label="Show it bigger" @click="expanded = 'monthly'"><svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M9.5 2.5h4v4M13.5 2.5 9 7M6.5 13.5h-4v-4M2.5 13.5 7 9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg></button>
          </div>
        </div>

        <p v-if="netLoading" class="historyEmpty">Loading…</p>
        <p v-else-if="!netShown.length" class="historyEmpty">No balances yet: add a bank account to see this.</p>

        <LineChart
          :height="chartHeight"
          v-else
          red-below-zero
          :months="netShown.map(m => m.month)"
          :values="netShown.map(m => m.net)"
          :so-far="netShown[netShown.length - 1].so_far"
          :label="`Line graph of income minus spending for ${netShown.length} months`"
        >
          <template #tooltip="{ index }">
            <div class="graphTooltipMonth">{{ monthName(netShown[index].month, netShown[index].so_far) }}</div>
            <div class="graphTooltipRow"><div>Income</div><div>{{ money(netShown[index].income) }}</div></div>
            <div class="graphTooltipRow"><div>Spending</div><div>{{ money(netShown[index].spending) }}</div></div>
            <div class="graphTooltipRow graphTooltipNet"><div>Income − spending</div><div>{{ money(netShown[index].net) }}</div></div>
          </template>
        </LineChart>
      </section>

      <section
        v-show="!expanded || expanded === 'debts'"
        class="graph graphCard"
        :class="{ graphCardExpanded: expanded === 'debts' }"
        @click="expand('debts', $event)"
      >
        <div class="graphHeader">
          <div>
            <h3 class="graphTitle">Debts over time</h3>
          </div>
          <div class="graphHeaderRight">
            <button v-if="expanded === 'debts'" type="button" class="addIncomeButton" @click="expanded = null">← All graphs</button>
            <button v-else type="button" class="graphExpand" title="Show it bigger" aria-label="Show it bigger" @click="expanded = 'debts'"><svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M9.5 2.5h4v4M13.5 2.5 9 7M6.5 13.5h-4v-4M2.5 13.5 7 9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg></button>
          </div>
        </div>

        <p v-if="debtLoading" class="historyEmpty">Loading…</p>
        <p v-else-if="!debts.length" class="historyEmpty">No debts yet: add a credit account or a mortgage to see this.</p>

        <template v-else>
          <!-- Which debts count (all of them to start with). -->
          <div class="graphDebtPicker">
            <label v-for="debt in debts" :key="debt.key" class="graphDebt">
              <input type="checkbox" :checked="!off.includes(debt.key)" @change="toggle(debt.key)" />
              <div>{{ debt.name }}</div>
              <div class="graphDebtNow">{{ money(debt.values[debt.values.length - 1]) }}{{ debt.estimated ? ' (estimated)' : '' }}</div>
            </label>
            <div class="graphDebtAll">
              <button type="button" class="addIncomeButton" @click="off = []">All</button>
              <button type="button" class="addIncomeButton" @click="off = debts.map(d => d.key)">None</button>
            </div>
          </div>

          <p v-if="!picked.length" class="historyEmpty">Tick a debt to see it.</p>

          <LineChart
            :height="chartHeight"
            v-else
            :months="debtMonths"
            :values="debtTotals"
            so-far
            :label="`Line graph of total debts for ${debtMonths.length} months`"
          >
            <template #tooltip="{ index }">
              <div class="graphTooltipMonth">{{ monthName(debtMonths[index], index === debtMonths.length - 1) }}</div>
              <div v-for="debt in byAmountAt(index)" :key="debt.key" class="graphTooltipRow">
                <div>{{ debt.name }}</div><div>{{ money(debt.shownValues[index]) }}</div>
              </div>
              <div class="graphTooltipRow graphTooltipNet"><div>Total</div><div>{{ money(debtTotals[index]) }}</div></div>
            </template>
          </LineChart>
        </template>
      </section>

      <section
        v-show="!expanded || expanded === 'yearly'"
        class="graph graphCard"
        :class="{ graphCardExpanded: expanded === 'yearly' }"
        @click="expand('yearly', $event)"
      >
        <div class="graphHeader">
          <div>
            <h3 class="graphTitle">Income minus spending yearly</h3>
          </div>
          <div class="graphHeaderRight">
            <button v-if="expanded === 'yearly'" type="button" class="addIncomeButton" @click="expanded = null">← All graphs</button>
            <button v-else type="button" class="graphExpand" title="Show it bigger" aria-label="Show it bigger" @click="expanded = 'yearly'"><svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M9.5 2.5h4v4M13.5 2.5 9 7M6.5 13.5h-4v-4M2.5 13.5 7 9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg></button>
          </div>
        </div>

        <p v-if="netLoading" class="historyEmpty">Loading…</p>
        <p v-else-if="!years.length" class="historyEmpty">No balances yet: add a bank account to see this.</p>

        <BarChart
          :height="chartHeight"
          v-else
          :labels="years.map(y => y.year)"
          :values="years.map(y => y.net)"
          :so-far="years[years.length - 1].so_far"
          :label="`Bar graph of income minus spending for ${years.length} years`"
        >
          <template #tooltip="{ index }">
            <div class="graphTooltipMonth">{{ yearName(years[index]) }}</div>
            <div class="graphTooltipRow"><div>Income</div><div>{{ money(years[index].income) }}</div></div>
            <div class="graphTooltipRow"><div>Spending</div><div>{{ money(years[index].spending) }}</div></div>
            <div class="graphTooltipRow graphTooltipNet"><div>Income − spending</div><div>{{ money(years[index].net) }}</div></div>
          </template>
        </BarChart>
      </section>

      <section
        v-show="!expanded || expanded === 'breakdown'"
        class="graph graphCard"
        :class="{ graphCardExpanded: expanded === 'breakdown' }"
        @click="expand('breakdown', $event)"
      >
        <div class="graphHeader">
          <div>
            <h3 class="graphTitle">Detailed breakdown</h3>
          </div>
          <div class="graphHeaderRight">
            <div class="graphSliceBy">
              <label class="addIncomeLabel" for="sliceBy">Slices</label>
              <select id="sliceBy" v-model="sliceBy">
                <option value="items">Each bill and budget</option>
                <option value="categories">Bills and Budgets</option>
              </select>
            </div>
            <button v-if="expanded === 'breakdown'" type="button" class="addIncomeButton" @click="expanded = null">← All graphs</button>
            <button v-else type="button" class="graphExpand" title="Show it bigger" aria-label="Show it bigger" @click="expanded = 'breakdown'"><svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M9.5 2.5h4v4M13.5 2.5 9 7M6.5 13.5h-4v-4M2.5 13.5 7 9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg></button>
          </div>
        </div>

        <p v-if="spendLoading" class="historyEmpty">Loading…</p>
        <p v-else-if="!spendGroups.some(g => g.items.length)" class="historyEmpty">Nothing spent in these months yet.</p>

        <div v-else class="graphPieBox">
          <p v-if="!slices.length" class="historyEmpty graphPieEmpty">Tick something to see it.</p>
          <PieChart
            :size="expanded === 'breakdown' ? 380 : 260"
            v-else
            :slices="slices"
            center-title="Total"
            :center-amount="money(tickedTotal)"
            :label="`Pie chart of what was spent on, ${slices.length} slices`"
          >
            <template #tooltip="{ slice }">
              <div class="graphTooltipMonth">{{ slice.name }}</div>
              <div v-if="slice.category" class="graphTooltipRow"><div>{{ slice.category }}</div><div></div></div>
              <div class="graphTooltipRow graphTooltipNet"><div>{{ money(slice.value) }}</div><div>{{ percent(slice.value) }}</div></div>
            </template>
          </PieChart>

          <!-- Bills and Budgets, each with its bills or budgets (biggest first):
               a tick box each, and on a category, for all of its own. Also the
               key to the colours. -->
          <div class="graphSpendList">
            <div v-for="group in spendGroups" :key="group.id" class="graphSpendGroup">
              <label class="graphSpendRow graphSpendCategory">
                <input
                  type="checkbox"
                  :checked="group.ticked === group.items.length && group.items.length > 0"
                  :indeterminate.prop="group.ticked > 0 && group.ticked < group.items.length"
                  :disabled="!group.items.length"
                  @change="tickGroup(group, $event.target.checked)"
                />
                <div class="graphSwatch" :style="{ background: group.color }"></div>
                <div class="graphSpendName">{{ group.name }}</div>
                <div class="graphSpendAmount">{{ money(group.total) }}</div>
                <div class="graphSpendShare">{{ group.total ? percent(group.total) : '' }}</div>
              </label>
              <label v-for="item in expanded === 'breakdown' ? group.items : []" :key="item.key" class="graphSpendRow graphSpendItem">
                <input type="checkbox" :checked="!spendOff.includes(item.key)" @change="tickItem(item.key)" />
                <div class="graphSwatch" :style="{ background: item.ticked ? item.color : 'transparent' }"></div>
                <div class="graphSpendName">{{ item.name }}</div>
                <div class="graphSpendAmount">{{ money(item.value) }}</div>
                <div class="graphSpendShare">{{ item.ticked ? percent(item.value) : '' }}</div>
              </label>
              <p v-if="expanded === 'breakdown' && !group.items.length" class="graphSpendNone">None in these months.</p>
            </div>
          </div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import LineChart from './Components/LineChart.vue'
import BarChart from './Components/BarChart.vue'
import PieChart from './Components/PieChart.vue'
import { dollarsWithCommas } from '../money.js'

const range = ref('all')

// The graph shown on its own, the whole width ('monthly', 'debts', 'yearly',
// 'breakdown'), or null: all four. Clicking a graph shows it (not clicking a
// box, button or tick box in it).
const expanded = ref(null)
function expand(id, event) {
  if (expanded.value || event.target.closest('input, select, button, label, a')) return
  expanded.value = id
}
const closeOnEscape = event => { if (event.key === 'Escape') expanded.value = null }
onMounted(() => window.addEventListener('keydown', closeOnEscape))
onBeforeUnmount(() => window.removeEventListener('keydown', closeOnEscape))
// Taller on its own.
const chartHeight = computed(() => (expanded.value ? 440 : 260))
const lastOf = list => (range.value === 'all' ? list : list.slice(-Number(range.value)))

// ---- Income minus spending ----
// Each month: { month: 'YYYY-MM', start, end, income, spending, net, so_far }.
const netMonths = ref([])
const netLoading = ref(true)
const netShown = computed(() => lastOf(netMonths.value))

// ---- Each year ----
// The months added up by year: { year, start (its first month's), end (its
// last month's), income, spending, net, from (its first month, if not
// January), so_far (this year) }.
const cents = value => Math.round(value * 100) / 100
const years = computed(() => {
  const byYear = new Map()
  for (const m of netMonths.value) {
    const year = m.month.slice(0, 4)
    if (!byYear.has(year)) byYear.set(year, [])
    byYear.get(year).push(m)
  }
  return [...byYear].map(([year, ms]) => ({
    year,
    start: ms[0].start,
    end: ms[ms.length - 1].end,
    income: cents(ms.reduce((sum, m) => sum + m.income, 0)),
    spending: cents(ms.reduce((sum, m) => sum + m.spending, 0)),
    net: cents(ms[ms.length - 1].end - ms[0].start),
    from: ms[0].month.endsWith('-01') ? null : ms[0].month,
    so_far: ms[ms.length - 1].so_far,
  }))
})
// e.g. "2026 (so far)", "2023 (from December)".
const yearName = y =>
  y.year
  + (y.from ? ` (from ${new Date(`${y.from}-01T00:00:00`).toLocaleDateString('en-CA', { month: 'long' })})` : '')
  + (y.so_far ? ' (so far)' : '')

// ---- What was spent on ----
// [{ key, category: 'bills'|'budgets', name, months: { 'YYYY-MM': amount } }]
const spendItems = ref([])
const spendLoading = ref(true)
const sliceBy = ref('items')

// The months in Show (all, or the last 12 or 24, up to this month).
const spendFrom = computed(() => {
  if (range.value === 'all') return ''
  const d = new Date()
  d.setDate(1)
  d.setMonth(d.getMonth() - (Number(range.value) - 1))
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`
})

// What's unticked, remembered in this browser for each account (so a bill or
// budget added later starts ticked).
const spendOffKey = `graphSpendingOff:${usePage().props.activeAccount?.id ?? ''}`
const spendOff = ref(JSON.parse(localStorage.getItem(spendOffKey) ?? '[]'))
watch(spendOff, keys => localStorage.setItem(spendOffKey, JSON.stringify(keys)), { deep: true })
const tickItem = key => {
  spendOff.value = spendOff.value.includes(key) ? spendOff.value.filter(k => k !== key) : [...spendOff.value, key]
}
const tickGroup = (group, on) => {
  const keys = group.items.map(item => item.key)
  spendOff.value = on ? spendOff.value.filter(k => !keys.includes(k)) : [...new Set([...spendOff.value, ...keys])]
}

// Bills in blues, budgets in greens: two shades each, taking turns, so
// slices next to each other differ. (The list is the key: names, amounts.)
const SHADES = {
  bills: [{ color: '#245E9E', ink: '#FFFFFF' }, { color: '#6A9FDB', ink: '#1B1B1B' }],
  budgets: [{ color: '#33691E', ink: '#FFFFFF' }, { color: '#8BC34A', ink: '#1B1B1B' }],
}

// Bills, then Budgets: each item's total in those months (none: left out),
// biggest first, with its colour, and the category's total of the ticked ones.
const spendGroups = computed(() =>
  [['bills', 'Bills'], ['budgets', 'Budgets']].map(([id, name]) => {
    const items = spendItems.value
      .filter(item => item.category === id)
      .map(item => ({
        key: item.key,
        name: item.name,
        value: cents(Object.entries(item.months).filter(([m]) => m >= spendFrom.value).reduce((sum, [, amount]) => sum + amount, 0)),
      }))
      .filter(item => item.value > 0)
      .sort((a, b) => b.value - a.value)
    let turn = 0
    for (const item of items) {
      item.ticked = !spendOff.value.includes(item.key)
      Object.assign(item, SHADES[id][item.ticked ? turn++ % 2 : 0])
    }
    const ticked = items.filter(item => item.ticked)
    return {
      id,
      name,
      items,
      ticked: ticked.length,
      total: cents(ticked.reduce((sum, item) => sum + item.value, 0)),
      color: SHADES[id][0].color,
    }
  })
)

const tickedTotal = computed(() => cents(spendGroups.value.reduce((sum, group) => sum + group.total, 0)))

const slices = computed(() =>
  sliceBy.value === 'categories'
    ? spendGroups.value
      .filter(group => group.total > 0)
      .map(group => ({ key: group.id, name: group.name, value: group.total, color: group.color, ink: '#FFFFFF' }))
      .sort((a, b) => b.value - a.value)
    : spendGroups.value.flatMap(group =>
      group.items.filter(item => item.ticked).map(item => ({ ...item, category: group.name }))
    )
)

const percent = value => (tickedTotal.value ? `${(value / tickedTotal.value * 100).toFixed(1)}%` : '')

// ---- Debts ----
// { months: ['YYYY-MM', ...], debts: [{ key, name, kind, estimated, values }] }
const debtData = ref({ months: [], debts: [] })
const debtLoading = ref(true)
const debts = computed(() => debtData.value.debts)
const debtMonths = computed(() => lastOf(debtData.value.months))

// The debts unticked, remembered in this browser for each account (so one
// added later starts ticked).
const offKey = `graphDebtsOff:${usePage().props.activeAccount?.id ?? ''}`
const off = ref(JSON.parse(localStorage.getItem(offKey) ?? '[]'))
watch(off, keys => localStorage.setItem(offKey, JSON.stringify(keys)), { deep: true })
const toggle = key => {
  off.value = off.value.includes(key) ? off.value.filter(k => k !== key) : [...off.value, key]
}

// The ticked ones, each with its amounts for the months shown.
const picked = computed(() =>
  debts.value
    .filter(debt => !off.value.includes(debt.key))
    .map(debt => ({ ...debt, shownValues: lastOf(debt.values) }))
)
const debtTotals = computed(() =>
  debtMonths.value.map((m, i) => Math.round(picked.value.reduce((sum, debt) => sum + debt.shownValues[i], 0) * 100) / 100)
)
const byAmountAt = index => [...picked.value].sort((a, b) => b.shownValues[index] - a.shownValues[index])

// ---- Loading (each time the tab is opened, so it's up to date: the tab
// is made afresh each time) ----
async function load() {
  const [net, owed, spent] = await Promise.allSettled([
    window.axios.get('/graphs/net'),
    window.axios.get('/graphs/debts'),
    window.axios.get('/graphs/spending'),
  ])
  if (net.status === 'fulfilled') netMonths.value = net.value.data
  if (owed.status === 'fulfilled') debtData.value = owed.value.data
  if (spent.status === 'fulfilled') spendItems.value = spent.value.data
  spendLoading.value = false
  netLoading.value = false
  debtLoading.value = false
}
onMounted(load)

// ---- Words ----
const money = value => dollarsWithCommas(value)
const monthName = (month, soFar) =>
  new Date(`${month}-01T00:00:00`).toLocaleDateString('en-CA', { month: 'long', year: 'numeric' }) + (soFar ? ' (so far)' : '')
</script>

<template>
  <!-- The Graphs tab (below Spreadsheets). -->
  <div class="incomePage graphsPage">
    <h2 class="addIncomeTitle">Graphs</h2>

    <!-- What the months shown are, for both graphs. -->
    <div class="graphRange">
      <label class="addIncomeLabel" for="graphRange">Show</label>
      <select id="graphRange" v-model="range">
        <option value="12">Last 12 months</option>
        <option value="24">Last 2 years</option>
        <option value="all">All</option>
      </select>
    </div>

    <!-- ---- Income minus spending ---- -->
    <section class="graph">
      <div class="graphHeader">
        <div>
          <h3 class="graphTitle">Income minus spending, each month</h3>
          <p class="graphNote">
            What the bank accounts have, minus what's owed on the credit accounts: how much it changed from the start of
            each month to the end. Above $0, the month came out ahead.
          </p>
        </div>
        <button type="button" class="addIncomeButton" @click="netTable = !netTable">
          {{ netTable ? 'Show the graph' : 'Show as a table' }}
        </button>
      </div>

      <p v-if="netLoading" class="historyEmpty">Loading…</p>
      <p v-else-if="!netShown.length" class="historyEmpty">No balances yet: add a bank account to see this.</p>

      <LineChart
        v-else-if="!netTable"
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

      <!-- The same, as a table (newest first). -->
      <div v-else class="graphTable">
        <div class="graphTableRow upcomingIncomeHeading">
          <div>Month</div>
          <div class="historyAmount">Start</div>
          <div class="historyAmount">Income</div>
          <div class="historyAmount">Spending</div>
          <div class="historyAmount">End</div>
          <div class="historyAmount">Income − spending</div>
        </div>
        <div v-for="month in [...netShown].reverse()" :key="month.month" class="graphTableRow incomeTableRow">
          <div>{{ monthName(month.month, month.so_far) }}</div>
          <DollarAmount class="historyAmount" :amount="month.start" commas />
          <DollarAmount class="historyAmount" :amount="month.income" commas />
          <DollarAmount class="historyAmount" :amount="month.spending" commas />
          <DollarAmount class="historyAmount" :amount="month.end" commas />
          <DollarAmount class="historyAmount" :amount="month.net" commas />
        </div>
      </div>
    </section>

    <!-- ---- Income minus spending, each year ---- -->
    <section class="graph">
      <div class="graphHeader">
        <div>
          <h3 class="graphTitle">Income minus spending, each year</h3>
          <p class="graphNote">
            The same, added up for each year (every year, whatever Show is set to). The first year counts from the first
            month there are balances.
          </p>
        </div>
        <button type="button" class="addIncomeButton" @click="yearTable = !yearTable">
          {{ yearTable ? 'Show the graph' : 'Show as a table' }}
        </button>
      </div>

      <p v-if="netLoading" class="historyEmpty">Loading…</p>
      <p v-else-if="!years.length" class="historyEmpty">No balances yet: add a bank account to see this.</p>

      <BarChart
        v-else-if="!yearTable"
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

      <div v-else class="graphTable">
        <div class="graphTableRow upcomingIncomeHeading">
          <div>Year</div>
          <div class="historyAmount">Start</div>
          <div class="historyAmount">Income</div>
          <div class="historyAmount">Spending</div>
          <div class="historyAmount">End</div>
          <div class="historyAmount">Income − spending</div>
        </div>
        <div v-for="year in [...years].reverse()" :key="year.year" class="graphTableRow incomeTableRow">
          <div>{{ yearName(year) }}</div>
          <DollarAmount class="historyAmount" :amount="year.start" commas />
          <DollarAmount class="historyAmount" :amount="year.income" commas />
          <DollarAmount class="historyAmount" :amount="year.spending" commas />
          <DollarAmount class="historyAmount" :amount="year.end" commas />
          <DollarAmount class="historyAmount" :amount="year.net" commas />
        </div>
      </div>
    </section>

    <!-- ---- What was spent on ---- -->
    <section class="graph">
      <div class="graphHeader">
        <div>
          <h3 class="graphTitle">What was spent on</h3>
          <p class="graphNote">
            For the months in Show: bills ticked paid, and what was spent on each budget on Reconcile Expense (tax
            included). Untick anything to leave it out.
          </p>
        </div>
        <div class="graphSliceBy">
          <label class="addIncomeLabel" for="sliceBy">Slices</label>
          <select id="sliceBy" v-model="sliceBy">
            <option value="items">Each bill and budget</option>
            <option value="categories">Bills and Budgets</option>
          </select>
        </div>
      </div>

      <p v-if="spendLoading" class="historyEmpty">Loading…</p>
      <p v-else-if="!spendGroups.some(g => g.items.length)" class="historyEmpty">Nothing spent in these months yet.</p>

      <div v-else class="graphPieBox">
        <p v-if="!slices.length" class="historyEmpty graphPieEmpty">Tick something to see it.</p>
        <PieChart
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
            <label v-for="item in group.items" :key="item.key" class="graphSpendRow graphSpendItem">
              <input type="checkbox" :checked="!spendOff.includes(item.key)" @change="tickItem(item.key)" />
              <div class="graphSwatch" :style="{ background: item.ticked ? item.color : 'transparent' }"></div>
              <div class="graphSpendName">{{ item.name }}</div>
              <div class="graphSpendAmount">{{ money(item.value) }}</div>
              <div class="graphSpendShare">{{ item.ticked ? percent(item.value) : '' }}</div>
            </label>
            <p v-if="!group.items.length" class="graphSpendNone">None in these months.</p>
          </div>
        </div>
      </div>
    </section>

    <!-- ---- Total debts ---- -->
    <section class="graph">
      <div class="graphHeader">
        <div>
          <h3 class="graphTitle">Total debts over time</h3>
          <p class="graphNote">
            What's owed at the end of each month, on the debts ticked below. A mortgage is estimated from its amount owing,
            interest rate and payments (the Mortgage tab).
          </p>
        </div>
        <button type="button" class="addIncomeButton" @click="debtTable = !debtTable">
          {{ debtTable ? 'Show the graph' : 'Show as a table' }}
        </button>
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
          v-else-if="!debtTable"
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

        <!-- The same, as a table (newest first). -->
        <div v-else class="graphTable">
          <div class="graphTableRow upcomingIncomeHeading" :style="debtColumns">
            <div>Month</div>
            <div v-for="debt in picked" :key="debt.key" class="historyAmount">{{ debt.name }}</div>
            <div class="historyAmount">Total</div>
          </div>
          <div v-for="index in debtIndexesNewestFirst" :key="debtMonths[index]" class="graphTableRow incomeTableRow" :style="debtColumns">
            <div>{{ monthName(debtMonths[index], index === debtMonths.length - 1) }}</div>
            <DollarAmount v-for="debt in picked" :key="debt.key" class="historyAmount" :amount="debt.shownValues[index]" commas />
            <DollarAmount class="historyAmount" :amount="debtTotals[index]" commas />
          </div>
        </div>
      </template>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import LineChart from './Components/LineChart.vue'
import BarChart from './Components/BarChart.vue'
import PieChart from './Components/PieChart.vue'
import { dollarsWithCommas } from '../money.js'

const range = ref('all')
const lastOf = list => (range.value === 'all' ? list : list.slice(-Number(range.value)))

// ---- Income minus spending ----
// Each month: { month: 'YYYY-MM', start, end, income, spending, net, so_far }.
const netMonths = ref([])
const netLoading = ref(true)
const netTable = ref(false)
const netShown = computed(() => lastOf(netMonths.value))

// ---- Each year ----
// The months added up by year: { year, start (its first month's), end (its
// last month's), income, spending, net, from (its first month, if not
// January), so_far (this year) }.
const yearTable = ref(false)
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
const debtTable = ref(false)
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
const debtIndexesNewestFirst = computed(() => debtMonths.value.map((m, i) => i).reverse())
const debtColumns = computed(() => ({ gridTemplateColumns: `10vw repeat(${picked.value.length + 1}, minmax(0, 8vw))` }))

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

<template>
  <!-- What the plan is made from, on three tabs (group): Accounts (Bank
       Accounts, Credit Cards etc. and Mortgage), Income & Expenses (Income and
       Bills) and Budget, its boxes side by side, filling the page. Accounts
       has two, Assets (Bank Accounts, then Mortgage) and Liabilities (Credit
       Cards etc.), each section in it under its own heading. Each box
       has its title on a pale green band (as Budget and Credit on the
       Current tab) and scrolls on its own. With more than one, the arrows at
       the top right of one show it on its own, the whole page; the arrows
       pointing in (or Esc) go back. The ids (data-assets, ...) are how the
       header's set-up steps go straight to a section (Home.vue's goToTab). -->
  <div class="dataPage" :class="{ dataPageOne: expanded || shown.length === 1 }" :style="{ gridTemplateColumns: expanded ? null : `repeat(${shown.length}, minmax(0, 1fr))` }">
    <section
      v-for="box in shown"
      v-show="!expanded || expanded === box.id"
      :key="box.id"
      class="dataBox"
      :class="`dataBox-${box.id}`"
    >
      <div class="dataBoxTitle">
        <h3>{{ box.label }}</h3>
        <!-- (Not on a tab with one box: it has the whole page already.) -->
        <template v-if="shown.length > 1">
          <button
            v-if="expanded === box.id"
            type="button"
            class="graphExpand"
            title="Back to all of them"
            aria-label="Back to all of them"
            @click="expanded = null"
          ><svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M13.5 2.5 9 7M9 3.5V7h3.5M2.5 13.5 7 9M7 12.5V9H3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg></button>
          <button
            v-else
            type="button"
            class="graphExpand"
            title="Show it bigger"
            aria-label="Show it bigger"
            @click="expanded = box.id"
          ><svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M9.5 2.5h4v4M13.5 2.5 9 7M6.5 13.5h-4v-4M2.5 13.5 7 9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg></button>
        </template>
      </div>
      <div class="dataBoxBody">
        <div v-for="part in box.parts" :id="`data-${part.id}`" :key="part.id" class="dataPart" :class="`dataPart-${part.id}`">
          <h4 v-if="part.label" class="dataPartTitle">{{ part.label }}</h4>
          <component :is="part.component" :expanded="expanded === box.id || shown.length === 1" />
        </div>
      </div>
    </section>

    <!-- Accounts: under both boxes, across the page, the overall balance:
         everything under Assets less everything under Liabilities. (Not
         with one box shown on its own.) -->
    <section v-if="group === 'accounts' && !expanded" class="dataBox dataOverall">
      <div class="dataBoxTitle"><h3>Overall balance</h3></div>
      <div class="dataOverallBody">
        <span class="dataOverallPart">Total Assets <b>{{ dollarsWithCommas(totals.assets) }}</b></span>
        <span class="dataOverallSign">−</span>
        <span class="dataOverallPart">Total Liabilities <b>{{ dollarsWithCommas(totals.liabilities) }}</b></span>
        <span class="dataOverallSign">=</span>
        <span class="dataOverallTotal" :class="{ dataOverallNegative: totals.assets - totals.liabilities < 0 }">{{ dollarsWithCommas(totals.assets - totals.liabilities) }}</span>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, markRaw, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { dataRequest } from '../sidePanel.js'
import { usePage } from '@inertiajs/vue3'
import { dollarsWithCommas } from '../money.js'
import Mortgage from './Mortgage.vue'
import DebitCreditAccounts from './DebitCreditAccounts/DebitCreditAccounts.vue'
import Debts from './Debts/Debts.vue'
import UpcomingIncome from './UpcomingIncome/UpcomingIncome.vue'
import UpcomingFixedExpenses from './UpcomingFixedExpenses/UpcomingFixedExpenses.vue'
import Budget from './UpcomingBudget/UpcomingBudgets.vue'

// Which tab: 'accounts', 'cashflow' or 'budget' (see GROUPS).
const props = defineProps({ group: { type: String, required: true } })

// (The parts' ids are the old tabs' ids, which the set-up steps still use.)
const boxes = [
  { id: 'assets', group: 'accounts', label: 'Assets', parts: [
    { id: 'assets', label: 'Bank Accounts', component: markRaw(DebitCreditAccounts) },
    { id: 'mortgage', label: 'Mortgage', component: markRaw(Mortgage) },
  ] },
  { id: 'liabilities', group: 'accounts', label: 'Liabilities', parts: [
    { id: 'debts', label: 'Credit Cards, etc.', component: markRaw(Debts) },
  ] },
  { id: 'income', group: 'cashflow', label: 'Income', parts: [{ id: 'upcomingIncome', component: markRaw(UpcomingIncome) }] },
  { id: 'bills', group: 'cashflow', label: 'Bills', parts: [{ id: 'upcomingFixedExpenses', component: markRaw(UpcomingFixedExpenses) }] },
  { id: 'budget', group: 'budget', label: 'Budget', parts: [{ id: 'upcomingBudget', component: markRaw(Budget) }] },
]
const page = usePage()
const mortgages = () => (page.props.plannedFixedExpenses ?? []).filter(bill => bill.is_mortgage)
// The Accounts tab's totals. Assets: the bank accounts' balances and each
// mortgage's equity (its net sale price less what's owing: less than
// nothing if more is owing). Liabilities: what's owing on the credit cards
// etc.
const totals = computed(() => {
  const sum = list => list.reduce((total, value) => total + (Number(value) || 0), 0)
  const equity = mortgage => (Number(mortgage.home_value) || 0) - (Number(mortgage.amount_owing) || 0)
  return {
    assets: sum((page.props.debitAccounts ?? []).map(account => account.amount)) + sum(mortgages().map(equity)),
    liabilities: sum((page.props.creditAccounts ?? []).map(account => account.amount)),
  }
})
const shown = computed(() => boxes.filter(box => box.group === props.group))

// The box shown on its own, or null: all of this tab's.
const expanded = ref(null)
const closeOnEscape = event => { if (event.key === 'Escape') expanded.value = null }
onMounted(() => window.addEventListener('keydown', closeOnEscape))
onBeforeUnmount(() => window.removeEventListener('keydown', closeOnEscape))
// (The tab clicked again: back to all of its boxes.)
watch(() => dataRequest.n, () => { expanded.value = null })
</script>

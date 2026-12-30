<template>
  <!-- The Data tab: what the plan is made from, in six boxes, three across
       and two down (as the Graphs tab's two by two), filling the page: Bank
       Accounts, Credit Cards etc. and Mortgage on top, Income, Bills and
       Budget under them. Each box has its title on a pale green band (as
       Budget and Credit on the Plan tab) and scrolls on its own. The arrows at the
       top right of one show it on its own, the whole page; the arrows
       pointing in (or Esc) go back. The ids (data-assets, ...) are how the
       header's set-up steps go straight to a section (Home.vue's goToTab). -->
  <div class="dataPage" :class="{ dataPageOne: expanded }">
    <section
      v-for="box in boxes"
      v-show="!expanded || expanded === box.id"
      :key="box.id"
      class="dataBox"
      :class="`dataBox-${box.id}`"
    >
      <div class="dataBoxTitle">
        <h3>{{ box.label }}</h3>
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
      </div>
      <div class="dataBoxBody">
        <div v-for="part in box.parts" :id="`data-${part.id}`" :key="part.id" class="dataPart" :class="`dataPart-${part.id}`">
          <component :is="part.component" :expanded="expanded === box.id" />
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { markRaw, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { dataRequest } from '../sidePanel.js'
import Mortgage from './Mortgage.vue'
import DebitCreditAccounts from './DebitCreditAccounts/DebitCreditAccounts.vue'
import Debts from './Debts/Debts.vue'
import UpcomingIncome from './UpcomingIncome/UpcomingIncome.vue'
import UpcomingFixedExpenses from './UpcomingFixedExpenses/UpcomingFixedExpenses.vue'
import Budget from './UpcomingBudget/UpcomingBudgets.vue'

// (The parts' ids are the old tabs' ids, which the set-up steps still use.)
const boxes = [
  { id: 'bank', label: 'Bank Accounts', parts: [{ id: 'assets', component: markRaw(DebitCreditAccounts) }] },
  { id: 'credit', label: 'Credit Cards, etc.', parts: [{ id: 'debts', component: markRaw(Debts) }] },
  { id: 'mortgage', label: 'Mortgage', parts: [{ id: 'mortgage', component: markRaw(Mortgage) }] },
  { id: 'income', label: 'Income', parts: [{ id: 'upcomingIncome', component: markRaw(UpcomingIncome) }] },
  { id: 'bills', label: 'Bills', parts: [{ id: 'upcomingFixedExpenses', component: markRaw(UpcomingFixedExpenses) }] },
  { id: 'budget', label: 'Budget', parts: [{ id: 'upcomingBudget', component: markRaw(Budget) }] },
]

// The box shown on its own, or null: all six.
const expanded = ref(null)
const closeOnEscape = event => { if (event.key === 'Escape') expanded.value = null }
onMounted(() => window.addEventListener('keydown', closeOnEscape))
onBeforeUnmount(() => window.removeEventListener('keydown', closeOnEscape))
// (The Data tab clicked again: back to all six.)
watch(() => dataRequest.n, () => { expanded.value = null })
</script>

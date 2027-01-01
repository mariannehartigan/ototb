<template>
  <!-- Current tab: on the left, three tabs along the top of its box: Cash
       Flow (the plan), Reconcile Expense and Add Income/Expense (not for
       a read-only account); the Plan tab clicked again goes back to Cash
       Flow. Balances on the right, half each; and across the bottom of
       both, the bank accounts side by side. -->
  <div class="current-tab">
    <div class="current-main">
      <div class="current-left">
        <div class="planSubTabs" role="tablist" aria-label="Plan">
          <button
            v-for="tab in tabs"
            :key="tab.id"
            type="button"
            role="tab"
            class="planSubTab"
            :class="{ active: subTab === tab.id }"
            :aria-selected="subTab === tab.id"
            @click="subTab = tab.id"
          >{{ tab.label }}</button>
        </div>
        <!-- (Kept while another one shows, so anything typed in stays.) -->
        <KeepAlive>
          <ReconcileExpense v-if="subTab === 'reconcileExpense'" />
          <div v-else-if="subTab === 'addIncomeExpense'" class="current-container planAddPanel">
            <!-- Added (or Cancel): back to Cash Flow, to see it in the plan. -->
            <AddExpense @close="subTab = 'cashFlow'" />
          </div>
          <Current v-else />
        </KeepAlive>
      </div>

      <Balances />

      <!-- Budget's and Credit's changes of today (for a while): a column at
           the far right, only while there are some. -->
      <RecentChanges />
    </div>

    <BankAccountsStrip />
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { reconcileRequest, planRequest } from '../../sidePanel.js'
import Current from './Current.vue'
import ReconcileExpense from './ReconcileExpense.vue'
import AddExpense from './AddExpense.vue'
import Balances from './Balances.vue'
import BankAccountsStrip from './BankAccountsStrip.vue'
import RecentChanges from './RecentChanges.vue'

// (Remembered through a refresh, like the tabs across the top.)
const SUBTAB_KEY = 'planSubTab'
const readonly = computed(() => !!usePage().props.activeAccount?.readonly)
const tabs = computed(() => [
  { id: 'cashFlow', label: 'Cash Flow' },
  { id: 'reconcileExpense', label: 'Reconcile Expense' },
  ...(readonly.value ? [] : [{ id: 'addIncomeExpense', label: 'Add Income/Expense' }]),
])
const stored = sessionStorage.getItem(SUBTAB_KEY)
const subTab = ref(['reconcileExpense', 'addIncomeExpense'].includes(stored) ? stored : 'cashFlow')
watch(subTab, id => sessionStorage.setItem(SUBTAB_KEY, id))
// (A read-only account: no Add Income/Expense.)
watch(readonly, on => { if (on && subTab.value === 'addIncomeExpense') subTab.value = 'cashFlow' }, { immediate: true })
// Investigate (a reconciled expense, in the column at the right): opened
// with it in it.
watch(() => reconcileRequest.n, () => { subTab.value = 'reconcileExpense' })
// The Plan tab clicked again: back to Cash Flow.
watch(() => planRequest.n, () => { subTab.value = 'cashFlow' })
</script>

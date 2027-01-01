<template>
  <!-- Current tab: the plan (or Reconcile Expense, opened with its button
       beside "Add Income/Expense"; back with its ×, or the Current
       tab clicked again) on the left, Balances on the right, half each;
       and across the bottom of both, the bank accounts side by side. -->
  <div class="current-tab">
    <div class="current-main">
      <div class="current-left">
        <!-- (Kept while the other one shows, so anything typed in stays.) -->
        <KeepAlive>
          <ReconcileExpense v-if="reconciling" @close="reconciling = false" />
          <Current v-else @reconcile="reconciling = true" />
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
import { ref, watch } from 'vue'
import { reconcileRequest, planRequest } from '../../sidePanel.js'
import Current from './Current.vue'
import ReconcileExpense from './ReconcileExpense.vue'
import Balances from './Balances.vue'
import BankAccountsStrip from './BankAccountsStrip.vue'
import RecentChanges from './RecentChanges.vue'

// (Remembered through a refresh, like the tabs across the top.)
const SUBTAB_KEY = 'planSubTab'
const reconciling = ref(sessionStorage.getItem(SUBTAB_KEY) === 'reconcileExpense')
watch(reconciling, on => sessionStorage.setItem(SUBTAB_KEY, on ? 'reconcileExpense' : 'current'))
// Investigate (a reconciled expense, in the column at the right): opened
// with it in it.
watch(() => reconcileRequest.n, () => { reconciling.value = true })
// The Current tab clicked again: back to the plan.
watch(() => planRequest.n, () => { reconciling.value = false })
</script>

<template>
  <!-- Current tab: the plan (or Reconcile Expense, opened with its button
       beside "Add a one-time expense"; back with its ×, or the Current
       tab clicked again) on the left (60%), Balances on the right (40%). -->
  <div class="current-tab">
    <div class="current-left">
      <!-- (Kept while the other one shows, so anything typed in stays.) -->
      <KeepAlive>
        <ReconcileExpense v-if="reconciling" @close="reconciling = false" />
        <Current v-else @reconcile="reconciling = true" />
      </KeepAlive>
    </div>

    <Balances />
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'
import { reconcileRequest, planRequest } from '../../sidePanel.js'
import Current from './Current.vue'
import ReconcileExpense from './ReconcileExpense.vue'
import Balances from './Balances.vue'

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

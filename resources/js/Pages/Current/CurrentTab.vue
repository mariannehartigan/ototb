<template>
  <!-- Current tab: Current / Reconcile Expense on the left (60%), Balances on the right (40%). -->
  <div class="current-tab">
    <div class="current-left">
      <div class="current-subtabs">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          type="button"
          @click="activeTab = tab"
          :class="{ active: activeTab.id === tab.id }"
        >{{ tab.label }}</button>
      </div>

      <!-- (Kept while the other one shows, so anything typed in stays.) -->
      <KeepAlive>
        <component :is="activeTab.component" />
      </KeepAlive>
    </div>

    <Balances />
  </div>
</template>

<script setup>
import { markRaw, ref } from 'vue'
import Current from './Current.vue'
import ReconcileExpense from './ReconcileExpense.vue'
import Balances from './Balances.vue'

const tabs = [
  { id: 'current', label: 'Current', component: markRaw(Current) },
  { id: 'reconcileExpense', label: 'Reconcile Expense', component: markRaw(ReconcileExpense) },
]

const activeTab = ref(tabs[0])

</script>

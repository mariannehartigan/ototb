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

      <!-- Plans this month again from the Income, Bills and Budget tabs. -->
      <button
        v-if="!readonly"
        type="button"
        class="current-redo"
        :disabled="redoing"
        @click="redoPlan"
      >{{ redoing ? 'Redoing this month\'s plan...' : 'Redo this month\'s plan' }}</button>

      <component :is="activeTab.component" />
    </div>

    <Balances />
  </div>
</template>

<script setup>
import { computed, markRaw, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import Current from './Current.vue'
import ReconcileExpense from './ReconcileExpense.vue'
import Balances from './Balances.vue'

const tabs = [
  { id: 'current', label: 'Current', component: markRaw(Current) },
  { id: 'reconcileExpense', label: 'Reconcile Expense', component: markRaw(ReconcileExpense) },
]

const activeTab = ref(tabs[0])

const readonly = computed(() => !!usePage().props.activeAccount?.readonly)

// Asks first: what was changed by hand on the Plan tab this month (not
// received or paid) is planned again.
const redoing = ref(false)
function redoPlan() {
  const month = new Date().toLocaleString('en-CA', { month: 'long' })
  if (!confirm(`Redo the plan for ${month}? Incomes not received and expenses not paid are taken out and planned again from the Income, Bills and Budget tabs, so changes made to them here are lost. Received incomes and paid expenses stay as they are.`)) return
  redoing.value = true
  router.post('/plan/redo', {}, {
    preserveScroll: true,
    preserveState: true,
    onFinish: () => { redoing.value = false },
  })
}
</script>

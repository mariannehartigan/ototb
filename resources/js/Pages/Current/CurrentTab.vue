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

    <Balances @open-spreadsheet="openSpreadsheet" />

    <!-- The Spreadsheet button (above the balances): over the whole Plan
         section until "Back to plan". (Made the first time it's opened,
         then kept, so it's just as it was left.) -->
    <Spreadsheet v-if="spreadsheetMade" v-show="spreadsheetOpen" ref="spreadsheet" @close="spreadsheetOpen = false" />
  </div>
</template>

<script setup>
import { markRaw, onBeforeUnmount, onMounted, ref } from 'vue'
import Current from './Current.vue'
import ReconcileExpense from './ReconcileExpense.vue'
import Balances from './Balances.vue'
import Spreadsheet from './Spreadsheet.vue'

const tabs = [
  { id: 'current', label: 'Current', component: markRaw(Current) },
  { id: 'reconcileExpense', label: 'Reconcile Expense', component: markRaw(ReconcileExpense) },
]

const activeTab = ref(tabs[0])

const spreadsheetMade = ref(false)
const spreadsheetOpen = ref(false)
const spreadsheet = ref(null)
// The Plan tab clicked again (see Home.vue): back to the plan, as "Back to plan"
// does (what's being typed in a cell is kept).
function backToPlan() {
  if (spreadsheetOpen.value) spreadsheet.value?.close()
}
onMounted(() => window.addEventListener('plan-tab-again', backToPlan))
onBeforeUnmount(() => window.removeEventListener('plan-tab-again', backToPlan))

function openSpreadsheet() {
  spreadsheetMade.value = true
  spreadsheetOpen.value = true
  spreadsheet.value?.focus()
}

</script>

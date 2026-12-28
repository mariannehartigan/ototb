<template>
  <!-- The right side of the Plan tab: the balances (scrolling), and under
       them, in a box of its own that's always showing, the bottom line. -->
  <div class="balances-column">
    <!-- (Just above the balances, across from Current / Reconcile Expense.) -->
    <button type="button" class="spreadsheetOpen" @click="emit('openSpreadsheet')">Spreadsheet</button>

    <div class="balances-container">

      <!-- Dragged into any order (kept for the account; not on a read-only
           one). Usually Month surplus/shortage, then the lines typed in
           here, last. -->
      <Draggable
        v-model="orderedBalances"
        item-key="order_key"
        animation="200"
        :force-fallback="true"
        :disabled="readonly"
        @end="saveOrder"
      >
        <template #item="{ element }">
          <BudgetBalanceUpdate :budgetBalance="element" />
        </template>
      </Draggable>

      <!-- Readonly accounts can't add lines. -->
      <AddPlanBalance v-if="!readonly" />

      <div class="balancesSectionGap"></div>

      <AccountUpdate
        v-for="account in creditAccounts"
        :key="account.id"
        :account="account"
      />

    </div>

    <div class="bottomLineBox">
      <BottomLine />
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import Draggable from 'vuedraggable'
import AddPlanBalance from './AddPlanBalance.vue'
import BudgetBalanceUpdate from './BudgetBalanceUpdate.vue'
import AccountUpdate from './AccountUpdate.vue'
import BottomLine from './BottomLine.vue'

const emit = defineEmits(['openSpreadsheet'])

const budgetBalances = computed(() => usePage().props.budgetBalances ?? [])

// The balances as dragged (the server's order until then).
const orderedBalances = ref([...budgetBalances.value])
watch(budgetBalances, balances => { orderedBalances.value = [...balances] })

// (Only when it was let go somewhere else: a click or a nudge that ends
// where it started isn't a move.)
function saveOrder(event) {
  if (event.oldIndex === event.newIndex) return
  router.put('/balanceorder', { keys: orderedBalances.value.map(balance => balance.order_key) }, {
    preserveScroll: true,
    preserveState: true,
  })
}
const creditAccounts = computed(() => usePage().props.creditAccounts ?? [])
const readonly = computed(() => !!usePage().props.activeAccount?.readonly)
</script>

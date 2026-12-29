<template>
  <!-- The right side of the Plan tab, in boxes one above the other: Budget
       (its balances), Credit below it (when the account has credit
       accounts), each with its title at the top and scrolling on its own,
       so both are always in sight; and last, always showing, the bottom
       line. -->
  <div class="balances-column">
    <section class="balancesBox balancesBudget">
      <h3 class="balancesSectionTitle">Budget</h3>
      <div class="balancesScroll">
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
      </div>
      <!-- Adding a line: always at the bottom of the box, under the lines
           that scroll. (Readonly accounts can't add lines.) -->
      <div v-if="!readonly" class="balancesAdd">
        <AddPlanBalance />
      </div>
    </section>

    <section v-if="creditAccounts.length" class="balancesBox balancesCredit">
      <h3 class="balancesSectionTitle">Credit</h3>
      <div class="balancesScroll">
        <AccountUpdate
          v-for="account in creditAccounts"
          :key="account.id"
          :account="account"
        />
      </div>
    </section>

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

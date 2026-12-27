<template>
  <!-- The right side of the Plan tab: the balances (scrolling), and under
       them, in a box of its own that's always showing, the bottom line. -->
  <div class="balances-column">
    <div class="balances-container">

      <!-- (Month surplus/shortage, then the lines typed in here, last.) -->
      <BudgetBalanceUpdate
        v-for="budgetBalance in budgetBalances"
        :key="budgetBalance.id"
        :budgetBalance="budgetBalance"
      />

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
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import AddPlanBalance from './AddPlanBalance.vue'
import BudgetBalanceUpdate from './BudgetBalanceUpdate.vue'
import AccountUpdate from './AccountUpdate.vue'
import BottomLine from './BottomLine.vue'

const budgetBalances = computed(() => usePage().props.budgetBalances ?? [])
const creditAccounts = computed(() => usePage().props.creditAccounts ?? [])
const readonly = computed(() => !!usePage().props.activeAccount?.readonly)
</script>

<template>
  <div class="balances-container">

    <BudgetBalanceUpdate
      v-for="budgetBalance in budgetBalances"
      :key="budgetBalance.id"
      :budgetBalance="budgetBalance"
    />

    <div class="balancesSectionGap"></div>

    <AccountUpdate
      v-for="account in creditAccounts"
      :key="account.id"
      :account="account"
    />

    <div class="balancesSectionGap"></div>

    <BottomLine />

  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import BudgetBalanceUpdate from './BudgetBalanceUpdate.vue'
import AccountUpdate from './AccountUpdate.vue'
import BottomLine from './BottomLine.vue'

const budgetBalances = computed(() => usePage().props.budgetBalances ?? [])
const creditAccounts = computed(() => usePage().props.creditAccounts ?? [])
</script>

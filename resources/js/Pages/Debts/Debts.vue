<template>
  <!-- What's owed: credit accounts (credit cards, lines of credit...), then
       mortgages. The Debts tab. -->
  <div class="incomePage">
    <AccountSection
      type="credit"
      title="Credit Accounts"
      hint="credit cards, lines of credit, etc."
      name-label="Description"
      :accounts="creditAccounts"
    />

    <Mortgage class="debtsMortgage" />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import AccountSection from '../DebitCreditAccounts/AccountSection.vue'
import Mortgage from '../Mortgage.vue'

const creditAccounts = computed(() => usePage().props.creditAccounts ?? [])
</script>

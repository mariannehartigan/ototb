<template>
  <!-- Credit accounts (credit cards, lines of credit...): the Data tab's
       Credit Cards, etc. box. (Mortgages have a box of their own there.) -->
  <div class="incomePage">
    <AccountSection
      type="credit"
      title="Credit Accounts"
      hint="credit cards, lines of credit, etc."
      name-label="Description"
      :accounts="creditAccounts"
    />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import AccountSection from '../DebitCreditAccounts/AccountSection.vue'

const creditAccounts = computed(() => usePage().props.creditAccounts ?? [])
</script>

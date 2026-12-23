<template>
  <!-- Bank Accounts tab, laid out like the Income and Bills pages: a table,
       then a box for adding one. (Credit accounts are on the Debts tab.) -->
  <div class="incomePage">
    <AccountSection
      type="debit"
      title="Bank accounts"
      :accounts="debitAccounts"
    />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import AccountSection from './AccountSection.vue'

const debitAccounts = computed(() => usePage().props.debitAccounts ?? [])
</script>

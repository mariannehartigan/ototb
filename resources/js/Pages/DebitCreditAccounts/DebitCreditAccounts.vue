<template>
  <!-- Laid out like the Income and Bills pages: each kind of account gets a
       table, then a box for adding one. -->
  <div class="incomePage">
    <AccountSection
      type="debit"
      title="Debit Accounts"
      hint="bank accounts"
      :accounts="debitAccounts"
    />

    <AccountSection
      class="accountSectionGap"
      type="credit"
      title="Credit Accounts"
      hint="credit cards, lines of credit, etc."
      :accounts="creditAccounts"
    />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import AccountSection from './AccountSection.vue'

const debitAccounts = computed(() => usePage().props.debitAccounts ?? [])
const creditAccounts = computed(() => usePage().props.creditAccounts ?? [])
</script>

<template>
  <!-- The Data tab's Bank Accounts box, laid out like Income and Bills: a
       table, then a box for adding one. (Credit accounts have their own box.) -->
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

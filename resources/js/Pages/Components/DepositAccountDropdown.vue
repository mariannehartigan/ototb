<template>
  <select v-model="model">
    <!-- The bank (debit) account an income is deposited to (saved as the
         account's id). (Notes inside the select, so what's put on the
         dropdown, e.g. a class, goes on the select.) -->
    <option v-if="!debitAccounts.length" value="">--no bank accounts--</option>
    <option v-for="account in debitAccounts" :key="account.id" :value="account.id">{{ account.description }}</option>
  </select>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

const model = defineModel({ default: null })

const debitAccounts = computed(() => (usePage().props.debitCreditAccounts ?? [])
  .filter(account => account.type === 'debit'))
</script>

<template>
  <select v-model="model">
    <!-- Which account a bill is paid from: any of the bank (debit) or credit
         accounts. The account's name is saved, as the box was free text
         before; an older typed-in value that isn't an account's name is still
         offered. (Inside the select, so what's put on the dropdown, e.g. a
         class or required, goes on the select.) -->
    <option value="">{{ placeholder }}</option>
    <option v-if="model && !names.includes(model)" :value="model">{{ model }}</option>
    <optgroup v-if="debitAccounts.length" label="Bank accounts">
      <option v-for="account in debitAccounts" :key="account.id" :value="account.description">{{ account.description }}</option>
    </optgroup>
    <optgroup v-if="creditAccounts.length" label="Credit accounts">
      <option v-for="account in creditAccounts" :key="account.id" :value="account.description">{{ account.description }}</option>
    </optgroup>
  </select>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

const model = defineModel({ default: '' })
// The blank choice's text.
defineProps({ placeholder: { type: String, default: '--select--' } })

const accounts = computed(() => usePage().props.debitCreditAccounts ?? [])
const debitAccounts = computed(() => accounts.value.filter(account => account.type === 'debit'))
const creditAccounts = computed(() => accounts.value.filter(account => account.type === 'credit'))
const names = computed(() => accounts.value.map(account => account.description))
</script>

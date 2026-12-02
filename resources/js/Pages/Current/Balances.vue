<template>
  <div class="balances-container">

    <div class="balancesHeading balancesRow">
      <div>Date</div>
      <div>Description</div>
      <div>Type</div>
      <div class="balancesAmountCol">Amount</div>
    </div>

    <div v-for="account in accounts" :key="account.id" class="balancesRow">
      <div>{{ account.date }}</div>
      <div>{{ account.description }}</div>
      <div>{{ account.type }}</div>
      <div class="balancesAmountCol">{{ account.amount }}</div>
    </div>

  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

const accounts = computed(() => usePage().props.accounts ?? [])
</script>

<template>
  <div v-if="bottomLine" class="bottomLine">
    <form class="budgetBalanceRow" @change="updateBalance" @submit.prevent="updateBalance">
      <div>{{ bottomLine.description }} Balance</div>
      <input v-model="form.amount" type="text" inputmode="decimal" />
      <div v-if="form.errors.amount" class="error">{{ form.errors.amount }}</div>
    </form>
    <div class="budgetBalanceRow">
      <div>Balance after bills &amp; budget</div>
      <div class="bottomLineAmount">{{ money(bottomLine.balanceAfterBillsAndBudget) }}</div>
    </div>
    <div class="budgetBalanceRow">
      <div>Just bills</div>
      <div class="bottomLineAmount">{{ money(bottomLine.justBills) }}</div>
    </div>
  </div>
</template>

<script setup>
import { computed, watch } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'

const bottomLine = computed(() => usePage().props.bottomLine)

const money = (amount) => Number(amount).toFixed(2)

// Changing the balance adds a new entry for the debit account (like credit accounts).
const form = useForm({
  amount: bottomLine.value?.balance ?? '',
})

watch(() => bottomLine.value?.balance, (balance) => {
  form.amount = balance ?? ''
})

const updateBalance = () => {
  form.put(`/account/${bottomLine.value.accountId}`, { preserveScroll: true })
}
</script>

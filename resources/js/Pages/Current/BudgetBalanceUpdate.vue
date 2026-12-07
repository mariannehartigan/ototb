<template>
  <form class="budgetBalanceRow" @change="update" @submit.prevent="update">
    <div>{{ budgetBalance.description }}</div>
    <input v-model="form.amount" type="text" inputmode="decimal" />
    <div v-if="form.errors.amount" class="error">{{ form.errors.amount }}</div>
  </form>
</template>

<script setup>
import { watch } from 'vue'
import { useForm } from '@inertiajs/vue3'

const props = defineProps({
  budgetBalance: Object
})
const budgetBalance = props.budgetBalance

const form = useForm({
  amount: budgetBalance.amount,
})

// Show the new amount when it changes elsewhere (e.g. Done on Reconcile Expense).
watch(() => props.budgetBalance.amount, (amount) => {
  form.amount = amount
  form.defaults({ amount })
})

const update = () => {
  form.put(`/budgetbalance/${props.budgetBalance.id}`, { preserveScroll: true })
}
</script>

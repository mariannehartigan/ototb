<template>
  <form class="budgetBalanceRow" @change="update" @submit.prevent="update">
    <div>{{ account.description }}</div>
    <input v-model="form.amount" v-money type="text" inputmode="decimal" />
    <div v-if="form.errors.amount" class="error">{{ form.errors.amount }}</div>
  </form>
</template>

<script setup>
import { watch } from 'vue'
import { useForm } from '@inertiajs/vue3'

const props = defineProps({
  account: Object
})
const account = props.account

const form = useForm({
  amount: account.amount,
})

// Show the new amount when it changes elsewhere (e.g. Done on Reconcile Expense).
watch(() => props.account.amount, (amount) => {
  form.amount = amount
  form.defaults({ amount })
})

const update = () => {
  form.put(`/account/${props.account.id}`, { preserveScroll: true })
}
</script>

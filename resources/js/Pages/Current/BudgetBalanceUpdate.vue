<template>
  <form class="budgetBalanceRow" @change="update" @submit.prevent="update">
    <div>{{ budgetBalance.description }}</div>
    <input v-model="form.amount" type="text" inputmode="decimal" />
    <div v-if="form.errors.amount" class="error">{{ form.errors.amount }}</div>
  </form>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3'

const { budgetBalance } = defineProps({
  budgetBalance: Object
})

const form = useForm({
  amount: budgetBalance.amount,
})

const update = () => {
  form.put(`/budgetbalance/${budgetBalance.id}`, { preserveScroll: true })
}
</script>

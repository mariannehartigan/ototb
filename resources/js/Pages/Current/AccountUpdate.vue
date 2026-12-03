<template>
  <form class="budgetBalanceRow" @change="update" @submit.prevent="update">
    <div>{{ account.description }}</div>
    <input v-model="form.amount" type="text" inputmode="decimal" />
    <div v-if="form.errors.amount" class="error">{{ form.errors.amount }}</div>
  </form>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3'

const { account } = defineProps({
  account: Object
})

const form = useForm({
  amount: account.amount,
})

const update = () => {
  form.put(`/account/${account.id}`, { preserveScroll: true })
}
</script>

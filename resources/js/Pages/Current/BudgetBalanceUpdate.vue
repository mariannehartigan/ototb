<template>
  <!-- A balance in the Plan tab's Balances: its name, then its amount (saved
       on leaving the box). A line typed straight in here (not on the Budget
       tab) can be renamed too; clearing its name deletes it. -->
  <form class="budgetBalanceRow" @change="update" @submit.prevent="update">
    <input
      v-if="budgetBalance.is_plan_only"
      v-model="form.description"
      type="text"
      class="budgetBalanceName"
      title="Clear the name to delete this line"
    />
    <div v-else>{{ budgetBalance.description }}</div>
    <input v-model="form.amount" type="text" inputmode="decimal" />
    <div v-if="form.errors.amount" class="error">{{ form.errors.amount }}</div>
    <div v-if="form.errors.description" class="error">{{ form.errors.description }}</div>
  </form>
</template>

<script setup>
import { watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'

const props = defineProps({
  budgetBalance: Object
})
const budgetBalance = props.budgetBalance

const form = useForm({
  amount: budgetBalance.amount,
  description: budgetBalance.description,
})

// Show the new amount when it changes elsewhere (e.g. Done on Reconcile Expense).
watch(() => props.budgetBalance.amount, (amount) => {
  form.amount = amount
  form.defaults({ amount })
})

const update = () => {
  const planOnly = props.budgetBalance.is_plan_only

  // A line typed in here with its name cleared: delete it.
  if (planOnly && !String(form.description ?? '').trim()) {
    router.delete(`/budgetbalance/${props.budgetBalance.id}`, { preserveScroll: true, preserveState: true })
    return
  }

  form
    .transform(data => planOnly ? data : { amount: data.amount })
    .put(`/budgetbalance/${props.budgetBalance.id}`, { preserveScroll: true, preserveState: true })
}
</script>

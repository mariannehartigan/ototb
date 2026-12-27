<template>
  <form
    class="budgetBalanceRow"
    :class="{ planSelectable: deletable, planSelected: selected }"
    @change="update"
    @submit.prevent="update"
  >
    <!-- A balance in the Plan tab's Balances: its name, then its amount (saved
         on leaving the box). A line typed straight in here (not on the Budget
         tab) can be renamed too; clearing its name deletes it. -->
    <!-- A budget item's balance or a line typed in here has a square at its
         right that selects it (a box goes around it); then a Remove button
         takes the square's place, and the Delete key deletes it too. Tithe and 5-Friday don't (they come from the settings and
         the weekly budgets). -->
    <!-- (These notes are inside the form: the Plan tab's balances can be
         dragged, and the drag needs the form to be the only thing at the
         top.) -->
    <input
      v-if="budgetBalance.is_plan_only"
      v-model="form.description"
      type="text"
      class="budgetBalanceName"
      title="Clear the name to delete this line"
    />
    <div v-else>{{ budgetBalance.description }}</div>
    <input v-model="form.amount" v-money type="text" inputmode="decimal" />
    <div v-if="form.errors.amount" class="error">{{ form.errors.amount }}</div>
    <div v-if="form.errors.description" class="error">{{ form.errors.description }}</div>
    <!-- (Last, so the columns count as before; it sits at the right.)
         Selected: a Remove button in its place (as well as the Delete key). -->
    <button
      v-if="deletable && selected"
      type="button"
      class="balanceRemove"
      @click="deleteBalance"
    >Remove</button>
    <button
      v-else-if="deletable"
      type="button"
      class="planHandle"
      :aria-pressed="selected"
      title="Select this line (then press Delete or Backspace to delete it)"
      @click="select"
    />
  </form>
</template>

<script setup>
import { computed, watch } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import { isSelected, toggleRow } from './planSelection.js'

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

const readonly = computed(() => !!usePage().props.activeAccount?.readonly)
const deletable = computed(() => !readonly.value
  && (props.budgetBalance.is_plan_only || !!props.budgetBalance.planned_budget_id))
const selected = computed(() => isSelected('balance', props.budgetBalance.id))

function select() {
  toggleRow('balance', props.budgetBalance.id, deleteBalance)
}

// A line typed in here: just it. A budget item's balance: the budget item
// itself, on the Budget tab too (no question first), taken out of the plan
// from this month on except what's already paid.
function deleteBalance() {
  const balance = props.budgetBalance
  if (balance.is_plan_only) {
    router.delete(`/budgetbalance/${balance.id}`, { preserveScroll: true, preserveState: true })
    return
  }
  router.delete(`/plannedbudget/${balance.planned_budget_id}`, { data: { withBalance: true }, preserveScroll: true, preserveState: true })
}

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


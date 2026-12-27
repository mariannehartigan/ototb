<template>
  <form
    ref="row"
    class="budgetBalanceRow"
    :class="{ planSelectable: deletable, planSelected: selected, noting: editing }"
    @focusout="saveOnLeaving"
    @submit.prevent="update"
  >
    <!-- A balance in the Plan tab's Balances: its name, then its amount (saved
         on leaving the box). A line typed straight in here (not on the Budget
         tab) can be renamed too; clearing its name deletes it. -->
    <!-- A budget item's balance or a line typed in here has a square at its
         right that selects it (a box goes around it); then a Remove button
         takes the square's place, and the Delete key deletes it too. Tithe and 5-Friday don't (they come from the settings and
         the weekly budgets). -->
    <!-- Clicking into the amount shows a box beside it for an explanation of
         the change (not needed); the line saves when the cursor leaves it
         (or on Enter), and the box goes away. The arrow at the left opens
         every change of it: when, the amount, the explanation and who. -->
    <!-- (These notes are inside the form: the Plan tab's balances can be
         dragged, and the drag needs the form to be the only thing at the
         top.) -->
    <input
      v-if="budgetBalance.is_plan_only"
      v-model="form.description"
      type="text"
      class="budgetBalanceName"
      @focus="editing = true"
      title="Clear the name to delete this line"
    />
    <div v-else>{{ budgetBalance.description }}</div>
    <input v-model="form.amount" v-money type="text" inputmode="decimal" @focus="editing = true" />
    <input
      v-if="editing"
      v-model="form.note"
      type="text"
      class="balanceNote notesBox"
      placeholder="explanation"
      title="Why it changed (not needed)"
    />
    <button
      type="button"
      class="balanceHistoryToggle"
      :class="{ open: showHistory }"
      :aria-expanded="showHistory"
      title="Every change: when, the amount, the explanation and who"
      @click="showHistory = !showHistory"
    >▸</button>
    <div v-if="form.errors.amount" class="error">{{ form.errors.amount }}</div>
    <div v-if="form.errors.description" class="error">{{ form.errors.description }}</div>
    <div v-if="form.errors.note" class="error">{{ form.errors.note }}</div>
    <BalanceHistory
      v-if="showHistory"
      :url="`/budgetbalance/${budgetBalance.id}/history`"
      kind="budget"
      :refresh="saves"
    />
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
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import BalanceHistory from './BalanceHistory.vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import { isSelected, toggleRow } from './planSelection.js'

const props = defineProps({
  budgetBalance: Object
})
// (The latest entry: a save makes a new one, and the line stays the same.)
const budgetBalance = computed(() => props.budgetBalance)

const form = useForm({
  amount: props.budgetBalance.amount,
  description: props.budgetBalance.description,
  note: '',
})

const row = ref(null)
// The explanation box is showing (the cursor is in the line).
const editing = ref(false)
const showHistory = ref(false)
// A click anywhere outside the line closes its history again.
const closeIfOutside = event => { if (!row.value?.contains(event.target)) showHistory.value = false }
watch(showHistory, open => {
  if (open) document.addEventListener('pointerdown', closeIfOutside)
  else document.removeEventListener('pointerdown', closeIfOutside)
})
onBeforeUnmount(() => document.removeEventListener('pointerdown', closeIfOutside))
// Counts saves, so an open history is fetched again.
const saves = ref(0)

// Left the line (not just gone to another box in it): save it, if anything
// was changed or an explanation typed.
function saveOnLeaving(event) {
  if (row.value?.contains(event.relatedTarget)) return
  editing.value = false
  // (Not a number: sent, so it says what's wrong.)
  const changed = Number(form.amount) !== Number(props.budgetBalance.amount)
    || (props.budgetBalance.is_plan_only && form.description !== props.budgetBalance.description)
    || !!String(form.note ?? '').trim()
  if (changed) update()
}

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
    .transform(data => planOnly ? data : { amount: data.amount, note: data.note })
    .put(`/budgetbalance/${props.budgetBalance.id}`, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => { form.note = ''; saves.value++ },
    })
}
</script>


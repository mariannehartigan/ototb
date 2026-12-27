<template>
  <!-- The square at its right selects it (a box goes around it); then the
       Delete or Backspace key deletes it. -->
  <!-- A Tithe less than 10% of its income says why when hovered. -->
  <form
    class="planSelectable"
    :class="{ planSelected: selected, planBudget: isBudget, planBill: isBill }"
    :title="expense.tithe_note || null"
    @change="update"
  >
    <div class="currentExpensePaidCol">
      <input v-model="form.paid" type="checkbox" />
    </div>
      <input v-model="formattedDate" />
    <input v-model="form.description" />
    <!-- A month's fifth weekly budget is paid from the 5-Friday savings. -->
    <input
      v-if="fromSavings"
      :value="fiveWeekName"
      readonly
      tabindex="-1"
      :title="`Paid from the ${fiveWeekName} savings (${Number(expense.from_five_week_savings).toFixed(2)})`"
    />
    <input v-else v-model="form.amount" />
    <input v-model="form.account_taken_from" />
    <input v-model="form.manual_or_automatic" />
    <input v-model="form.notes" />
    <!-- (Last, so the columns count as before; it sits at the right.) -->
    <button
      v-if="!readonly"
      type="button"
      class="planHandle"
      :aria-pressed="selected"
      title="Select this expense (then press Delete or Backspace to delete it)"
      @click="select"
    />
  </form>
</template>

<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3'
import { computed, watch } from 'vue'
import { isSelected, toggleRow } from './planSelection.js'

const { expense } = defineProps({
  expense: Object
})

// A budget item or weekly budget (green text).
const isBudget = computed(() => !!(expense.is_weekly_budget || expense.planned_budget_id))
// A bill (slightly bold text).
const isBill = computed(() => !!expense.planned_expense_id)

// A fifth weekly budget: e.g. "5-Friday" (its budget day).
const fromSavings = computed(() => expense.from_five_week_savings != null)
const fiveWeekName = computed(() => '5-' + new Date(expense.date + 'T00:00:00').toLocaleString('en-CA', { weekday: 'long' }))

const formattedDate = computed({
  get() {
    if (!form.date) return ''

    const date = new Date(form.date + 'T00:00:00')
    const currentYear = new Date().getFullYear()
    const month = date.toLocaleString('en-CA', { month: 'short' })
    const day = date.getDate()

    if (date.getFullYear() !== currentYear) {
      return `${month} ${day}, ${date.getFullYear()}`
    }
    return `${month} ${day}`
  },

  set(value) {
    const date = new Date(value)
    if (!isNaN(date.getTime())) {
      form.date = date.toISOString().split('T')[0]
    }
  }
})

const form = useForm({
  date: expense.date,
  description: expense.description,
  amount: expense.amount,
  account_taken_from: expense.account_taken_from,
  manual_or_automatic: expense.manual_or_automatic,
  notes: expense.notes,
  paid: expense.paid,
})

// Ticked paid elsewhere (e.g. its income ticked received pays its tithe):
// show it.
watch(() => expense.paid, paid => {
  form.paid = paid
  form.defaults({ paid })
})

const update = () => {
  form.put(`/expense/${expense.id}`)
}

// Selecting (not on a read-only account) and deleting: only the expense goes,
// not the bill or budget it came from.
const readonly = computed(() => !!usePage().props.activeAccount?.readonly)
const selected = computed(() => isSelected('expense', expense.id))

function select() {
  toggleRow('expense', expense.id, deleteExpense)
}

function deleteExpense() {
  router.delete(`/expense/${expense.id}`, { preserveScroll: true, preserveState: true })
}
</script>



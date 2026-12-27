<template>
  <!-- A Tithe less than 10% of its income says why when hovered. -->
  <form
    ref="row"
    :class="{ planBudget: isBudget, planBill: isBill }"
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
    <!-- Shows or hides the line below with its account, preauthorized or
         manual, and notes. -->
    <button
      type="button"
      class="currentExpandToggle"
      :class="{ open: expanded }"
      :aria-expanded="expanded"
      :title="expanded ? 'Hide details' : 'Show account, preauthorized or manual, and notes'"
      @click="expanded = !expanded"
    >&#9656;</button>
    <div v-if="expanded" class="currentExpenseDetails">
      <FromAccountDropdown v-model="accountTakenFrom" placeholder="--account taken from--" />
      <!-- Saved as "automatic" or "manual"; shown as Preauthorized or Manual. -->
      <select v-model="preauthorizedOrManual">
        <option value="">--preauthorized or manual--</option>
        <option value="automatic">Preauthorized</option>
        <option value="manual">Manual</option>
      </select>
      <input v-model="form.notes" placeholder="Notes" />
      <!-- Only the expense goes, not the bill or budget it came from. -->
      <button
        v-if="!readonly"
        type="button"
        class="currentExpenseRemove"
        @click="deleteExpense"
      >Remove</button>
    </div>
  </form>
</template>

<script setup>
import { router, useForm, usePage } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import FromAccountDropdown from '../Components/FromAccountDropdown.vue'

const { expense } = defineProps({
  expense: Object
})

// Its account, preauthorized or manual, and notes: shown when opened.
const expanded = ref(false)

// A click anywhere outside this expense closes it again.
const row = ref(null)
function closeIfOutside(event) {
  if (row.value && !row.value.contains(event.target)) expanded.value = false
}
watch(expanded, open => {
  if (open) document.addEventListener('pointerdown', closeIfOutside)
  else document.removeEventListener('pointerdown', closeIfOutside)
})
onBeforeUnmount(() => document.removeEventListener('pointerdown', closeIfOutside))

// Blank until chosen (some are saved as null or "0").
const accountTakenFrom = computed({
  get: () => form.account_taken_from ?? '',
  set: value => { form.account_taken_from = value },
})
const preauthorizedOrManual = computed({
  get: () => ['automatic', 'manual'].includes(form.manual_or_automatic) ? form.manual_or_automatic : '',
  set: value => { form.manual_or_automatic = value || null },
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

// Removing (not on a read-only account): only the expense goes, not the
// bill or budget it came from.
const readonly = computed(() => !!usePage().props.activeAccount?.readonly)

function deleteExpense() {
  router.delete(`/expense/${expense.id}`, { preserveScroll: true, preserveState: true })
}
</script>



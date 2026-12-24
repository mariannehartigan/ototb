<template>
  <!-- At the bottom of the Weekly section: a button that opens the fields
       for another weekly budget (e.g. one for a different day). Its items
       are added under it once it's made. -->
  <button
    v-if="!open"
    type="button"
    class="addIncomeButton addWeeklyBudgetButton"
    @click="open = true"
  >+ Add another weekly budget</button>

  <div v-else class="addWeeklyBudget">
    <div class="weeklyBudgetOption">
      <input
        ref="nameInput"
        v-model="form.name"
        type="text"
        class="weeklyBudgetName"
        :placeholder="defaultName"
        title="Name (optional)"
      >
      <label class="weeklyBudgetDay">
        Day budget available on:
        <DayOfWeekDropdown plain v-model="form.day_of_week" />
      </label>
      <label class="weeklyBudgetDay">
        From account:
        <FromAccountDropdown v-model="form.account_taken_from" />
      </label>
      <button type="button" class="addIncomeButton" @click="add">Add weekly budget</button>
      <button type="button" class="futureChangeToggle" @click="close">Cancel</button>
      <span v-if="error" class="addIncomeError">{{ error }}</span>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import DayOfWeekDropdown from '../Components/DayOfWeekDropdown.vue'
import FromAccountDropdown from '../Components/FromAccountDropdown.vue'

// What it's called if no name is typed (the server picks the same):
// "Weekly Budget", or "Weekly Budget 2", 3, ... if that's taken.
const defaultName = computed(() => {
  const page = usePage().props
  const taken = [
    page.settings?.[0]?.weekly_budget_name || 'Weekly Budget',
    ...(page.weeklyBudgets ?? []).map(weeklyBudget => weeklyBudget.name || 'Weekly Budget'),
  ].map(name => name.toLowerCase())

  let name = 'Weekly Budget'
  for (let number = 2; taken.includes(name.toLowerCase()); number++) {
    name = `Weekly Budget ${number}`
  }
  return name
})

const open = ref(false)
const nameInput = ref(null)
// The bank (debit) account's name when there's just one, or "".
function onlyDebitAccountName() {
  const debit = (usePage().props.debitCreditAccounts ?? []).filter(account => account.type === 'debit')
  return debit.length === 1 ? debit[0].description : ''
}

// Starts on the bank account if there's only one.
const form = useForm({ name: '', day_of_week: '', account_taken_from: onlyDebitAccountName() })
const error = ref('')

// Opened: start in the name box.
watch(open, isOpen => { if (isOpen) nextTick(() => nameInput.value?.focus()) })

function close() {
  open.value = false
  error.value = ''
  form.reset()
}

function add() {
  error.value = form.day_of_week ? '' : 'Choose the day.'
  if (error.value) return

  form.post('/weeklybudget', {
    preserveScroll: true,
    preserveState: true,
    onSuccess: close,
  })
}
</script>

<template>
  <!-- Add Income/Expense: first Add income, then Add expense. -->
  <div class="addExpense">
  <!-- Add income: one pay, saved as a one-time income (the Data tab's), so
       a rerun keeps it. Ticked "Make this a regular income": the Data
       tab's boxes for a new income. Either way the plan is made again.
       (Not inside the expense's form: Enter in its boxes is its own Add,
       enterKey.js.) -->
  <div class="addExpenseIncome">
    <div class="addExpenseTitle">Add income</div>
    <label class="addExpenseRegular">
      <input v-model="regularIncome" type="checkbox" />
      Make this a regular income
    </label>
    <div class="addExpenseRegularForm">
      <AddIncome :key="regularIncome ? 'regular' : 'single'" type="addNewIncome" labelled close-on-save :single="!regularIncome" @added="emit('close')" />
    </div>
  </div>

  <form class="addExpenseForm" @submit.prevent="save">
    <!-- An expense on the plan only (not on the Bills tab), from the income
         chosen in "Comes from". A rerun keeps it. Ticked "Make this a regular
         expense": the Data tab's boxes for a new bill instead, saved as one
         (and the plan rerun). -->
    <div class="addExpenseTitle">Add expense</div>
    <label class="addExpenseRegular">
      <input v-model="regular" type="checkbox" />
      Make this a regular expense
    </label>
    <div v-if="regular" class="addExpenseRegularForm">
      <AddFixedExpense type="addNewFixedExpense" labelled close-on-save @added="emit('close')" />
      <div class="addExpenseButtons">
        <button type="button" class="addExpenseCancel" @click="emit('close')">Cancel</button>
      </div>
    </div>
    <template v-else>
    <div class="addExpenseFields">
      <!-- (Not a label: a click in the calendar would press its button.) -->
      <div class="addExpenseField">
        <span>Due date</span>
        <DatePick ref="first" v-model="form.date" />
      </div>
      <label class="addExpenseDescription">
        <span>Description</span>
        <input v-model="form.description" required />
      </label>
      <label>
        <span>Amount</span>
        <!-- (Typed in, no arrows; shown with a $.) -->
        <MoneyInput v-model="form.amount" class="addExpenseAmount" placeholder="0.00" required />
      </label>
      <label>
        <span>From account</span>
        <FromAccountDropdown v-model="form.account_taken_from" placeholder="--account taken from--" required />
      </label>
      <label>
        <span>Preauth/Manual</span>
        <select v-model="form.manual_or_automatic" required>
          <option value="">--select--</option>
          <option value="automatic">Preauthorized</option>
          <option value="manual">Manual</option>
        </select>
      </label>
      <!-- Shown once a due date is clicked on the calendar (the incomes it
           can come from depend on it). -->
      <label v-if="form.date" class="addExpenseIncome">
        <span>Comes from income</span>
        <select v-model="form.income">
          <option value="" disabled>--select--</option>
          <option v-if="anyReceived" value="still_to_come">Current pending bills</option>
          <option v-for="income in openIncomes" :key="income.id" :value="String(income.id)">
            {{ incomeLabel(income) }}
          </option>
          <option value="best">Whatever works best</option>
        </select>
      </label>
    </div>
    <p v-if="error" class="addExpenseError">{{ error }}</p>
    <div class="addExpenseButtons">
      <button type="submit" class="addExpenseSave" :disabled="saving">{{ saving ? 'Adding...' : 'Add' }}</button>
      <button type="button" class="addExpenseCancel" @click="emit('close')">Cancel</button>
    </div>
    </template>
  </form>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import FromAccountDropdown from '../Components/FromAccountDropdown.vue'
import DatePick from '../Components/DatePick.vue'
import AddFixedExpense from '../UpcomingFixedExpenses/AddFixedExpense.vue'
import AddIncome from '../UpcomingIncome/AddIncome.vue'
import { calculate } from '../../money.js'

const emit = defineEmits(['close'])

const form = reactive({
  date: '',
  description: '',
  amount: '',
  account_taken_from: '',
  manual_or_automatic: '',
  income: '',
})

// Ticked: a regular expense (a bill on the Data tab).
const regular = ref(false)
// Ticked: a regular income (else one pay).
const regularIncome = ref(false)

const first = ref(null)
onMounted(() => first.value?.focus())

const day = date => String(date ?? '').slice(0, 10)
const incomes = computed(() => usePage().props.incomesWithExpenses ?? [])

// The incomes it can come from: not received yet, on or before the due date.
const openIncomes = computed(() => incomes.value.filter(income =>
  !income.received && Number(income.amount) > 0 && form.date && day(income.date) <= form.date))
const anyReceived = computed(() => incomes.value.some(income => income.received))

// The due date moved before the income chosen: back to --select--.
watch(openIncomes, list => {
  if (!['', 'best', 'still_to_come'].includes(form.income) && !list.some(income => String(income.id) === form.income)) {
    form.income = ''
  }
})

// e.g. "Dec 15 · Pay ($412.50 left)"
const incomeLabel = income => {
  const date = new Date(`${day(income.date)}T00:00:00`).toLocaleString('en-CA', { month: 'short', day: 'numeric' })
  return `${date} · ${income.description} ($${Number(income.remaining ?? 0).toFixed(2)} left)`
}

const saving = ref(false)
const error = ref('')
function save() {
  // (Enter in a regular expense's boxes: its own Add does it, enterKey.js.)
  if (regular.value) return
  if (!form.date) {
    error.value = 'Pick a due date.'
    return
  }
  // (A sum typed in it, e.g. 40+5.99: its answer.)
  const sum = calculate(form.amount)
  const amount = sum === null ? String(form.amount).replace(/[$,\s]/g, '') : String(sum)
  if (!/^\d+(\.\d{0,2})?$|^\.\d{1,2}$/.test(amount)) {
    error.value = 'Type the amount as a number, e.g. 45.99.'
    return
  }
  if (!form.income) {
    error.value = 'Pick which income it comes from.'
    return
  }
  saving.value = true
  error.value = ''
  router.post('/expense', { ...form, amount }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => emit('close'),
    onError: errors => { error.value = Object.values(errors)[0] ?? 'It could not be added.' },
    onFinish: () => { saving.value = false },
  })
}
</script>

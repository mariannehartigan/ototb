<template>
  <form class="addExpense" @submit.prevent="save">
    <!-- An expense on the plan only (not on the Bills tab), from the income
         chosen in "Comes from". A rerun keeps it. -->
    <div class="addExpenseTitle">Add an expense</div>
    <div class="addExpenseFields">
      <label>
        <span>Due date</span>
        <input ref="first" v-model="form.date" type="date" required />
      </label>
      <label class="addExpenseDescription">
        <span>Description</span>
        <input v-model="form.description" required />
      </label>
      <label>
        <span>Amount</span>
        <input v-model="form.amount" type="number" step="0.01" min="0" required />
      </label>
      <label>
        <span>From account</span>
        <FromAccountDropdown v-model="form.account_taken_from" placeholder="--account taken from--" />
      </label>
      <label>
        <span>Preauth/Manual</span>
        <select v-model="form.manual_or_automatic">
          <option value="">--select--</option>
          <option value="automatic">Preauthorized</option>
          <option value="manual">Manual</option>
        </select>
      </label>
      <!-- Shown once the due date is in (the incomes it can come from
           depend on it). -->
      <label v-if="form.date" class="addExpenseIncome">
        <span>Comes from</span>
        <select v-model="form.income">
          <option v-if="anyReceived" value="still_to_come">Bills still to come out</option>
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
  </form>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import FromAccountDropdown from '../Components/FromAccountDropdown.vue'

const emit = defineEmits(['close'])

const form = reactive({
  date: '',
  description: '',
  amount: '',
  account_taken_from: '',
  manual_or_automatic: '',
  income: 'best',
})

const first = ref(null)
onMounted(() => first.value?.focus())

const day = date => String(date ?? '').slice(0, 10)
const incomes = computed(() => usePage().props.incomesWithExpenses ?? [])

// The incomes it can come from: not received yet, on or before the due date.
const openIncomes = computed(() => incomes.value.filter(income =>
  !income.received && Number(income.amount) > 0 && form.date && day(income.date) <= form.date))
const anyReceived = computed(() => incomes.value.some(income => income.received))

// The due date moved before the income chosen: back to "Whatever works best".
watch(openIncomes, list => {
  if (!['best', 'still_to_come'].includes(form.income) && !list.some(income => String(income.id) === form.income)) {
    form.income = 'best'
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
  saving.value = true
  error.value = ''
  router.post('/expense', { ...form, account_taken_from: form.account_taken_from || null, manual_or_automatic: form.manual_or_automatic || null }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => emit('close'),
    onError: errors => { error.value = Object.values(errors)[0] ?? 'It could not be added.' },
    onFinish: () => { saving.value = false },
  })
}
</script>

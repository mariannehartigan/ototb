<template>
  <!-- One mortgage on one line. An existing one saves as soon as a box is
       changed; the add row (no mortgage given) saves with its Add button. -->
  <!-- The add row: Enter in a box presses Add (see enterKey.js). -->
  <div class="mortgageRow" :class="isNew ? 'mortgageAddRow' : 'incomeTableRow'" :data-enter-form="isNew ? '' : null">
    <!-- (The add row: an × at its top right closes it.) -->
    <button v-if="isNew" type="button" class="addCardClose" title="Close" aria-label="Close" @click="emit('close')"><svg viewBox="0 0 16 16" width="12" height="12" aria-hidden="true"><path d="M3.5 3.5l9 9M12.5 3.5l-9 9" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg></button>
    <div>
      <input type="text" v-model="form.description" :placeholder="isNew ? 'e.g. Mortgage' : ''" @change="changed">
    </div>

    <div>
      <FrequencyDropdown v-model="form.frequency" :placeholder="isNew ? '--select--' : ''" @update:model-value="changed" />
    </div>

    <div>
      <MoneyInput type="text" v-model="form.amount" :placeholder="isNew ? 'amount' : ''" @change="changed" />
    </div>

    <div>
      <DayOfWeekDropdown v-if="form.frequency === 'weekly'" v-model="form.dayOfWeekForWeeklyBiweekly" @update:model-value="changed" />
      <DayOfMonthDropdown v-else-if="form.frequency === 'monthly'" v-model="form.dayDueForMonthly" @update:model-value="changed" />
      <VueDatePicker
        v-else-if="form.frequency"
        auto-apply
        v-model="form.dueDateForBiweeklyQuarterlyYearlyOnetime"
        model-type="yyyy-MM-dd"
        :time-config="{ enableTimePicker: false }"
        :formats="{ input: 'MMM d, yyyy' }"
        @update:model-value="changed"
      />
      <!-- Until a frequency is picked: a greyed-out box that does nothing. -->
      <div v-else class="dateDummy" aria-hidden="true">&nbsp;</div>
    </div>

    <div>
      <MoneyInput type="text" v-model="form.amountOwing" placeholder="0.00" @change="changed" />
    </div>

    <div>
      <input type="text" v-model="form.interestRate" placeholder="e.g. 4.25" @change="changed">
    </div>

    <!-- The amortization is a period (years and months, e.g. 29 years 11
         months) OR a date: filling in one clears the other. -->
    <div class="mortgagePeriod">
      <input
        type="text"
        v-model="form.amortizationYears"
        placeholder="25"
        aria-label="Years"
        @input="form.amortizationYears && (form.amortizationDate = '')"
        @change="changed"
      >
      <span class="mortgagePeriodUnit">yrs</span>
      <input
        type="text"
        v-model="form.amortizationMonths"
        placeholder="0"
        aria-label="Months"
        @input="form.amortizationMonths && (form.amortizationDate = '')"
        @change="changed"
      >
      <span class="mortgagePeriodUnit">mos</span>
    </div>

    <div class="mortgageOr">or</div>

    <div>
      <!-- With a period, the date box shows the end date worked out from it. -->
      <VueDatePicker
        auto-apply
        v-model="form.amortizationDate"
        :placeholder="calculatedEnd"
        model-type="yyyy-MM-dd"
        :time-config="{ enableTimePicker: false }"
        :formats="{ input: 'MMM d, yyyy' }"
        @update:model-value="value => { if (value) { form.amortizationYears = ''; form.amortizationMonths = '' } changed() }"
      />
    </div>

    <div>
      <MoneyInput type="text" v-model="form.homeValue" placeholder="0.00" @change="changed" />
    </div>

    <!-- Equity: the net sale price less what's owing (blank until there's a
         sale price). Worked out, not typed. -->
    <div class="mortgageEquity" :class="{ mortgageEquityNegative: equity < 0 }">{{ equity === null ? '' : dollarsWithCommas(equity) }}</div>

    <div>
      <input type="text" v-model="form.notes" class="notesBox" :class="{ notesEmpty: !form.notes }" @change="changed">
    </div>

    <div>
      <button v-if="isNew" type="button" class="addIncomeButton" data-enter-button @click="save">Add</button>
    </div>

    <div v-if="formError" class="mortgageError addIncomeError">{{ formError }}</div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import DayOfWeekDropdown from './Components/DayOfWeekDropdown.vue'
import DayOfMonthDropdown from './Components/DayOfMonthDropdown.vue'
import FrequencyDropdown from './Components/FrequencyDropdown.vue'

const props = defineProps({
  // A planned_expenses row marked is_mortgage, or none for the add row.
  mortgage: { type: Object, default: null },
})
// added: the add row's mortgage saved (Mortgage.vue hides the add row again).
const emit = defineEmits(['added', 'close'])

const isNew = !props.mortgage

// The payment in effect now (or its first one).
const payment = props.mortgage?.current_details?.[0] ?? props.mortgage?.planned_expense_details?.[0] ?? {}

// Show stored numbers without trailing zeros (4.250 → 4.25), blank if none.
const plain = value => (value == null || value === '' ? '' : String(Number(value)))
import { dollarsWithCommas, money } from '../money.js'
const day = value => String(value ?? '').slice(0, 10)

// Whether the saved mortgage's amortization is a period (years and/or months).
const hasPeriod = computed(() => Boolean(Number(props.mortgage?.amortization_years) || Number(props.mortgage?.amortization_months)))

const form = useForm({
  description: props.mortgage?.description ?? '',
  frequency: payment.frequency ?? '',
  amount: money(payment.amount),
  dayOfWeekForWeeklyBiweekly: payment.day_of_week_for_weekly_biweekly ?? '',
  dayDueForMonthly: payment.day_due_for_monthly == null ? '' : String(payment.day_due_for_monthly),
  dueDateForBiweeklyQuarterlyYearlyOnetime: day(payment.due_date_for_biweekly_quarterly_yearly_onetime),
  notes: props.mortgage?.notes ?? '',
  amountOwing: money(props.mortgage?.amount_owing),
  interestRate: plain(props.mortgage?.interest_rate),
  amortizationYears: plain(props.mortgage?.amortization_years),
  amortizationMonths: plain(props.mortgage?.amortization_months),
  // A period's end date is worked out, so only a date given directly shows here.
  amortizationDate: hasPeriod.value ? '' : day(props.mortgage?.end_date),
  homeValue: money(props.mortgage?.home_value),
})

// The end date worked out from the period (e.g. "Mar 30, 2046"), greyed in the date box.
const calculatedEnd = computed(() => {
  const end = props.mortgage?.end_date
  if (!(form.amortizationYears || form.amortizationMonths) || !end || !hasPeriod.value) return ''
  return new Date(day(end) + 'T00:00:00').toLocaleDateString('en-CA', { month: 'short', day: 'numeric', year: 'numeric' })
})

const formError = ref('')

function missingField(f) {
  if (!f.description) return 'Enter a description.'
  if (!f.frequency) return 'Choose the frequency.'
  if (f.amount === '') return 'Enter the amount.'
  if (f.frequency === 'weekly' && !f.dayOfWeekForWeeklyBiweekly) return 'Choose the day due.'
  if (f.frequency === 'monthly' && !f.dayDueForMonthly) return 'Choose the day of month.'
  if (['biweekly', 'quarterly', 'yearly', 'onetime'].includes(f.frequency) && !f.dueDateForBiweeklyQuarterlyYearlyOnetime) return 'Choose a due date.'
  return ''
}

// "$1,234" → "1234", "4.25%" → "4.25".
const number = value => String(value ?? '').replace(/[$,\s%]/g, '')

// The net sale price less the amount owing, as typed (null: no sale price,
// or not a number yet).
const equity = computed(() => {
  const sale = number(form.homeValue)
  if (sale === '') return null
  const value = Number(sale) - Number(number(form.amountOwing) || 0)
  return Number.isFinite(value) ? value : null
})

// An existing mortgage saves on every change, once its payment is complete.
function changed() {
  if (!isNew) save()
}

function save() {
  const data = {
    ...form.data(),
    amount: number(form.amount),
    amountOwing: number(form.amountOwing) || null,
    interestRate: number(form.interestRate) || null,
    amortizationYears: number(form.amortizationYears) || null,
    amortizationMonths: number(form.amortizationMonths) || null,
    amortizationDate: form.amortizationDate || null,
    homeValue: number(form.homeValue) || null,
  }

  formError.value = missingField(data)
  if (formError.value) return

  const options = {
    preserveScroll: true, preserveState: true,
    onSuccess: () => {
      formError.value = ''
      if (isNew) {
        form.reset()
        emit('added')
      }
    },
    onError: errors => { formError.value = Object.values(errors)[0] ?? '' },
  }

  if (isNew) {
    form.transform(() => data).post('/mortgage', options)
  } else {
    form.transform(() => data).put('/mortgage/' + props.mortgage.id, options)
  }
}
</script>

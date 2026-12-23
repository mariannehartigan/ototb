<template>
    <!-- Adds a budget item (labelled box under the table) or a future change
         to one (a row in the table). Both use the table's columns, so they
         line up. -->
    <div class="upcomingBudgetRow" :class="labelled ? 'addIncomeCard' : 'incomeTableRow futureChangeForm'">

        <!-- Description -->
        <div>
            <label v-if="labelled" class="addIncomeLabel">Description</label>
            <input
                v-if="!isFutureChange"
                type="text"
                v-model="budgetForm.description"
            >
            <!-- A future change's takes-effect date goes here, indented. -->
            <VueDatePicker
                v-else
                class="futureChangeDate"
                auto-apply
                placeholder="takes effect"
                v-model="budgetForm.effectiveDate"
                model-type="yyyy-MM-dd"
                :time-config="{ enableTimePicker: false }"
                :formats="{ input: 'MMM d, yyyy' }"
            />
        </div>

        <!-- Amount -->
        <div>
            <label v-if="labelled" class="addIncomeLabel">Amount</label>
            <input
                type="text"
                v-model="budgetForm.amount"
                :placeholder="isFutureChange ? '' : 'amount'">
        </div>

        <!-- Frequency -->
        <div>
            <label v-if="labelled" class="addIncomeLabel">Frequency</label>
            <FrequencyDropdown
                no-biweekly
                v-model="budgetForm.frequency"
                :placeholder="isFutureChange ? '' : '--select--'"
            />
        </div>

        <!-- Due -->
        <div>
            <label v-if="labelled" class="addIncomeLabel">{{ dueLabel }}</label>
            <!-- Until a frequency is picked: a greyed-out box that does nothing. -->
            <div v-if="!budgetForm.frequency" class="dateDummy" aria-hidden="true">&nbsp;</div>

            <!-- Weekly items are added together into each week's budget. -->
            <span v-if="budgetForm.frequency === 'weekly'" class="addIncomeNote budgetWeeklyNote">
                {{ budgetDayLabel }}
            </span>

            <DayOfMonthDropdown
                v-if="budgetForm.frequency === 'monthly'"
                v-model="budgetForm.dayForMonthly"
            />

            <VueDatePicker
                v-if="usesDate"
                auto-apply
                v-model="budgetForm.dateForQuarterlyYearlyOnetime"
                :placeholder="isFutureChange ? '' : undefined"
                model-type="yyyy-MM-dd"
                :time-config="{ enableTimePicker: false }"
                :formats="{ input: 'MMM d, yyyy' }"
                class="vueDatePicker"
            />
        </div>

        <!-- From account -->
        <div>
            <label v-if="labelled" class="addIncomeLabel">From account</label>
            <FromAccountDropdown v-model="budgetForm.accountTakenFrom" />
        </div>

        <!-- End date -->
        <div>
            <label v-if="labelled" class="addIncomeLabel">End date (if known)</label>
            <VueDatePicker
                v-if="!isFutureChange"
                auto-apply
                v-model="budgetForm.endDate"
                model-type="yyyy-MM-dd"
                :time-config="{ enableTimePicker: false }"
                :formats="{ input: 'MMM d, yyyy' }" />
            <!-- A future change can be for one budget only, then it goes back. -->
            <label v-else class="oneTimeChangeLabel">
                <input v-model="budgetForm.oneTime" type="checkbox">
                One-time change
            </label>
        </div>

        <!-- Tithe (set on the budget item, not on a future change) -->
        <div>
            <label v-if="labelled" class="addIncomeLabel">Is tithe?</label>
            <input
                v-if="!isFutureChange"
                v-model="budgetForm.tithe"
                type="checkbox"
            >
        </div>

        <!-- Notes -->
        <div>
            <label v-if="labelled" class="addIncomeLabel">Notes</label>
            <input
                v-if="!isFutureChange"
                type="text"
                v-model="budgetForm.notes"
            >
        </div>

        <div class="upcomingBudgetAddCol">
            <div v-if="formError" class="addIncomeError">{{ formError }}</div>
            <button type="button" class="addIncomeButton" @click="submitBudget">
              {{ labelled ? 'Add budget item' : 'Add' }}
            </button>
        </div>

    </div>
</template>


<script setup>
import { computed, ref, watch } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import DayOfMonthDropdown from '../Components/DayOfMonthDropdown.vue'
import FromAccountDropdown from '../Components/FromAccountDropdown.vue'
import FrequencyDropdown from '../Components/FrequencyDropdown.vue'
import { useBudgetDayLabel } from './budgetDay.js'

// e.g. "Fridays", under Due for a weekly item.
const budgetDayLabel = useBudgetDayLabel()

const props = defineProps({
  type: String,
  plannedBudget: Object,
  details: Array,
  // Show a label above each field (the add box under the table).
  labelled: Boolean,
})

// "added" tells the budget row to close the future-change form.
const emit = defineEmits(['added'])

// A future change only needs what's different (e.g. just the amount) plus the
// takes-effect date. Fields left blank keep the values in effect on that date.
const isFutureChange = props.type === 'addFutureChangeToCurrentBudget'

// The bank (debit) account's name when there's just one, or "".
function onlyDebitAccountName() {
  const debit = (usePage().props.debitCreditAccounts ?? []).filter(account => account.type === 'debit')
  return debit.length === 1 ? debit[0].description : ''
}

const budgetForm = useForm({
  type: props.type,
  plannedBudgetId: isFutureChange ? props.plannedBudget.id : null,
  description: '',
  amount: '',
  // A new item starts on the bank account if there's only one. (A future
  // change starts blank: blank keeps the account it has.)
  accountTakenFrom: isFutureChange ? '' : onlyDebitAccountName(),
  endDate: '',
  frequency: '',
  dayForMonthly: '',
  dateForQuarterlyYearlyOnetime: '',
  effectiveDate: '',
  // A future change for the next budget only (then it goes back to how it was).
  oneTime: false,
  // Ticked only for budget items that are tithes themselves (e.g. giving).
  tithe: false,
  notes: '',
})

// Bank accounts added (or taken away) while the box is open: follow along,
// unless an account has been picked already.
if (!isFutureChange) {
  watch(onlyDebitAccountName, (name, before) => {
    if (budgetForm.accountTakenFrom === '' || budgetForm.accountTakenFrom === before) {
      budgetForm.accountTakenFrom = name
    }
    budgetForm.defaults('accountTakenFrom', name)
  })
}

const usesDate = computed(() => ['quarterly', 'yearly', 'onetime'].includes(budgetForm.frequency))

// Label over the "Due" field in the labelled box, by frequency.
const dueLabel = computed(() => ({
  weekly: 'Due',
  monthly: 'Day of month',
  quarterly: 'A recent due date',
  yearly: 'Due date',
  onetime: 'Due date',
}[budgetForm.frequency] ?? 'Date'))

function detailInEffectOn(date) {
  const sorted = [...(props.details ?? [])]
    .sort((a, b) => (a.first_date_of_change ?? '').localeCompare(b.first_date_of_change ?? ''))
  return sorted.filter(detail => (detail.first_date_of_change ?? '') <= date).at(-1) ?? sorted[0] ?? null
}

// A future change with its blank fields filled in from the details in effect
// on the takes-effect date. A new frequency needs its own due date or day.
function futureChangeWithUnchangedFilledIn() {
  const f = JSON.parse(JSON.stringify(budgetForm.data()))
  const base = f.effectiveDate && detailInEffectOn(f.effectiveDate)
  if (!base) return f

  const sameFrequency = !f.frequency || f.frequency === base.frequency
  f.frequency = f.frequency || base.frequency
  if (f.amount === '') f.amount = base.amount
  if (f.accountTakenFrom === '') f.accountTakenFrom = base.account_taken_from ?? ''

  if (sameFrequency) {
    f.dayForMonthly ||= base.day_for_monthly == null ? '' : String(base.day_for_monthly)
    f.dateForQuarterlyYearlyOnetime ||= base.date_for_biweekly_quarterly_yearly_onetime ?? ''
  }

  return f
}

// What still needs filling in before the item can be added, or "".
const formError = ref('')

function missingField(f) {
  if (isFutureChange && !f.effectiveDate) return 'Choose when it takes effect.'
  if (!isFutureChange && !f.description) return 'Enter a description.'
  if (!f.frequency) return 'Choose the frequency.'
  if (f.amount === '') return 'Enter the amount.'
  if (isNaN(Number(f.amount))) return 'The amount must be a number.'
  if (f.frequency === 'monthly' && !f.dayForMonthly) return 'Choose the day of month.'
  if (['quarterly', 'yearly', 'onetime'].includes(f.frequency) && !f.dateForQuarterlyYearlyOnetime) return 'Choose a due date.'
  return ''
}

function submitBudget() {
  const data = isFutureChange ? futureChangeWithUnchangedFilledIn() : budgetForm.data()
  formError.value = missingField(data)
  if (formError.value) return

  budgetForm.transform(() => data).post('/plannedbudget', {
    preserveScroll: true, preserveState: true,
    onSuccess: () => {
      budgetForm.reset()
      formError.value = ''
      emit('added')
    },
  })
}
</script>

<template>
    <!-- Adds a bill (labelled box under the table) or a future change to one
         (a row in the table). Both use the table's columns, so they line up. -->
    <!-- data-enter-form: Enter in a box presses Add (see enterKey.js). -->
    <div class="upcomingFixedExpenseRow" :class="labelled ? 'addIncomeCard' : 'incomeTableRow futureChangeForm'" data-enter-form>

        <!-- Description -->
        <div class="upcomingFixedExpenseDescriptionCol">
            <label v-if="labelled" class="addIncomeLabel">Description</label>
            <input
                v-if="!isFutureChange"
                ref="descriptionInput"
                type="text"
                v-model="billForm.description"
            >
            <!-- A future change's takes-effect date goes here, indented. -->
            <VueDatePicker
                v-else
                class="futureChangeDate"
                auto-apply
                placeholder="takes effect"
                v-model="billForm.effectiveDate"
                model-type="yyyy-MM-dd"
                :time-config="{ enableTimePicker: false }"
                :formats="{ input: 'MMM d, yyyy' }"
            />
        </div>

        <!-- Amount -->
        <div class="upcomingFixedExpenseAmountCol">
            <label v-if="labelled" class="addIncomeLabel">Amount</label>
            <MoneyInput type="text"
                v-model="billForm.amount"
                :placeholder="isFutureChange ? '' : 'amount'" />
        </div>

        <!-- Frequency -->
        <div class="upcomingFixedExpenseFrequencyCol">
            <label v-if="labelled" class="addIncomeLabel">Frequency</label>
            <FrequencyDropdown
                v-model="billForm.frequency"
                :placeholder="isFutureChange ? '' : '--select--'"
            />
        </div>

        <!-- Due -->
        <div class="upcomingFixedExpenseDueCol">
            <label v-if="labelled" class="addIncomeLabel">{{ dueLabel }}</label>
            <!-- Until a frequency is picked: a greyed-out box that does nothing. -->
            <div v-if="!billForm.frequency" class="dateDummy" aria-hidden="true">&nbsp;</div>

            <DayOfWeekDropdown
                v-if="billForm.frequency === 'weekly'"
                v-model="billForm.dayOfWeekForWeeklyBiweekly"
            />

            <DayOfMonthDropdown
                v-if="billForm.frequency === 'monthly'"
                v-model="billForm.dayDueForMonthly"
            />

            <template v-if="usesDueDate">
                <VueDatePicker
                    auto-apply
                    v-model="billForm.dueDateForBiweeklyQuarterlyYearlyOnetime"
                    :placeholder="isFutureChange ? '' : undefined"
                    model-type="yyyy-MM-dd"
                    :time-config="{ enableTimePicker: false }"
                    :formats="{ input: 'MMMM d, yyyy' }"
                    class="vueDatePicker"
                />
                <span
                    v-if="billForm.frequency === 'biweekly' && billForm.dueDateForBiweeklyQuarterlyYearlyOnetime"
                    class="addIncomeNote"
                >
                    every other {{ getDayOfWeek(billForm.dueDateForBiweeklyQuarterlyYearlyOnetime) }}
                </span>
            </template>
        </div>

        <!-- From account -->
        <div class="upcomingFixedExpenseFromAccountCol">
            <label v-if="labelled" class="addIncomeLabel">From account</label>
            <FromAccountDropdown v-model="billForm.accountTakenFrom" />
        </div>

        <!-- Preauthorized (set on the bill, not on a future change) -->
        <div class="upcomingFixedExpensePreauthorizedCol">
            <label v-if="labelled" class="addIncomeLabel">Preauthorized?</label>
            <input
                v-if="!isFutureChange"
                v-model="billForm.preauthorized"
                type="checkbox"
            >
        </div>

        <!-- Tithe (set on the bill, not on a future change) -->
        <div class="upcomingFixedExpenseTitheCol">
            <label v-if="labelled" class="addIncomeLabel">Is tithe?</label>
            <input
                v-if="!isFutureChange"
                v-model="billForm.tithe"
                type="checkbox"
            >
        </div>

        <!-- Assigned to income. Adding a bill: tick the box to pick an income.
             (A future change just has the list; blank keeps what it was.) -->
        <div class="upcomingFixedExpenseAssignedToIncomeCol">
            <label v-if="labelled" class="addIncomeLabel addIncomeCheckboxLabel">
                <input v-model="assignToIncome" type="checkbox">
                Assign to income
            </label>
            <select v-if="!labelled || assignToIncome" v-model="billForm.plannedIncomeId">
                <option :value="null">{{ isFutureChange ? '' : '--select--' }}</option>
                <option
                    v-for="income in plannedIncomes"
                    :key="income.id"
                    :value="income.id"
                >
                    {{ income.description }}
                </option>
            </select>
        </div>

        <!-- End date -->
        <div class="upcomingFixedExpenseEndDateCol">
            <label v-if="labelled" class="addIncomeLabel">End date <span class="addIncomeOptional">(if known)</span></label>
            <VueDatePicker
                v-if="!isFutureChange"
                auto-apply
                v-model="billForm.endDate"
                model-type="yyyy-MM-dd"
                :time-config="{ enableTimePicker: false }"
                :formats="{ input: 'MMMM d, yyyy' }" />
            <!-- A future change can be for one bill only, then it goes back. -->
            <label v-else class="oneTimeChangeLabel">
                <input v-model="billForm.oneTime" type="checkbox">
                One-time change
            </label>
        </div>

        <!-- Notes -->
        <div class="upcomingFixedExpenseNotesCol">
            <label v-if="labelled" class="addIncomeLabel">Notes <span class="addIncomeOptional">(optional)</span></label>
            <input
                v-if="!isFutureChange"
                type="text"
                v-model="billForm.notes"
                class="notesBox" :class="{ notesEmpty: !billForm.notes }"
            >
        </div>

        <div class="upcomingFixedExpenseAddCol">
            <div v-if="formError" class="addIncomeError">{{ formError }}</div>
            <button type="button" class="addIncomeButton" data-enter-button :disabled="saving" @click="submitBill">
              {{ closeOnSave ? (saving ? 'Adding...' : 'Add') : labelled ? 'Add bill' : 'Add' }}
            </button>
        </div>

    </div>
</template>


<script setup>
import { computed, nextTick, ref } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import DayOfWeekDropdown from '../Components/DayOfWeekDropdown.vue'
import DayOfMonthDropdown from '../Components/DayOfMonthDropdown.vue'
import FrequencyDropdown from '../Components/FrequencyDropdown.vue'
import FromAccountDropdown from '../Components/FromAccountDropdown.vue'
import { monthStart, pendingId, showNow } from '../../showNow.js'

const props = defineProps({
  type: String,
  plannedFixedExpense: Object,
  details: Array,
  // Show a label above each field (the add box under the table).
  labelled: Boolean,
  // (Add expense on the Current tab: "added" once it's saved, and the form
  // kept as typed until then, for the box to close.)
  closeOnSave: Boolean,
})

// Waiting for the save (closeOnSave only).
const saving = ref(false)

// "added" tells the bill row to close the future-change form.
const emit = defineEmits(['added'])

// After adding: back to Description, ready for the next one.
const descriptionInput = ref(null)
const focusDescription = () => nextTick(() => descriptionInput.value?.focus())

const plannedIncomes = computed(() => usePage().props.plannedIncomes ?? [])

// A future change only needs what's different (e.g. just the amount) plus the
// takes-effect date. Fields left blank keep the values in effect on that date.
const isFutureChange = props.type === 'addFutureChangeToCurrentFixedExpense'

const billForm = useForm({
  type: props.type,
  plannedFixedExpenseId: isFutureChange ? props.plannedFixedExpense.id : null,
  description: '',
  amount: '',
  // Starts blank. (A future change left blank keeps the account it has.)
  accountTakenFrom: '',
  plannedIncomeId: null,
  endDate: '',
  // A new bill starts monthly. (A future change starts blank: blank keeps the
  // frequency it has.)
  frequency: isFutureChange ? '' : 'monthly',
  dueDateForBiweeklyQuarterlyYearlyOnetime: '',
  dayOfWeekForWeeklyBiweekly: '',
  dayDueForMonthly: '',
  effectiveDate: '',
  // A future change for the next bill only (then it goes back to how it was).
  oneTime: false,
  // Ticked only for bills that are tithes themselves (e.g. a church donation).
  tithe: false,
  // Ticked for bills that come out automatically.
  preauthorized: false,
  // Ticked for the bill that is the mortgage payment.
  isMortgage: false,
  notes: '',
})

const usesDueDate = computed(() => ['biweekly', 'quarterly', 'yearly', 'onetime'].includes(billForm.frequency))

// Label over the "Due" field in the labelled box, by frequency.
const dueLabel = computed(() => ({
  weekly: 'Day due',
  biweekly: 'A recent due date',
  monthly: 'Day of month (earliest)',
  quarterly: 'A recent due date',
  yearly: 'Due date',
  onetime: 'Due date',
}[billForm.frequency] ?? 'Date'))

function getDayOfWeek(date) {
  return new Date(date + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'long' })
}

function detailInEffectOn(date) {
  const sorted = [...(props.details ?? [])].sort((a, b) => a.effective_date.localeCompare(b.effective_date))
  return sorted.filter(detail => detail.effective_date <= date).at(-1) ?? sorted[0] ?? null
}

// A future change with its blank fields filled in from the details in effect
// on the takes-effect date. A new frequency needs its own due date or day.
function futureChangeWithUnchangedFilledIn() {
  const f = JSON.parse(JSON.stringify(billForm.data()))
  const base = f.effectiveDate && detailInEffectOn(f.effectiveDate)
  if (!base) return f

  const sameFrequency = !f.frequency || f.frequency === base.frequency
  f.frequency = f.frequency || base.frequency
  if (f.amount === '') f.amount = base.amount
  if (f.accountTakenFrom === '') f.accountTakenFrom = base.account_taken_from ?? ''
  if (f.plannedIncomeId === null) f.plannedIncomeId = base.planned_income_id ?? null

  if (sameFrequency) {
    f.dueDateForBiweeklyQuarterlyYearlyOnetime ||= base.due_date_for_biweekly_quarterly_yearly_onetime ?? ''
    f.dayOfWeekForWeeklyBiweekly ||= base.day_of_week_for_weekly_biweekly ?? ''
    f.dayDueForMonthly ||= base.day_due_for_monthly == null ? '' : String(base.day_due_for_monthly)
  }

  return f
}

// What still needs filling in before the bill can be added, or "".
const formError = ref('')

// The Assign to income box in the add box: unticked, the bill isn't assigned.
const assignToIncome = ref(false)

function missingField(f) {
  if (isFutureChange && !f.effectiveDate) return 'Choose when it takes effect.'
  if (!isFutureChange && !f.description) return 'Enter a description.'
  if (!f.frequency) return 'Choose the frequency.'
  if (f.amount === '') return 'Enter the amount.'
  if (f.frequency === 'weekly' && !f.dayOfWeekForWeeklyBiweekly) return 'Choose the day due.'
  if (f.frequency === 'monthly' && !f.dayDueForMonthly) return 'Choose the day of month.'
  if (['biweekly', 'quarterly', 'yearly', 'onetime'].includes(f.frequency) && !f.dueDateForBiweeklyQuarterlyYearlyOnetime) return 'Choose a due date.'
  return ''
}

function submitBill() {
  if (props.labelled && !assignToIncome.value) billForm.plannedIncomeId = null
  const data = isFutureChange ? futureChangeWithUnchangedFilledIn() : billForm.data()
  formError.value = missingField(data)
    || (props.labelled && assignToIncome.value && !data.plannedIncomeId ? 'Choose the income.' : '')
  if (formError.value) return

  // The server takes a monthly bill's amount and day as a one-item list.
  data.monthlyPays = [{ amount: data.amount, dayDueForMonthly: data.dayDueForMonthly }]

  // Show it in the table straight away; the server's reply replaces it.
  const typed = JSON.parse(JSON.stringify(billForm.data()))
  const typedAssign = assignToIncome.value
  let serverErrors = {}
  // (Made once, so it keeps its id while it waits to be saved.)
  const id = pendingId()
  const shown = isFutureChange
    ? pendingDetail(data, props.plannedFixedExpense.id, data.effectiveDate)
    : {
        id,
        description: data.description,
        start_date: monthStart(),
        end_date: data.endDate || null,
        tithe: Boolean(data.tithe),
        preauthorized: data.preauthorized,
        is_mortgage: false,
        notes: data.notes,
        planned_expense_details: [pendingDetail(data, id, monthStart())],
      }
  const options = showNow(['plannedFixedExpenses'], pageProps => {
    const bills = pageProps.plannedFixedExpenses ?? []
    if (isFutureChange) {
      bills.find(item => item.id === props.plannedFixedExpense.id)?.planned_expense_details.push({ ...shown })
    } else {
      bills.push(JSON.parse(JSON.stringify(shown)))
    }
  }, {
    preserveScroll: true, preserveState: true,
    onError: errors => { serverErrors = errors },
    onSuccess: () => { if (props.closeOnSave) emit('added') },
    onFinish: () => { saving.value = false },
    // Not saved: put back what was typed (and say why).
    onNotSaved: () => {
      Object.assign(billForm, typed)
      assignToIncome.value = typedAssign
      formError.value = Object.values(serverErrors)[0] ?? 'Not saved. Please try again.'
    },
  })

  // (Sent as it is, not through the form, which is cleared for the next bill.)
  router.post('/plannedfixedexpense', data, options)
  if (props.closeOnSave) {
    saving.value = true
    formError.value = ''
    return
  }

  billForm.reset()
  assignToIncome.value = false
  formError.value = ''
  emit('added')
  focusDescription()
}

// A bill's details as the table shows them, before the server has saved them.
function pendingDetail(data, billId, effectiveDate) {
  return {
    id: pendingId(),
    planned_expense_id: billId,
    planned_income_id: data.plannedIncomeId ?? null,
    amount: data.amount,
    account_taken_from: data.accountTakenFrom,
    frequency: data.frequency,
    day_of_week_for_weekly_biweekly: data.dayOfWeekForWeeklyBiweekly || null,
    day_due_for_monthly: data.frequency === 'monthly' ? (data.dayDueForMonthly || null) : null,
    due_date_for_biweekly_quarterly_yearly_onetime: data.dueDateForBiweeklyQuarterlyYearlyOnetime || null,
    effective_date: effectiveDate,
    one_time: Boolean(data.oneTime),
    revert_of_detail_id: null,
  }
}
</script>

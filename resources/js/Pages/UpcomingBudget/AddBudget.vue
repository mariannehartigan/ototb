<template>
    <!-- Adds a budget item (the line at the end of a section) or a future
         change to one (a line under it). Both use the section's columns, so
         they line up. The section decides the frequency.
         data-enter-form: Enter in a box presses Add (see enterKey.js). -->
    <div class="upcomingBudgetRow incomeTableRow" :class="[isFutureChange ? 'futureChangeForm' : 'budgetAddRow', { noDueColumn: frequency === 'weekly' }]" data-enter-form>

        <!-- Description -->
        <div>
            <input
                v-if="!isFutureChange"
                ref="descriptionInput"
                type="text"
                placeholder="description"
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
            <input
                type="text"
                v-model="budgetForm.amount" v-money
                :placeholder="isFutureChange ? '' : 'amount'">
        </div>

        <!-- Due (none for weekly items: they're on their weekly budget's day) -->
        <div v-if="frequency !== 'weekly'">
            <DayOfMonthDropdown
                v-if="frequency === 'monthly'"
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

        <!-- From account (none for weekly items: it's on their weekly budget) -->
        <div v-if="frequency !== 'weekly'">
            <FromAccountDropdown v-model="budgetForm.accountTakenFrom" />
        </div>

        <!-- End date (none for one-time items) -->
        <div>
            <VueDatePicker
                v-if="!isFutureChange && frequency !== 'onetime'"
                auto-apply
                v-model="budgetForm.endDate"
                model-type="yyyy-MM-dd"
                :time-config="{ enableTimePicker: false }"
                :formats="{ input: 'MMM d, yyyy' }" />
            <!-- A future change can be for one budget only, then it goes back. -->
            <label v-if="isFutureChange" class="oneTimeChangeLabel">
                <input v-model="budgetForm.oneTime" type="checkbox">
                One-time change
            </label>
        </div>

        <!-- Tithe (set on the budget item, not on a future change) -->
        <div>
            <input
                v-if="!isFutureChange"
                v-model="budgetForm.tithe"
                type="checkbox"
            >
        </div>

        <!-- A new item's starting amount (its balance on the Plan tab starts
             there; not shown on the Budget tab). On the add line it's under
             the Notes heading, and Notes goes in the last cell, before Add. -->
        <div>
            <input
                v-if="!isFutureChange"
                v-model="budgetForm.startingAmount" v-money
                type="text"
                inputmode="decimal"
                class="budgetStartingAmount"
                placeholder="Starting amount"
                title="Starting amount (optional): where its balance on the Plan tab starts"
            >
        </div>

        <!-- Notes, then Add. -->
        <div class="budgetAddCell">
            <input
                v-if="!isFutureChange"
                type="text"
                v-model="budgetForm.notes"
                class="budgetAddNotes notesBox"
                :class="{ notesEmpty: !budgetForm.notes }"
                placeholder="Notes"
                title="Notes (optional)"
            >
            <button type="button" class="addIncomeButton" data-enter-button @click="submitBudget">Add</button>
        </div>

        <!-- What still needs filling in, on its own line. -->
        <div v-if="formError" class="addIncomeError budgetAddError">{{ formError }}</div>

    </div>
</template>


<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import { monthStart, pendingId, showNow } from '../../showNow.js'
import DayOfMonthDropdown from '../Components/DayOfMonthDropdown.vue'
import FromAccountDropdown from '../Components/FromAccountDropdown.vue'
import { onlyDebitAccountName } from '../Components/onlyDebitAccount.js'
import FrequencyDropdown from '../Components/FrequencyDropdown.vue'


const props = defineProps({
  type: String,
  plannedBudget: Object,
  details: Array,
  // The section's frequency: weekly, monthly, quarterly, yearly or onetime.
  frequency: String,
  // Weekly: which weekly budget it's added to (null: the first one).
  weeklyBudgetId: { type: Number, default: null },
  // Weekly, an extra weekly budget: saves it if it's a draft not saved yet,
  // and gives its id (a promise), before the item is added.
  ensureWeeklyBudget: { type: Function, default: null },
})

// "added" tells the budget row to close the future-change form.
const emit = defineEmits(['added'])

// After adding: back to Description, ready for the next one.
const descriptionInput = ref(null)
const focusDescription = () => nextTick(() => descriptionInput.value?.focus())

// A future change only needs what's different (e.g. just the amount) plus the
// takes-effect date. Fields left blank keep the values in effect on that date.
const isFutureChange = props.type === 'addFutureChangeToCurrentBudget'

const budgetForm = useForm({
  type: props.type,
  plannedBudgetId: isFutureChange ? props.plannedBudget.id : null,
  weeklyBudgetId: props.weeklyBudgetId,
  description: '',
  amount: '',
  // A new item starts on the bank account if there's only one. (A future
  // change starts blank: blank keeps the account it has.)
  accountTakenFrom: isFutureChange ? '' : onlyDebitAccountName(),
  endDate: '',
  // A new item gets its section's frequency. A future change keeps the
  // frequency it has (blank is filled in on saving).
  frequency: isFutureChange ? '' : props.frequency,
  // A new monthly item is due on the last day of the month unless another
  // day is picked. (A future change starts blank: blank keeps the day it has.)
  dayForMonthly: !isFutureChange && props.frequency === 'monthly' ? '100' : '',
  dateForQuarterlyYearlyOnetime: '',
  effectiveDate: '',
  // A future change for the next budget only (then it goes back to how it was).
  oneTime: false,
  // Ticked only for budget items that are tithes themselves (e.g. giving).
  tithe: false,
  notes: '',
  // A new item's balance on the Plan tab starts here (blank: at nothing).
  startingAmount: '',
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

const usesDate = computed(() => ['quarterly', 'yearly', 'onetime'].includes(props.frequency))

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
  if (!isFutureChange && f.startingAmount !== '' && isNaN(Number(f.startingAmount))) return 'The starting amount must be a number.'
  return ''
}

async function submitBudget() {
  const data = isFutureChange ? futureChangeWithUnchangedFilledIn() : budgetForm.data()
  formError.value = missingField(data)
  if (formError.value) return

  // A draft weekly budget: save it first, then add the item to it.
  if (props.ensureWeeklyBudget) {
    try {
      data.weeklyBudgetId = await props.ensureWeeklyBudget()
    } catch {
      formError.value = 'The weekly budget could not be saved. Please try again.'
      return
    }
  }

  // Show it in the table straight away; the server's reply replaces it.
  const typed = JSON.parse(JSON.stringify(budgetForm.data()))
  let serverErrors = {}
  // (Made once, so it keeps its id while it waits to be saved.)
  const id = pendingId()
  const shown = isFutureChange
    ? pendingDetail(data, props.plannedBudget.id, data.effectiveDate)
    : {
        id,
        description: data.description,
        end_date: data.endDate || null,
        tithe: Boolean(data.tithe),
        notes: data.notes,
        weekly_budget_id: data.weeklyBudgetId ?? null,
        planned_budget_details: [pendingDetail(data, id, monthStart())],
      }
  const options = showNow(['plannedBudgets'], pageProps => {
    const budgets = pageProps.plannedBudgets ?? []
    if (isFutureChange) {
      budgets.find(item => item.id === props.plannedBudget.id)?.planned_budget_details.push({ ...shown })
    } else {
      budgets.push(JSON.parse(JSON.stringify(shown)))
    }
  }, {
    preserveScroll: true, preserveState: true,
    onError: errors => { serverErrors = errors },
    // Not saved: put back what was typed (and say why).
    onNotSaved: () => {
      Object.assign(budgetForm, typed)
      formError.value = Object.values(serverErrors)[0] ?? 'Not saved. Please try again.'
    },
  })

  // (Sent as it is, not through the form, which is cleared for the next item.)
  router.post('/plannedbudget', data, options)

  budgetForm.reset()
  formError.value = ''
  emit('added')
  focusDescription()
}

// A budget item's details as the table shows them, before the server has
// saved them.
function pendingDetail(data, budgetId, start) {
  const day = new Date(start + 'T00:00:00')
  day.setDate(day.getDate() - 1)
  return {
    id: pendingId(),
    planned_budget_id: budgetId,
    frequency: data.frequency,
    amount: data.amount,
    account_taken_from: data.accountTakenFrom || null,
    day_for_monthly: data.frequency === 'monthly' ? (data.dayForMonthly || null) : null,
    date_for_biweekly_quarterly_yearly_onetime: ['quarterly', 'yearly', 'onetime'].includes(data.frequency)
      ? (data.dateForQuarterlyYearlyOnetime || null)
      : null,
    first_date_of_change: start,
    last_date_before_change: day.toISOString().split('T')[0],
    one_time: Boolean(data.oneTime),
    revert_of_detail_id: null,
  }
}
</script>

<template>

    <!-- data-enter-form: Enter in a box presses Add (see enterKey.js). -->
    <div class="upcomingIncomeRow" :class="labelled ? 'addIncomeCard' : 'incomeTableRow futureChangeForm'" data-enter-form>

        <!-- Description -->
        <div class="upcomingIncomeDescriptionCol">
            <label v-if="labelled" class="addIncomeLabel">Source</label>
            <input
                v-if="type === 'addNewIncome'"
                ref="descriptionInput"
                type="text"
                v-model="plannedIncomeForm.description"
                @blur="descriptionBlurred"
            >
            <!-- A future change's takes-effect date goes here, indented. -->
            <VueDatePicker
                v-else
                class="futureChangeDate"
                auto-apply
                placeholder="takes effect"
                v-model="plannedIncomeForm.effectiveDate"
                model-type="yyyy-MM-dd"
                :time-config="{ enableTimePicker: false }"
                :formats="{ input: 'MMMM d, yyyy' }"
            />
        </div>

        <!-- Amount -->
        <div class="upcomingIncomeAmountCol">
            <label v-if="labelled" class="addIncomeLabel">Amount</label>

            <!-- One amount for every frequency, so it's kept when the frequency
                 is picked after it (a monthly income's one pay gets it on Add). -->
            <div>
                <input
                    type="text"
                    v-model="plannedIncomeForm.amount"
                    :placeholder="isFutureChange ? '' : 'amount'">
            </div>

        </div>

        <!-- Frequency -->
        <div class="upcomingIncomeFrequencyCol">
            <label v-if="labelled" class="addIncomeLabel">Frequency</label>
            <FrequencyDropdown
                v-model="plannedIncomeForm.frequency"
                :placeholder="isFutureChange ? '' : '--select--'"
            />
        </div>

        <!-- Deposited -->
        <div class="upcomingIncomeDepositedCol">
            <label v-if="labelled" class="addIncomeLabel">{{ depositedLabel }}</label>
            <!-- Until a frequency is picked: a greyed-out box that does nothing. -->
            <div v-if="!plannedIncomeForm.frequency" class="dateDummy" aria-hidden="true">&nbsp;</div>

            <!-- Weekly -->
            <div v-if="plannedIncomeForm.frequency === 'weekly'">

                <DayOfWeekDropdown
                    v-model="plannedIncomeForm.dayOfWeekForWeeklyBiweekly"
                />

            </div>


            <!-- Biweekly -->
            <div v-if="plannedIncomeForm.frequency === 'biweekly'">

                <span>
                  <VueDatePicker
                      auto-apply
                      v-model="plannedIncomeForm.depositDateForBiweeklyQuarterlyYearlyOnetime"
                    :placeholder="isFutureChange ? '' : undefined"
                      model-type="yyyy-MM-dd"
                      :time-config="{ enableTimePicker: false }"
                      :formats="{ input: 'MMMM d, yyyy' }"
                      class="vueDatePicker"
                  />
                </span>                

                <span v-if="plannedIncomeForm.depositDateForBiweeklyQuarterlyYearlyOnetime" class="addIncomeNote">
                    every other
                    {{ getDayOfWeek(plannedIncomeForm.depositDateForBiweeklyQuarterlyYearlyOnetime) }}
                </span>

            </div>


            <!-- Monthly -->
            <div v-if="plannedIncomeForm.frequency === 'monthly'">

                <div
                    v-for="(pay, index) in plannedIncomeForm.monthlyPays"
                    :key="index"
                >
                    <DayOfMonthDropdown
                        v-model="pay.dayDepositedForMonthly"
                    />

                </div>

            </div>


            <!-- Quarterly -->
            <!-- A month and day; then all four pay dates in the year show, and
                 changing any one moves them all. -->
            <div v-if="plannedIncomeForm.frequency === 'quarterly'">
                <QuarterlyDatesDropdown v-model="plannedIncomeForm.depositDateForBiweeklyQuarterlyYearlyOnetime" />
            </div>


            <!-- Yearly -->
            <!-- Just a month and a day: it's the same every year. -->
            <div v-if="plannedIncomeForm.frequency === 'yearly'">
                <MonthDayDropdown v-model="plannedIncomeForm.depositDateForBiweeklyQuarterlyYearlyOnetime" />
            </div>


            <!-- One-time -->
            <div v-if="plannedIncomeForm.frequency === 'onetime'">


                <VueDatePicker
                    auto-apply
                    v-model="plannedIncomeForm.depositDateForBiweeklyQuarterlyYearlyOnetime"
                    :placeholder="isFutureChange ? '' : undefined"
                    model-type="yyyy-MM-dd"
                    :time-config="{ enableTimePicker: false }"
                    :formats="{ input: 'MMMM d, yyyy' }"
                    class="vueDatePicker"                    
                />

            </div>


        </div>


        <!-- End date -->
        <div class="upcomingIncomeEndDateCol">
            <label v-if="labelled" class="addIncomeLabel">End date <span class="addIncomeOptional">(if known)</span></label>
            <VueDatePicker
                auto-apply
                v-if="type === 'addNewIncome'" 
                v-model="plannedIncomeForm.endDate"
                model-type="yyyy-MM-dd"
                :time-config="{ enableTimePicker: false }"
                :formats="{ input: 'MMMM d, yyyy' }" />
            <!-- A future change can be for one pay only, then it goes back. -->
            <label v-else-if="isFutureChange" class="oneTimeChangeLabel">
                <input v-model="plannedIncomeForm.oneTime" type="checkbox">
                One-time change
            </label>
        </div>

        <!-- Tithe -->
        <div class="upcomingIncomeTitheCol">
            <label v-if="labelled" class="addIncomeLabel">Tithe from this income</label>
            <input
                v-model="plannedIncomeForm.tithe"
                type="checkbox"
            >
        </div>

        <!-- Notes -->
        <div class="upcomingIncomeNotesCol">
            <label v-if="labelled" class="addIncomeLabel">Notes <span class="addIncomeOptional">(optional)</span></label>

            <input
                v-if="type === 'addNewIncome'" 
                type="text"
                v-model="plannedIncomeForm.notes"
                :placeholder="labelled ? '' : 'notes'"
            >

        </div>

        <div class="upcomingIncomeAddCol">
            <div v-if="formError" class="addIncomeError">{{ formError }}</div>
            <button
                type="button"
                class="addIncomeButton"
                data-enter-button
                    @click="submitIncome">
              Add
            </button>
        </div>

    </div>



</template>


<script setup>
import { computed, nextTick, ref } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import DayOfWeekDropdown from '../Components/DayOfWeekDropdown.vue'
import DayOfMonthDropdown from '../Components/DayOfMonthDropdown.vue'
import MonthDayDropdown from '../Components/MonthDayDropdown.vue'
import QuarterlyDatesDropdown from '../Components/QuarterlyDatesDropdown.vue'
import FrequencyDropdown from '../Components/FrequencyDropdown.vue'

const props = defineProps({
  type: String,
  plannedIncome: Object,
  details: Array,
  // Show a label above each field (used when there is no income yet).
  labelled: Boolean,
})

// Label over the "Deposited" field in the labelled form, by frequency.
// "added" tells the income row to close the future-change form.
const emit = defineEmits(['added'])

// After adding: back to Description, ready for the next one.
const descriptionInput = ref(null)
const focusDescription = () => nextTick(() => descriptionInput.value?.focus())

const depositedLabel = computed(() => ({
  weekly: 'Day deposited',
  biweekly: 'A recent pay date',
  monthly: 'Day of month',
  quarterly: 'A pay day',
  yearly: 'Pay day each year',
  onetime: 'Pay date',
}[plannedIncomeForm.frequency] ?? 'Date'))

const descriptionFilled = ref('')

function descriptionBlurred() {
  if (plannedIncomeForm.description) {
    descriptionFilled.value = true
  }
}

// A future change only needs what's different (e.g. just the amount) plus the
// takes-effect date. Fields left blank keep the values in effect on that date.
const isFutureChange = props.type === 'addFutureChangeToCurrentIncome'

function detailInEffectOn(date) {
  const sorted = [...(props.details ?? [])].sort((a, b) => a.effective_date.localeCompare(b.effective_date))
  return sorted.filter(detail => detail.effective_date <= date).at(-1) ?? sorted[0] ?? null
}

const today = new Date().toISOString().split('T')[0]

const plannedIncomeForm = useForm({
  type: props.type,
  plannedIncomeId: props.type === 'addFutureChangeToCurrentIncome' ? props.plannedIncome.id : null,
  description: '',
  amount: '',
  startDate: '',
  // startDate: props.type === 'addNewIncome' ? new Date().toISOString().split('T')[0] : '',
  endDate: '',
  frequency: '',
  depositDateForBiweeklyQuarterlyYearlyOnetime: '',
  effectiveDate: '',
  // A future change for the next pay only (then it goes back to how it was).
  oneTime: false,
  // effectiveDate: new Date().toISOString().split('T')[0],
  dayOfWeekForWeeklyBiweekly: '',
  // A future change starts with the income's current tithe setting.
  // A new income follows the Tithe setting on the Settings tab.
  tithe: isFutureChange ? Boolean(detailInEffectOn(today)?.tithe) : Boolean(usePage().props.settings?.[0]?.tithe ?? true),
  notes: '',
  // A monthly income has one pay a month here (a second pay in the month is
  // added as its own income).
  monthlyPays: [
    {
      amount: '',
      dayDepositedForMonthly: '',
      notes: '',
    }
  ],
})

function getDayOfWeek(date) {
  const dateObject = date instanceof Date
    ? date
    : new Date(date + 'T00:00:00')

  return dateObject.toLocaleDateString('en-US', {
    weekday: 'long'
  })
}


// What still needs filling in before a new income can be added, or "".
const formError = ref('')

// A future change with its blank fields filled in from the details in effect
// on the takes-effect date. A new frequency needs its own pay date or day.
function futureChangeWithUnchangedFilledIn() {
  const f = JSON.parse(JSON.stringify(plannedIncomeForm.data()))
  const base = f.effectiveDate && detailInEffectOn(f.effectiveDate)
  if (!base) return f

  const sameFrequency = !f.frequency || f.frequency === base.frequency
  f.frequency = f.frequency || base.frequency
  if (f.amount === '') f.amount = base.amount

  if (sameFrequency) {
    f.depositDateForBiweeklyQuarterlyYearlyOnetime ||= base.deposit_date_for_biweekly_quarterly_yearly_onetime ?? ''
    f.dayOfWeekForWeeklyBiweekly ||= base.day_of_week_for_weekly ?? ''
  }

  if (f.frequency === 'monthly') {
    f.monthlyPays = f.monthlyPays.map(pay => ({
      ...pay,
      amount: pay.amount !== '' ? pay.amount : f.amount,
      dayDepositedForMonthly: pay.dayDepositedForMonthly || (sameFrequency ? base.day_deposited_for_monthly ?? '' : ''),
    }))
  }

  return f
}

function missingField(f = plannedIncomeForm) {
  if (props.type === 'addFutureChangeToCurrentIncome' && !f.effectiveDate) return 'Choose when it takes effect.'
  if (props.type === 'addNewIncome' && !f.description) return 'Enter a description.'
  if (!f.frequency) return 'Choose how often.'
  if (f.frequency === 'monthly') {
    if (f.monthlyPays.some(pay => pay.amount === '')) return 'Enter the amount.'
    if (f.monthlyPays.some(pay => !pay.dayDepositedForMonthly)) return 'Choose the day of month.'
    return ''
  }
  if (f.amount === '') return 'Enter the amount.'
  if (f.frequency === 'weekly' && !f.dayOfWeekForWeeklyBiweekly) return 'Choose the day deposited.'
  if (f.frequency !== 'weekly' && !f.depositDateForBiweeklyQuarterlyYearlyOnetime) return 'Choose a pay date.'
  return ''
}

function submitIncome() {
  plannedIncomeForm.monthlyPays.forEach(pay => { pay.amount = plannedIncomeForm.amount })
  const data = isFutureChange ? futureChangeWithUnchangedFilledIn() : plannedIncomeForm.data()
  formError.value = missingField(data)
  if (formError.value) return

  plannedIncomeForm.transform(() => data).post('/plannedincome', {
    onSuccess: () => {
      plannedIncomeForm.reset()
      descriptionFilled.value = false
      emit('added')
      focusDescription()
    },
    preserveScroll: true, preserveState: true,
  })
}
</script>

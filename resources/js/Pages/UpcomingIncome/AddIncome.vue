<template>

    <div class="upcomingIncomeRow" :class="labelled ? 'addIncomeCard' : 'incomeTableRow futureChangeForm'">

        <!-- Description -->
        <div class="upcomingIncomeDescriptionCol">
            <label v-if="labelled" class="addIncomeLabel">Source</label>
            <input
                v-if="type === 'addNewIncome'"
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

        <!-- Frequency -->
        <div class="upcomingIncomeFrequencyCol">
            <label v-if="labelled" class="addIncomeLabel">Frequency</label>
            <FrequencyDropdown
                v-model="plannedIncomeForm.frequency"
                :placeholder="isFutureChange ? '' : '--select--'"
            />

            <!-- In the labelled form the monthly options sit under the frequency. -->
            <div v-if="labelled && plannedIncomeForm.frequency === 'monthly'" class="addIncomeMonthlyOptions">
                <select v-model="plannedIncomeForm.numberPaysPerMonthForMonthly">
                    <option v-for="n in 6" :key="n" :value="n">{{ n }} pay{{ n > 1 ? 's' : '' }} per month</option>
                </select>
                <label v-if="Number(plannedIncomeForm.numberPaysPerMonthForMonthly) > 1" class="addIncomeCheckbox">
                    <input type="checkbox" v-model="sameEachPayForMonthly">
                    same amount each pay
                </label>
            </div>
        </div>

        <!-- Amount -->
        <div class="upcomingIncomeAmountCol">
            <label v-if="labelled" class="addIncomeLabel">Amount</label>

            <!-- Monthly -->
            <div v-if="plannedIncomeForm.frequency === 'monthly'">
                <div
                    v-for="(pay, index) in plannedIncomeForm.monthlyPays"
                    :key="index">
                    <input
                        type="text"
                        v-model="pay.amount"
                        @input="sameAmountForAllPays(pay.amount)"
                        :placeholder="isFutureChange ? '' : 'amount'">
                </div>
            </div>

            <!-- Everything but monthly -->
            <div v-else>
                <input
                    type="text"
                    v-model="plannedIncomeForm.amount"
                    :placeholder="isFutureChange ? '' : 'amount'">
            </div>

        </div>

        <!-- Deposited -->
        <div class="upcomingIncomeDepositedCol">
            <label v-if="labelled" :class="{ addIncomeLabelHidden: !plannedIncomeForm.frequency }" class="addIncomeLabel">{{ depositedLabel }}</label>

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
            <div v-if="plannedIncomeForm.frequency === 'quarterly'">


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


            <!-- Yearly -->
            <div v-if="plannedIncomeForm.frequency === 'yearly'">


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
                    @click="submitIncome">
              {{ labelled ? 'Add income' : 'Add' }}
            </button>
        </div>

    </div>


    <!-- Monthly options row -->
    <div v-if="!labelled" class="upcomingIncomeRow monthlyOptionsRow">

        <div class="upcomingIncomeDescriptionCol"></div>

        <div class="upcomingIncomeFrequencyCol">

            <div v-if="plannedIncomeForm.frequency === 'monthly'">

                <select
                    v-model="plannedIncomeForm.numberPaysPerMonthForMonthly"
                >
                    <option value="1">1 pay per month</option>
                    <option value="2">2 pays per month</option>
                    <option value="3">3 pays per month</option>
                    <option value="4">4 pays per month</option>
                    <option value="5">5 pays per month</option>
                    <option value="6">6 pays per month</option>
                </select>

                <br>

                <span
                    v-if="
                        Number(plannedIncomeForm.numberPaysPerMonthForMonthly) > 1
                    "
                >

                    <input
                        type="checkbox"
                        v-model="sameEachPayForMonthly"
                    >

                    same amount each pay

                </span>

            </div>

        </div>

        <div class="upcomingIncomeAmountCol"></div>
        <div class="upcomingIncomeDepositedCol"></div>
        <div class="upcomingIncomeEndDateCol"></div>
        <div class="upcomingIncomeTitheCol"></div>
        <div class="upcomingIncomeNotesCol"></div>


    </div><!--upcomingIncomeRow monthlyOptionsRow-->



</template>


<script setup>
import { computed, ref, watch } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import DayOfWeekDropdown from '../Components/DayOfWeekDropdown.vue'
import DayOfMonthDropdown from '../Components/DayOfMonthDropdown.vue'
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

const depositedLabel = computed(() => ({
  weekly: 'Day deposited',
  biweekly: 'A recent pay date',
  monthly: 'Day of the month',
  quarterly: 'A recent pay date',
  yearly: 'Pay date',
  onetime: 'Pay date',
}[plannedIncomeForm.frequency] ?? 'Deposited'))

const descriptionFilled = ref('')

function descriptionBlurred() {
  if (plannedIncomeForm.description) {
    descriptionFilled.value = true
  }
}

const sameEachPayForMonthly = ref(false)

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
  // effectiveDate: new Date().toISOString().split('T')[0],
  dayOfWeekForWeeklyBiweekly: '',
  numberPaysPerMonthForMonthly: 1,
  // A future change starts with the income's current tithe setting.
  // A new income follows the Tithe setting on the Settings tab.
  tithe: isFutureChange ? Boolean(detailInEffectOn(today)?.tithe) : Boolean(usePage().props.settings?.[0]?.tithe ?? true),
  notes: '',
  monthlyPays: [
    {
      amount: '',
      dayDepositedForMonthly: '',
      notes: '',
    }
  ],
})


// make extra lines show up for monthly if number of pays > 1
watch(
  () => plannedIncomeForm.numberPaysPerMonthForMonthly,
  (numberOfPays) => {

    const number = Number(numberOfPays)

    while (plannedIncomeForm.monthlyPays.length < number) {
      plannedIncomeForm.monthlyPays.push({
        amount: '',
        dayDepositedForMonthly: '',
        notes: '',
      })
    }

    while (plannedIncomeForm.monthlyPays.length > number) {
      plannedIncomeForm.monthlyPays.pop()
    }

    // If "same amount each pay" is checked,
    // give any new pays the same amount.
    if (sameEachPayForMonthly.value) {

      const amount = plannedIncomeForm.monthlyPays.find(
        pay => pay.amount !== ''
      )?.amount

      if (amount !== undefined) {
        plannedIncomeForm.monthlyPays.forEach(pay => {
          pay.amount = amount
        })
      }
    }
  }
)


// same amount for all pays
function sameAmountForAllPays(amount) {

  if (!sameEachPayForMonthly.value) {
    return
  }

  plannedIncomeForm.monthlyPays.forEach(pay => {
    pay.amount = amount
  })
}


// if box is checked after entering an amount
watch(
  sameEachPayForMonthly,
  (checked) => {

    if (!checked) {
      return
    }

    const amount = plannedIncomeForm.monthlyPays.find(
      pay => pay.amount !== ''
    )?.amount

    if (amount === undefined) {
      return
    }

    plannedIncomeForm.monthlyPays.forEach(pay => {
      pay.amount = amount
    })
  }
)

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
    if (f.monthlyPays.some(pay => !pay.dayDepositedForMonthly)) return 'Choose the day of the month.'
    return ''
  }
  if (f.amount === '') return 'Enter the amount.'
  if (f.frequency === 'weekly' && !f.dayOfWeekForWeeklyBiweekly) return 'Choose the day deposited.'
  if (f.frequency !== 'weekly' && !f.depositDateForBiweeklyQuarterlyYearlyOnetime) return 'Choose a pay date.'
  return ''
}

function submitIncome() {
  const data = isFutureChange ? futureChangeWithUnchangedFilledIn() : plannedIncomeForm.data()
  formError.value = missingField(data)
  if (formError.value) return

  plannedIncomeForm.transform(() => data).post('/plannedincome', {
    onSuccess: () => {
      plannedIncomeForm.reset()
      sameEachPayForMonthly.value = false
      descriptionFilled.value = false
      emit('added')
    },
    preserveScroll: true,
  })
}
</script>

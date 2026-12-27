<template>
    <!-- One income: its current details, any future changes, and a way to add a change. -->
    <div class="incomeBlock" :class="{ pendingRow: isPending(plannedIncome) }">

        <div
            v-for="row in rows"
            :key="row.detail.id"
            class="upcomingIncomeRow incomeTableRow"
            :class="{ futureChangeRow: row.future, pendingRow: isPending(row.detail) }"
        >

            <!-- Description -->
            <div class="upcomingIncomeDescriptionCol">
                <input
                    v-if="!row.future"
                    v-model="plannedIncomeForm.description"
                    @change="updateIncome"
                />
                <!-- A future change shows its takes-effect date here, indented. -->
                <VueDatePicker
                    v-else
                    class="futureChangeDate"
                    auto-apply
                    v-model="row.detail.effective_date"
                    model-type="yyyy-MM-dd"
                    :time-config="{ enableTimePicker: false }"
                    :formats="{ input: 'MMMM d, yyyy' }"
                    :input-attrs="{ clearable: false }"
                    @update:model-value="updateDetail(row.detail)"
                />
                <span v-if="row.future && row.detail.one_time" class="oneTimeTag">one time</span>
            </div>

            <!-- Amount -->
            <div class="upcomingIncomeAmountCol" :class="{ sameAsPrevious: row.same.amount }">
                <input
                    v-model="row.detail.amount" v-money
                    @change="updateDetail(row.detail)"
                />
            </div>

            <!-- Frequency -->
            <div class="upcomingIncomeFrequencyCol" :class="{ sameAsPrevious: row.same.frequency }">
                <FrequencyDropdown
                    :model-value="row.detail.frequency"
                    @update:model-value="value => { row.detail.frequency = value; updateDetail(row.detail) }"
                />
            </div>

            <!-- Deposited -->
            <div class="upcomingIncomeDepositedCol" :class="{ sameAsPrevious: row.same.deposited }">

                <DayOfWeekDropdown
                    v-if="row.detail.frequency === 'weekly'"
                    :model-value="row.detail.day_of_week_for_weekly ?? ''"
                    @update:model-value="value => { row.detail.day_of_week_for_weekly = value; updateDetail(row.detail) }"
                />

                <DayOfMonthDropdown
                    v-if="row.detail.frequency === 'monthly'"
                    class="dayOfMonthSelect"
                    :model-value="row.detail.day_deposited_for_monthly ?? ''"
                    @update:model-value="value => { row.detail.day_deposited_for_monthly = value; updateDetail(row.detail) }"
                />

                <!-- Yearly: just a month and a day. -->
                <MonthDayDropdown
                    v-if="row.detail.frequency === 'yearly'"
                    :model-value="row.detail.deposit_date_for_biweekly_quarterly_yearly_onetime ?? ''"
                    @update:model-value="value => { row.detail.deposit_date_for_biweekly_quarterly_yearly_onetime = value; updateDetail(row.detail) }"
                />

                <!-- Quarterly: its four pay dates in the year; changing one moves all four. -->
                <QuarterlyDatesDropdown
                    v-else-if="row.detail.frequency === 'quarterly'"
                    :model-value="row.detail.deposit_date_for_biweekly_quarterly_yearly_onetime ?? ''"
                    @update:model-value="value => { row.detail.deposit_date_for_biweekly_quarterly_yearly_onetime = value; updateDetail(row.detail) }"
                />

                <template v-else-if="usesDepositDate(row.detail.frequency)">
                    <!-- e.g. "every other Wednesday", then the sample date in small print. -->
                    <div
                        v-if="row.detail.deposit_date_for_biweekly_quarterly_yearly_onetime && depositHint(row.detail)"
                        class="incomeSchedule"
                    >
                        {{ depositHint(row.detail) }}
                    </div>
                    <div class="incomeSampleDate">
                        <span
                            v-if="row.detail.frequency === 'biweekly'"
                            class="incomeSampleLabel"
                        >sample deposit date</span>
                        <VueDatePicker
                            auto-apply
                            v-model="row.detail.deposit_date_for_biweekly_quarterly_yearly_onetime"
                            placeholder="choose a date"
                            :input-attrs="{ clearable: false, hideInputIcon: true }"
                            model-type="yyyy-MM-dd"
                            :time-config="{ enableTimePicker: false }"
                            :formats="{ input: 'MMM d, yyyy' }"
                            @update:model-value="updateDetail(row.detail)"
                        />
                    </div>
                </template>
            </div>

            <!-- Deposited To (the income's, not a future change's). -->
            <div class="upcomingIncomeDepositAccountCol">
                <DepositAccountDropdown
                    v-if="!row.future"
                    v-model="plannedIncomeForm.depositAccountId"
                    @update:model-value="updateIncome"
                />
            </div>

            <!-- End date -->
            <div class="upcomingIncomeEndDateCol">
                <VueDatePicker
                    v-if="!row.future"
                    auto-apply
                    v-model="plannedIncomeForm.endDate"
                    model-type="yyyy-MM-dd"
                    :time-config="{ enableTimePicker: false }"
                    :formats="{ input: 'MMMM d, yyyy' }"
                    @update:model-value="updateIncome"
                />
            </div>

            <!-- Tithe -->
            <div class="upcomingIncomeTitheCol">
                <input
                    v-model="row.detail.tithe"
                    type="checkbox"
                    @change="updateDetail(row.detail)"
                />
            </div>

            <!-- Notes -->
            <div class="upcomingIncomeNotesCol">
                <input
                    v-if="!row.future"
                    v-model="plannedIncomeForm.notes"
                    class="notesBox" :class="{ notesEmpty: !plannedIncomeForm.notes }"
                    @change="updateIncome"
                />
            </div>

            <!-- At the end of the first line: delete the whole income, and add a
                 future change (it opens under the lines). -->
            <div class="upcomingIncomeAddCol rowEndActions">
                <button
                    v-if="!row.future"
                    type="button"
                    class="futureChangeToggle"
                    @click="addingChange = !addingChange"
                >{{ addingChange ? 'Cancel' : '+ Add a future change' }}</button>
                <button
                    v-if="!row.future"
                    type="button"
                    class="deleteIncomeButton"
                    title="Delete this income"
                    @click="deleteIncome"
                >Delete</button>
            </div>
        </div>

        <!-- Add a future change (e.g. a raise starting on a later date). -->
        <AddIncome
            v-if="addingChange"
            type="addFutureChangeToCurrentIncome"
            :planned-income="plannedIncome"
            :details="details"
            @added="addingChange = false"
        />
    </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { isPending, showNow } from '../../showNow.js'

// Asks first, then deletes the income (see PlannedIncomeController::destroy).
// The plan is worked out again without it.
function deleteIncome() {
  const name = props.plannedIncome.description || 'this income'
  if (!confirm(`Delete ${name}? Its pays from this month on that haven't been received are taken out of the plan. Received pays are kept.`)) return
  // Gone from the table straight away (back again if it isn't deleted).
  router.delete(`/plannedincome/${props.plannedIncome.id}`, showNow(['plannedIncomes'], pageProps => {
    pageProps.plannedIncomes = pageProps.plannedIncomes.filter(item => item.id !== props.plannedIncome.id)
  }, { preserveScroll: true, preserveState: true }))
}
import AddIncome from './AddIncome.vue'
import FrequencyDropdown from '../Components/FrequencyDropdown.vue'
import DepositAccountDropdown from '../Components/DepositAccountDropdown.vue'
import MonthDayDropdown from '../Components/MonthDayDropdown.vue'
import QuarterlyDatesDropdown from '../Components/QuarterlyDatesDropdown.vue'
import DayOfWeekDropdown from '../Components/DayOfWeekDropdown.vue'
import DayOfMonthDropdown from '../Components/DayOfMonthDropdown.vue'

const props = defineProps({
  plannedIncome: Object,
  details: Array
})

const addingChange = ref(false)

const today = () => new Date().toISOString().split('T')[0]

// The details in effect now (the most recent one that has started).
const currentDetails = computed(() => {
    const started = props.details.filter(detail => detail.effective_date <= today())

    if (!started.length) {
        return []
    }

    return [started.reduce((latest, detail) =>
        detail.effective_date > latest.effective_date ? detail : latest
    )]
})

// Changes that start later, soonest first. (The row that puts an income back
// after a one-time change isn't shown: it goes with the one-time change.)
const futureDetails = computed(() =>
    props.details
        .filter(detail => detail.effective_date > today() && !detail.revert_of_detail_id)
        .sort((a, b) => a.effective_date.localeCompare(b.effective_date))
)

// Each future change only shows what differs from the row above it
// (frequency, amount, when deposited). The tithe box always shows.
const rows = computed(() => {
    const list = [
        ...currentDetails.value.map(detail => ({ detail, future: false })),
        ...futureDetails.value.map(detail => ({ detail, future: true })),
    ]

    return list.map((row, index) => {
        const previous = index > 0 ? list[index - 1].detail : null
        const sameFrequency = !!previous && row.detail.frequency === previous.frequency

        return {
            ...row,
            same: {
                frequency: sameFrequency,
                amount: !!previous && Number(row.detail.amount) === Number(previous.amount),
                deposited: sameFrequency && sameDeposit(row.detail, previous),
            },
        }
    })
})

// Whether two details (with the same frequency) are deposited on the same schedule.
function sameDeposit(a, b) {
    switch (a.frequency) {
        case 'weekly':
            return a.day_of_week_for_weekly === b.day_of_week_for_weekly
        case 'monthly':
            return String(a.day_deposited_for_monthly) === String(b.day_deposited_for_monthly)
        case 'biweekly': {
            // Same two-week cycle, even if a different sample date was picked.
            const days = (new Date(a.deposit_date_for_biweekly_quarterly_yearly_onetime) -
                new Date(b.deposit_date_for_biweekly_quarterly_yearly_onetime)) / 86400000
            return Number.isFinite(days) && Math.round(days) % 14 === 0
        }
        default:
            return a.deposit_date_for_biweekly_quarterly_yearly_onetime === b.deposit_date_for_biweekly_quarterly_yearly_onetime
    }
}

function usesDepositDate(frequency) {
    return ['biweekly', 'quarterly', 'yearly', 'onetime'].includes(frequency)
}

// e.g. "every other Friday" or "every 3 months: Feb, May, Aug, Nov".
function depositHint(detail) {
    const date = new Date(detail.deposit_date_for_biweekly_quarterly_yearly_onetime + 'T00:00:00')

    if (detail.frequency === 'biweekly') {
        return 'every other ' + date.toLocaleDateString('en-US', { weekday: 'long' })
    }

    if (detail.frequency === 'quarterly') {
        const months = []
        for (let i = 0; i < 4; i++) {
            months.push(new Date(2026, date.getMonth() + i * 3, 1).toLocaleDateString('en-US', { month: 'short' }))
        }
        return 'every 3 months: ' + months.join(', ')
    }

    return ''
}

const plannedIncomeForm = useForm({
  description: props.plannedIncome.description,
  startDate: props.plannedIncome.start_date,
  endDate: props.plannedIncome.end_date,
  notes: props.plannedIncome.notes,
  depositAccountId: props.plannedIncome.debit_credit_account_id,
})

const updateIncome = () => {
  plannedIncomeForm.put(`/plannedincome/${props.plannedIncome.id}`, { preserveScroll: true, preserveState: true })
}

function updateDetail(detail) {
    router.put(`/plannedincomedetail/${detail.id}`, {
        amount: detail.amount,
        frequency: detail.frequency,
        day_of_week_for_weekly: detail.day_of_week_for_weekly,
        day_deposited_for_monthly: detail.day_deposited_for_monthly,
        tithe: detail.tithe,
        deposit_date_for_biweekly_quarterly_yearly_onetime: detail.deposit_date_for_biweekly_quarterly_yearly_onetime,
        effective_date: detail.effective_date,
    }, { preserveScroll: true, preserveState: true })
}
</script>

<template>
    <!-- One bill: its current details, any future changes, and a way to add a change. -->
    <div class="incomeBlock" :class="{ pendingRow: isPending(plannedFixedExpense) }">

        <div
            v-for="row in rows"
            :key="row.detail.id"
            class="upcomingFixedExpenseRow incomeTableRow"
            :class="{ futureChangeRow: row.future, pendingRow: isPending(row.detail) }"
        >

            <!-- Description -->
            <div class="upcomingFixedExpenseDescriptionCol">
                <input
                    v-if="!row.future"
                    v-model="billForm.description"
                    @change="updateBill"
                />
                <!-- A future change shows its takes-effect date here, indented. -->
                <VueDatePicker
                    v-else
                    class="futureChangeDate"
                    auto-apply
                    v-model="row.detail.effective_date"
                    model-type="yyyy-MM-dd"
                    :time-config="{ enableTimePicker: false }"
                    :formats="{ input: 'MMM d, yyyy' }"
                    :input-attrs="{ clearable: false }"
                    @update:model-value="updateDetail(row.detail)"
                />
                <span v-if="row.future && row.detail.one_time" class="oneTimeTag">one time</span>
            </div>

            <!-- Amount -->
            <div class="upcomingFixedExpenseAmountCol" :class="{ sameAsPrevious: row.same.amount }">
                <MoneyInput
                    v-model="row.detail.amount"
                    @change="updateDetail(row.detail)" />
            </div>

            <!-- Frequency -->
            <div class="upcomingFixedExpenseFrequencyCol" :class="{ sameAsPrevious: row.same.frequency }">
                <FrequencyDropdown
                    :model-value="row.detail.frequency"
                    @update:model-value="value => { row.detail.frequency = value; updateDetail(row.detail) }"
                />
            </div>

            <!-- Due -->
            <div class="upcomingFixedExpenseDueCol" :class="{ sameAsPrevious: row.same.due }">

                <DayOfWeekDropdown
                    v-if="row.detail.frequency === 'weekly'"
                    :model-value="row.detail.day_of_week_for_weekly_biweekly ?? ''"
                    @update:model-value="value => { row.detail.day_of_week_for_weekly_biweekly = value; updateDetail(row.detail) }"
                />

                <DayOfMonthDropdown
                    v-if="row.detail.frequency === 'monthly'"
                    class="dayOfMonthSelect"
                    :model-value="row.detail.day_due_for_monthly == null ? '' : String(row.detail.day_due_for_monthly)"
                    @update:model-value="value => { row.detail.day_due_for_monthly = value; updateDetail(row.detail) }"
                />

                <template v-if="usesDueDate(row.detail.frequency)">
                    <!-- e.g. "every other Wednesday", then the sample date in small print. -->
                    <div
                        v-if="row.detail.due_date_for_biweekly_quarterly_yearly_onetime && dueHint(row.detail)"
                        class="incomeSchedule"
                    >
                        {{ dueHint(row.detail) }}
                    </div>
                    <div class="incomeSampleDate">
                        <span
                            v-if="row.detail.frequency === 'biweekly' || row.detail.frequency === 'quarterly'"
                            class="incomeSampleLabel"
                        >sample due date</span>
                        <VueDatePicker
                            auto-apply
                            v-model="row.detail.due_date_for_biweekly_quarterly_yearly_onetime"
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

            <!-- From account -->
            <div class="upcomingFixedExpenseFromAccountCol" :class="{ sameAsPrevious: row.same.account }">
                <FromAccountDropdown
                    :model-value="row.detail.account_taken_from ?? ''"
                    @update:model-value="value => { row.detail.account_taken_from = value; updateDetail(row.detail) }"
                />
            </div>

            <!-- Preauthorized (set on the bill, so only on its first row) -->
            <div class="upcomingFixedExpensePreauthorizedCol">
                <input
                    v-if="!row.future"
                    v-model="billForm.preauthorized"
                    type="checkbox"
                    @change="updateBill"
                >
            </div>

            <!-- Tithe (set on the bill, so only on its first row) -->
            <div class="upcomingFixedExpenseTitheCol">
                <input
                    v-if="!row.future"
                    v-model="billForm.tithe"
                    type="checkbox"
                    @change="updateBill"
                />
            </div>

            <!-- Assigned to income -->
            <div class="upcomingFixedExpenseAssignedToIncomeCol" :class="{ sameAsPrevious: row.same.income }">
                <select
                    v-model="row.detail.planned_income_id"
                    @change="updateDetail(row.detail)"
                >
                    <option :value="null">Not assigned</option>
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
                <VueDatePicker
                    v-if="!row.future"
                    auto-apply
                    v-model="billForm.endDate"
                    model-type="yyyy-MM-dd"
                    :time-config="{ enableTimePicker: false }"
                    :formats="{ input: 'MMM d, yyyy' }"
                    @update:model-value="updateBill"
                />
            </div>

            <!-- Notes -->
            <div class="upcomingFixedExpenseNotesCol">
                <input
                    v-if="!row.future"
                    v-model="billForm.notes"
                    class="notesBox" :class="{ notesEmpty: !billForm.notes }"
                    @change="updateBill"
                />
            </div>

            <!-- At the end of each line: delete (the whole bill on the first line,
                 just that change on a future change's line). On the first line, also
                 add a future change (it opens under the lines). -->
            <div class="upcomingFixedExpenseAddCol rowEndActions">
                <button
                    v-if="!row.future"
                    type="button"
                    class="futureChangeToggle"
                    @click="addingChange = !addingChange"
                >{{ addingChange ? 'Cancel' : '+ Add a future change' }}</button>
                <button
                    type="button"
                    class="deleteIncomeButton"
                    :title="row.future ? 'Delete this change' : 'Delete this bill'"
                    @click="row.future ? deleteChange(row.detail) : deleteBill()"
                >Delete</button>
            </div>
        </div>

        <!-- Add a future change (e.g. a price change starting on a later date). -->
        <AddFixedExpense
            v-if="addingChange"
            type="addFutureChangeToCurrentFixedExpense"
            :planned-fixed-expense="plannedFixedExpense"
            :details="details"
            @added="addingChange = false"
        />
        <!-- Its changes, under it (its arrow; a mortgage's are under
             Mortgage in the Change Log). -->
        <LogArrow :section="plannedFixedExpense.is_mortgage ? 'Mortgage' : 'Bills'" :item="plannedFixedExpense.description" />
    </div>
</template>

<script setup>
import LogArrow from '../Components/LogArrow.vue'
import { computed, ref, watch } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import { isPending, showNow } from '../../showNow.js'
import AddFixedExpense from './AddFixedExpense.vue'
import FrequencyDropdown from '../Components/FrequencyDropdown.vue'
import FromAccountDropdown from '../Components/FromAccountDropdown.vue'
import DayOfWeekDropdown from '../Components/DayOfWeekDropdown.vue'
import DayOfMonthDropdown from '../Components/DayOfMonthDropdown.vue'

const props = defineProps({
  plannedFixedExpense: Object,
  details: Array
})

const plannedIncomes = computed(() => usePage().props.plannedIncomes ?? [])

const addingChange = ref(false)

const today = () => new Date().toISOString().split('T')[0]

// The details in effect now (the most recent one that has started).
const currentDetails = computed(() => {
    const started = (props.details ?? []).filter(detail => detail.effective_date <= today())

    if (!started.length) {
        return []
    }

    return [started.reduce((latest, detail) =>
        detail.effective_date > latest.effective_date ? detail : latest
    )]
})

// Changes that start later, soonest first. (The row that puts a bill back
// after a one-time change isn't shown: it goes with the one-time change.)
const futureDetails = computed(() =>
    (props.details ?? [])
        .filter(detail => detail.effective_date > today() && !detail.revert_of_detail_id)
        .sort((a, b) => a.effective_date.localeCompare(b.effective_date))
)

// Each future change only shows what differs from the row above it.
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
                due: sameFrequency && sameDue(row.detail, previous),
                account: !!previous && (row.detail.account_taken_from ?? '') === (previous.account_taken_from ?? ''),
                income: !!previous && (row.detail.planned_income_id ?? null) === (previous.planned_income_id ?? null),
            },
        }
    })
})

// Whether two details (with the same frequency) are due on the same schedule.
function sameDue(a, b) {
    switch (a.frequency) {
        case 'weekly':
            return a.day_of_week_for_weekly_biweekly === b.day_of_week_for_weekly_biweekly
        case 'monthly':
            return String(a.day_due_for_monthly) === String(b.day_due_for_monthly)
        case 'biweekly': {
            // Same two-week cycle, even if a different sample date was picked.
            const days = (new Date(a.due_date_for_biweekly_quarterly_yearly_onetime) -
                new Date(b.due_date_for_biweekly_quarterly_yearly_onetime)) / 86400000
            return Number.isFinite(days) && Math.round(days) % 14 === 0
        }
        default:
            return a.due_date_for_biweekly_quarterly_yearly_onetime === b.due_date_for_biweekly_quarterly_yearly_onetime
    }
}

function usesDueDate(frequency) {
    return ['biweekly', 'quarterly', 'yearly', 'onetime'].includes(frequency)
}

// e.g. "every other Friday" or "every 3 months: Feb, May, Aug, Nov".
function dueHint(detail) {
    const date = new Date(detail.due_date_for_biweekly_quarterly_yearly_onetime + 'T00:00:00')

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

const billForm = useForm({
  description: props.plannedFixedExpense.description,
  startDate: props.plannedFixedExpense.start_date,
  endDate: props.plannedFixedExpense.end_date,
  tithe: Boolean(props.plannedFixedExpense.tithe),
  preauthorized: props.plannedFixedExpense.preauthorized ?? true,
  isMortgage: Boolean(props.plannedFixedExpense.is_mortgage),
  notes: props.plannedFixedExpense.notes,
})

// Marking another bill as the mortgage unmarks this one on the server, so
// follow what it sends back.
watch(() => props.plannedFixedExpense.is_mortgage, value => {
  billForm.isMortgage = Boolean(value)
})

const updateBill = () => {
  billForm.put(`/plannedfixedexpense/${props.plannedFixedExpense.id}`, { preserveScroll: true, preserveState: true })
}

// Asks first, then deletes the bill (see PlannedFixedExpenseController::destroy).
function deleteBill() {
  const name = props.plannedFixedExpense.description || 'this bill'
  if (!confirm(`Delete ${name}? Its bills from this month on that haven't been paid are taken out of the plan. Paid bills are kept.`)) return
  // Gone from the table straight away (back again if it isn't deleted).
  router.delete(`/plannedfixedexpense/${props.plannedFixedExpense.id}`, showNow(['plannedFixedExpenses'], pageProps => {
    pageProps.plannedFixedExpenses = pageProps.plannedFixedExpenses.filter(item => item.id !== props.plannedFixedExpense.id)
  }, { preserveScroll: true, preserveState: true }))
}

// Asks first, then deletes one future change.
function deleteChange(detail) {
  if (!confirm('Delete this change?')) return
  router.delete(`/plannedfixedexpensedetail/${detail.id}`, showNow(['plannedFixedExpenses'], pageProps => {
    const bill = pageProps.plannedFixedExpenses.find(item => item.id === props.plannedFixedExpense.id)
    // The change, and the line that puts a one-time change back.
    if (bill) bill.planned_expense_details = bill.planned_expense_details.filter(item => item.id !== detail.id && item.revert_of_detail_id !== detail.id)
  }, { preserveScroll: true, preserveState: true }))
}

function updateDetail(detail) {
    router.put(`/plannedfixedexpensedetail/${detail.id}`, {
        amount: detail.amount,
        frequency: detail.frequency,
        day_of_week_for_weekly_biweekly: detail.day_of_week_for_weekly_biweekly,
        day_due_for_monthly: detail.day_due_for_monthly,
        due_date_for_biweekly_quarterly_yearly_onetime: detail.due_date_for_biweekly_quarterly_yearly_onetime,
        account_taken_from: detail.account_taken_from,
        planned_income_id: detail.planned_income_id,
        effective_date: detail.effective_date,
    }, { preserveScroll: true, preserveState: true })
}
</script>

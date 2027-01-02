<template>
    <!-- One budget item: its current details, any future changes, and a way
         to add a change. -->
    <div class="incomeBlock" :class="{ pendingRow: isPending(plannedBudget) }">

        <div
            v-for="row in rows"
            :key="row.detail.id"
            class="upcomingBudgetRow incomeTableRow"
            :class="{ futureChangeRow: row.future, noDueColumn: frequency === 'weekly', pendingRow: isPending(row.detail) }"
        >

            <!-- Description -->
            <div>
                <input
                    v-if="!row.future"
                    v-model="budgetForm.description"
                    @change="updateBudget"
                />
                <!-- A future change shows its takes-effect date here, indented. -->
                <VueDatePicker
                    v-else
                    class="futureChangeDate"
                    auto-apply
                    v-model="row.detail.first_date_of_change"
                    model-type="yyyy-MM-dd"
                    :time-config="{ enableTimePicker: false }"
                    :formats="{ input: 'MMM d, yyyy' }"
                    :input-attrs="{ clearable: false }"
                    @update:model-value="updateDetail(row.detail, row.future)"
                />
                <span v-if="row.future && row.detail.one_time" class="oneTimeTag">one time</span>
            </div>

            <!-- Amount -->
            <div :class="{ sameAsPrevious: row.same.amount }">
                <MoneyInput
                    v-model="row.detail.amount"
                    @change="updateDetail(row.detail, row.future)" />
            </div>

            <!-- Due (none for weekly items: they're on their weekly budget's day) -->
            <div v-if="frequency !== 'weekly'" :class="{ sameAsPrevious: row.same.due }">

                <DayOfMonthDropdown
                    v-if="row.detail.frequency === 'monthly'"
                    :model-value="row.detail.day_for_monthly == null ? '' : String(row.detail.day_for_monthly)"
                    @update:model-value="value => { row.detail.day_for_monthly = value; updateDetail(row.detail, row.future) }"
                />

                <template v-if="usesDate(row.detail.frequency)">
                    <!-- e.g. "every 3 months: Feb, May, Aug, Nov", then the date in small print. -->
                    <div
                        v-if="row.detail.date_for_biweekly_quarterly_yearly_onetime && dueHint(row.detail)"
                        class="incomeSchedule"
                    >
                        {{ dueHint(row.detail) }}
                    </div>
                    <div class="incomeSampleDate">
                        <span
                            v-if="row.detail.frequency === 'quarterly'"
                            class="incomeSampleLabel"
                        >sample due date</span>
                        <VueDatePicker
                            auto-apply
                            v-model="row.detail.date_for_biweekly_quarterly_yearly_onetime"
                            placeholder="choose a date"
                            :input-attrs="{ clearable: false, hideInputIcon: true }"
                            model-type="yyyy-MM-dd"
                            :time-config="{ enableTimePicker: false }"
                            :formats="{ input: 'MMM d, yyyy' }"
                            @update:model-value="updateDetail(row.detail, row.future)"
                        />
                    </div>
                </template>
            </div>

            <!-- From account (none for weekly items: it's on their weekly budget) -->
            <div v-if="frequency !== 'weekly'" :class="{ sameAsPrevious: row.same.account }">
                <FromAccountDropdown
                    :model-value="row.detail.account_taken_from ?? ''"
                    @update:model-value="value => { row.detail.account_taken_from = value; updateDetail(row.detail, row.future) }"
                />
            </div>

            <!-- End date (set on the budget item, so only on its first row;
                 none for one-time items) -->
            <div>
                <VueDatePicker
                    v-if="!row.future && frequency !== 'onetime'"
                    auto-apply
                    v-model="budgetForm.endDate"
                    model-type="yyyy-MM-dd"
                    :time-config="{ enableTimePicker: false }"
                    :formats="{ input: 'MMM d, yyyy' }"
                    @update:model-value="updateBudget"
                />
            </div>

            <!-- Tithe -->
            <div>
                <input
                    v-if="!row.future"
                    v-model="budgetForm.tithe"
                    type="checkbox"
                    @change="updateBudget"
                />
            </div>

            <!-- Notes -->
            <div>
                <input
                    v-if="!row.future"
                    v-model="budgetForm.notes"
                    class="notesBox" :class="{ notesEmpty: !budgetForm.notes }"
                    @change="updateBudget"
                />
            </div>

            <!-- At the end of each line: on the first line, add a future change
                 (it opens under the lines); then delete (the whole item on the
                 first line, just that change on a future change's line). -->
            <div class="rowEndActions">
                <button
                    v-if="!row.future"
                    type="button"
                    class="futureChangeToggle"
                    @click="addingChange = !addingChange"
                    title="Add a future change"
                >{{ addingChange ? 'Cancel' : '+ Future change' }}</button>
                <button
                    type="button"
                    class="deleteIncomeButton"
                    :title="row.future ? 'Delete this change' : 'Delete this budget item'"
                    @click="row.future ? deleteChange(row.detail) : deleteBudget()"
                >Delete</button>
            </div>
        </div>

        <!-- Add a future change (e.g. a new amount starting on a later date). -->
        <AddBudget
            v-if="addingChange"
            type="addFutureChangeToCurrentBudget"
            :planned-budget="plannedBudget"
            :details="details"
            :frequency="frequency"
            @added="addingChange = false"
        />
        <!-- Its changes, under it (its arrow). -->
        <LogArrow section="Budget" :item="plannedBudget.description" />
    </div>
</template>

<script setup>
import LogArrow from '../Components/LogArrow.vue'
import { computed, ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { isPending, showNow } from '../../showNow.js'
import AddBudget from './AddBudget.vue'
import FromAccountDropdown from '../Components/FromAccountDropdown.vue'
import DayOfMonthDropdown from '../Components/DayOfMonthDropdown.vue'


const props = defineProps({
  plannedBudget: Object,
  details: Array,
  // The section it's shown in (its frequency now).
  frequency: String,
})

const addingChange = ref(false)

const today = () => new Date().toISOString().split('T')[0]

// When a detail starts. (One with no date has always been in effect.)
const startOf = detail => detail.first_date_of_change ?? ''

// The details in effect now (the most recent one that has started).
const currentDetails = computed(() => {
    const started = (props.details ?? []).filter(detail => startOf(detail) <= today())

    if (!started.length) {
        return []
    }

    return [started.reduce((latest, detail) =>
        startOf(detail) > startOf(latest) ? detail : latest
    )]
})

// Changes that start later, soonest first. (The row that puts an item back
// after a one-time change isn't shown: it goes with the one-time change.)
const futureDetails = computed(() =>
    (props.details ?? [])
        .filter(detail => startOf(detail) > today() && !detail.revert_of_detail_id)
        .sort((a, b) => startOf(a).localeCompare(startOf(b)))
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
            },
        }
    })
})

// Whether two details (with the same frequency) are due on the same schedule.
function sameDue(a, b) {
    switch (a.frequency) {
        case 'weekly':
            return true
        case 'monthly':
            return String(a.day_for_monthly) === String(b.day_for_monthly)
        default:
            return a.date_for_biweekly_quarterly_yearly_onetime === b.date_for_biweekly_quarterly_yearly_onetime
    }
}

function usesDate(frequency) {
    return ['quarterly', 'yearly', 'onetime'].includes(frequency)
}

// e.g. "every 3 months: Feb, May, Aug, Nov".
function dueHint(detail) {
    if (detail.frequency !== 'quarterly') {
        return ''
    }

    const date = new Date(detail.date_for_biweekly_quarterly_yearly_onetime + 'T00:00:00')
    const months = []
    for (let i = 0; i < 4; i++) {
        months.push(new Date(2026, date.getMonth() + i * 3, 1).toLocaleDateString('en-US', { month: 'short' }))
    }
    return 'every 3 months: ' + months.join(', ')
}

const budgetForm = useForm({
  description: props.plannedBudget.description,
  endDate: props.plannedBudget.end_date,
  tithe: Boolean(props.plannedBudget.tithe),
  notes: props.plannedBudget.notes,
})

const updateBudget = () => {
  budgetForm.put(`/plannedbudget/${props.plannedBudget.id}`, { preserveScroll: true, preserveState: true })
}

// Asks first, then deletes the budget item (see PlannedBudgetController::destroy).
function deleteBudget() {
  const name = props.plannedBudget.description || 'this budget item'
  if (!confirm(`Delete ${name}? It's taken out of the plan from this month on, except what's already paid.`)) return
  // Gone from the table straight away (back again if it isn't deleted).
  router.delete(`/plannedbudget/${props.plannedBudget.id}`, showNow(['plannedBudgets'], pageProps => {
    pageProps.plannedBudgets = pageProps.plannedBudgets.filter(item => item.id !== props.plannedBudget.id)
  }, { preserveScroll: true, preserveState: true }))
}

// Asks first, then deletes one future change.
function deleteChange(detail) {
  if (!confirm('Delete this change?')) return
  router.delete(`/plannedbudgetdetail/${detail.id}`, showNow(['plannedBudgets'], pageProps => {
    const budget = pageProps.plannedBudgets.find(item => item.id === props.plannedBudget.id)
    // The change, and the line that puts a one-time change back.
    if (budget) budget.planned_budget_details = budget.planned_budget_details.filter(item => item.id !== detail.id && item.revert_of_detail_id !== detail.id)
  }, { preserveScroll: true, preserveState: true }))
}

function updateDetail(detail, future) {
    router.put(`/plannedbudgetdetail/${detail.id}`, {
        amount: detail.amount,
        frequency: detail.frequency,
        day_for_monthly: detail.day_for_monthly,
        date_for_biweekly_quarterly_yearly_onetime: detail.date_for_biweekly_quarterly_yearly_onetime,
        account_taken_from: detail.account_taken_from,
        // Only a future change's takes-effect date can be moved here.
        first_date_of_change: future ? detail.first_date_of_change : null,
    }, { preserveScroll: true, preserveState: true })
}
</script>

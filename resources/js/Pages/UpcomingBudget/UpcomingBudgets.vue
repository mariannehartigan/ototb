<template>
  <!-- Laid out like the Income and Bills pages: a table of budget items,
       then a box for adding one. -->
  <div class="incomePage">
    <h2 class="addIncomeTitle">Budget</h2>

    <!-- The weekly budget: on or off, and the day it's available (saved on
         the settings in effect today). -->
    <div v-if="budgetSetting" class="weeklyBudgetOption">
      <label class="addIncomeCheckboxLabel">
        <input v-model="weeklyForm.use_budget" type="checkbox" @change="saveWeekly">
        Use weekly budget
      </label>
      <label v-if="weeklyForm.use_budget" class="weeklyBudgetDay">
        Day budget available on
        <DayOfWeekDropdown plain v-model="weeklyForm.budget_day_of_week" @update:model-value="saveWeekly" />
      </label>
    </div>

    <!-- Table of budget items, once there is at least one. -->
    <template v-if="plannedBudgets.length">
      <div class="upcomingBudgetRow upcomingIncomeHeading">
        <div>Description</div>
        <div>Amount</div>
        <div>Frequency</div>
        <div>Due</div>
        <div>From Account</div>
        <div>End Date (if known)</div>
        <div>Is tithe?</div>
        <div>Notes</div>
        <div></div>
      </div>

      <UpcomingBudgetReadUpdate
        v-for="plannedBudget in plannedBudgets"
        :key="plannedBudget.id"
        :plannedBudget="plannedBudget"
        :details="plannedBudget.planned_budget_details"
      />
    </template>

    <!-- Form for adding a budget item, with a label over each field. -->
    <AddBudget type="addNewBudget" labelled />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import DayOfWeekDropdown from '../Components/DayOfWeekDropdown.vue'
import AddBudget from './AddBudget.vue'
import UpcomingBudgetReadUpdate from './UpcomingBudgetReadUpdate.vue'

const setting = computed(() => usePage().props.settings?.[0])

// The settings in effect today (the latest one that has started).
const budgetSetting = computed(() => {
  const changes = [...(setting.value?.setting_changes ?? [])].sort((a, b) => a.id - b.id)
  const started = changes.filter(change => !change.first_date_of_change || change.first_date_of_change <= new Date().toISOString().split('T')[0])
  return started.at(-1) ?? changes.at(-1) ?? null
})

const weeklyForm = useForm({
  use_budget: budgetSetting.value ? Boolean(budgetSetting.value.use_budget) : true,
  budget_day_of_week: budgetSetting.value?.budget_day_of_week ?? '',
})

function saveWeekly() {
  // Turned on with no day yet: wait for the day to be picked.
  if (weeklyForm.use_budget && !weeklyForm.budget_day_of_week) return
  weeklyForm.put(`/setting/${setting.value.id}/budget`, { preserveScroll: true, preserveState: true })
}

// Weekly first, then monthly, quarterly, yearly and one-time (by what's in
// effect today); in the order they were added within each.
const order = ['weekly', 'monthly', 'quarterly', 'yearly', 'onetime']
const today = () => new Date().toISOString().split('T')[0]

function frequencyNow(budget) {
  const details = [...(budget.planned_budget_details ?? [])]
    .sort((a, b) => (a.first_date_of_change ?? '').localeCompare(b.first_date_of_change ?? ''))
  const started = details.filter(detail => !detail.first_date_of_change || detail.first_date_of_change <= today())
  return (started.at(-1) ?? details[0])?.frequency
}

const plannedBudgets = computed(() =>
  [...(usePage().props.plannedBudgets ?? [])]
    .map((budget, index) => ({ budget, index, rank: order.indexOf(frequencyNow(budget)) }))
    .sort((a, b) => (a.rank === -1 ? 99 : a.rank) - (b.rank === -1 ? 99 : b.rank) || a.index - b.index)
    .map(item => item.budget)
)
</script>

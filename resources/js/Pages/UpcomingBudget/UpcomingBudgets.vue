<template>
  <!-- One section per frequency (Weekly, Monthly, Quarterly, Yearly,
       One-time): its budget items, then a line for adding another. -->
  <div class="incomePage">
    <h2 class="addIncomeTitle">Budget</h2>

    <section v-for="section in sections" :key="section.frequency" class="budgetSection">
      <h3 class="budgetSectionTitle">{{ section.title }}</h3>

      <!-- Weekly: each weekly budget (the first one, then any extra ones)
           with its items, then a way to add another weekly budget. -->
      <template v-if="section.frequency === 'weekly'">
        <WeeklyBudgetGroup :items="weeklyItems(null)" />
        <WeeklyBudgetGroup
          v-for="weeklyBudget in weeklyBudgets"
          :key="weeklyBudget.id"
          :weekly-budget="weeklyBudget"
          :items="weeklyItems(weeklyBudget.id)"
        />
        <AddWeeklyBudget />
      </template>

      <template v-else>
        <div class="upcomingBudgetRow upcomingIncomeHeading">
          <div>Description</div>
          <div>Amount</div>
          <div>{{ section.dueLabel }}</div>
          <div>From Account</div>
          <div>{{ section.frequency === 'onetime' ? '' : 'End Date (if known)' }}</div>
          <div>Is tithe?</div>
          <div>Notes</div>
          <div></div>
        </div>

        <UpcomingBudgetReadUpdate
          v-for="plannedBudget in budgetsBySection[section.frequency]"
          :key="plannedBudget.id"
          :plannedBudget="plannedBudget"
          :details="plannedBudget.planned_budget_details"
          :frequency="section.frequency"
        />

        <!-- Line for adding a budget item to this section. -->
        <AddBudget type="addNewBudget" :frequency="section.frequency" />
      </template>
    </section>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import AddBudget from './AddBudget.vue'
import AddWeeklyBudget from './AddWeeklyBudget.vue'
import UpcomingBudgetReadUpdate from './UpcomingBudgetReadUpdate.vue'
import WeeklyBudgetGroup from './WeeklyBudgetGroup.vue'

// The sections, in order, with the heading over each one's due column.
const sections = [
  { frequency: 'weekly', title: 'Weekly', dueLabel: 'Day' },
  { frequency: 'monthly', title: 'Monthly', dueLabel: 'Day of month' },
  { frequency: 'quarterly', title: 'Quarterly', dueLabel: 'A recent due date' },
  { frequency: 'yearly', title: 'Yearly', dueLabel: 'Due date' },
  { frequency: 'onetime', title: 'One-time', dueLabel: 'Date' },
]

// The extra weekly budgets (the first one is on the settings).
const weeklyBudgets = computed(() => usePage().props.weeklyBudgets ?? [])

const today = () => new Date().toISOString().split('T')[0]

// An item's frequency now (from the details in effect today), which decides
// its section.
function frequencyNow(budget) {
  const details = [...(budget.planned_budget_details ?? [])]
    .sort((a, b) => (a.first_date_of_change ?? '').localeCompare(b.first_date_of_change ?? ''))
  const started = details.filter(detail => !detail.first_date_of_change || detail.first_date_of_change <= today())
  return (started.at(-1) ?? details[0])?.frequency
}

// Budget items by section, in the order they were added within each.
const budgetsBySection = computed(() => {
  const groups = Object.fromEntries(sections.map(section => [section.frequency, []]))
  for (const budget of usePage().props.plannedBudgets ?? []) {
    groups[frequencyNow(budget)]?.push(budget)
  }
  return groups
})

// One weekly budget's items (null: the first weekly budget's).
function weeklyItems(weeklyBudgetId) {
  return budgetsBySection.value.weekly.filter(budget => (budget.weekly_budget_id ?? null) === weeklyBudgetId)
}
</script>

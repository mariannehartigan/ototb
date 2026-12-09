<template>
  <!-- Laid out like the Income and Bills pages: a table of budget items,
       then a box for adding one. -->
  <div class="incomePage">
    <h2 class="addIncomeTitle">Budget</h2>

    <!-- Table of budget items, once there is at least one. -->
    <template v-if="plannedBudgets.length">
      <div class="upcomingBudgetRow upcomingIncomeHeading">
        <div>Description</div>
        <div>Frequency</div>
        <div>Amount</div>
        <div>Due</div>
        <div>From Account</div>
        <div>End Date (if known)</div>
        <div>Tithe</div>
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
import { usePage } from '@inertiajs/vue3'
import AddBudget from './AddBudget.vue'
import UpcomingBudgetReadUpdate from './UpcomingBudgetReadUpdate.vue'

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

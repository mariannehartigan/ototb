<template>
  <!-- Laid out like the Income page: a table of bills, then a box for adding one. -->
  <!-- No bill assigned to an income: the table has no Assigned to Income column. -->
  <div class="incomePage" :class="{ billsWithoutIncome: !anyAssigned }">
    <h2 class="addIncomeTitle">Bills</h2>

    <!-- Table of bills, once there is at least one. -->
    <template v-if="plannedFixedExpenses.length">
      <div class="upcomingFixedExpenseRow upcomingIncomeHeading">
        <div class="upcomingFixedExpenseDescriptionCol">Description</div>
        <div class="upcomingFixedExpenseAmountCol">Amount</div>
        <div class="upcomingFixedExpenseFrequencyCol">Frequency</div>
        <div class="upcomingFixedExpenseDueCol">Due</div>
        <div class="upcomingFixedExpenseFromAccountCol">From Account</div>
        <div class="upcomingFixedExpensePreauthorizedCol">Pre&shy;authorized?</div>
        <div class="upcomingFixedExpenseAssignedToIncomeCol">Assigned to Income</div>
        <div class="upcomingFixedExpenseEndDateCol">End Date (if known)</div>
        <div class="upcomingFixedExpenseTitheCol">Is tithe?</div>
        <div class="upcomingFixedExpenseNotesCol">Notes</div>
        <div class="upcomingFixedExpenseAddCol"></div>
      </div>

      <UpcomingFixedExpenseReadUpdate
        v-for="plannedFixedExpense in plannedFixedExpenses"
        :key="plannedFixedExpense.id"
        :plannedFixedExpense="plannedFixedExpense"
        :details="plannedFixedExpense.planned_expense_details"
      />
    </template>

    <!-- Form for adding a bill, with a label over each field. -->
    <AddFixedExpense type="addNewFixedExpense" labelled />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import AddFixedExpense from './AddFixedExpense.vue'
import UpcomingFixedExpenseReadUpdate from './UpcomingFixedExpenseReadUpdate.vue'

const plannedFixedExpenses = computed(() => usePage().props.plannedFixedExpenses ?? [])
const anyAssigned = computed(() => plannedFixedExpenses.value.some(bill =>
  (bill.planned_expense_details ?? []).some(detail => detail.planned_income_id)
))
</script>

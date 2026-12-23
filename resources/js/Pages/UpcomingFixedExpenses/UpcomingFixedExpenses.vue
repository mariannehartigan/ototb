<template>
  <!-- Laid out like the Income page: a table of bills, then a box for adding one. -->
  <div class="incomePage">
    <h2 class="addIncomeTitle">Bills</h2>

    <!-- Table of bills, once there is at least one. -->
    <template v-if="plannedFixedExpenses.length">
      <div class="upcomingFixedExpenseRow upcomingIncomeHeading">
        <div class="upcomingFixedExpenseDescriptionCol">Description</div>
        <div class="upcomingFixedExpenseAmountCol">Amount</div>
        <div class="upcomingFixedExpenseFrequencyCol">Frequency</div>
        <div class="upcomingFixedExpenseDueCol">Due</div>
        <div class="upcomingFixedExpenseFromAccountCol">From Account</div>
        <div class="upcomingFixedExpenseAssignedToIncomeCol">Assigned to Income</div>
        <div class="upcomingFixedExpenseEndDateCol">End Date (if known)</div>
        <div class="upcomingFixedExpenseTitheCol">Tithe</div>
        <div class="upcomingFixedExpenseMortgageCol">Mortgage</div>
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

    <!-- Then what's owed: credit accounts and mortgages. -->
    <Debts class="billsDebts" />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import AddFixedExpense from './AddFixedExpense.vue'
import UpcomingFixedExpenseReadUpdate from './UpcomingFixedExpenseReadUpdate.vue'
import Debts from '../Debts/Debts.vue'

const plannedFixedExpenses = computed(() => usePage().props.plannedFixedExpenses ?? [])
</script>

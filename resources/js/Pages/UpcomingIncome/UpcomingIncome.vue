<template>
  <!-- With "Tithe from all incomes" in Settings, there's no Tithe column. -->
  <div class="incomePage" :class="{ incomeWithoutTithe: titheFromAll }">
    <h2 class="addIncomeTitle">Income</h2>

    <!-- Table of incomes, once there is at least one. -->
    <template v-if="plannedIncomes.length">
      <div class="upcomingIncomeRow upcomingIncomeHeading">
        <div class="upcomingIncomeDescriptionCol">Source</div>
        <div class="upcomingIncomeAmountCol">Amount</div>
        <div class="upcomingIncomeFrequencyCol">Frequency</div>
        <div class="upcomingIncomeDepositedCol">Deposited</div>
        <div class="upcomingIncomeEndDateCol">End Date (if known)</div>
        <div class="upcomingIncomeTitheCol">Tithe from this Income</div>
        <div class="upcomingIncomeNotesCol">Notes</div>
        <div class="upcomingIncomeAddCol"></div>
      </div>

      <UpcomingIncomeReadUpdate
        v-for="plannedIncome in plannedIncomes"
        :key="plannedIncome.id"
        :plannedIncome="plannedIncome"
        :details="plannedIncome.planned_income_details"
      />
    </template>

    <!-- Form for adding an income, with a label over each field. -->
    <AddIncome type="addNewIncome" labelled />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import AddIncome from './AddIncome.vue'
import UpcomingIncomeReadUpdate from './UpcomingIncomeReadUpdate.vue'

const plannedIncomes = computed(() => usePage().props.plannedIncomes ?? [])
const titheFromAll = computed(() => {
  const setting = usePage().props.settings?.[0]
  return !!setting?.tithe && !!setting?.tithe_all_incomes
})
</script>

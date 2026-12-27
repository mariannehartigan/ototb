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
        <div class="upcomingIncomeDepositAccountCol">Deposited To</div>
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

// Monthly incomes are listed in order of the day of the month they come in
// (from the details in effect today; 100 means the last day). Other incomes
// keep their places.
const today = new Date().toISOString().split('T')[0]

function currentDetail(income) {
  const sorted = [...(income.planned_income_details ?? [])].sort((a, b) => a.effective_date.localeCompare(b.effective_date))
  return sorted.filter(detail => detail.effective_date <= today).at(-1) ?? sorted[0] ?? null
}

const plannedIncomes = computed(() => {
  const incomes = [...(usePage().props.plannedIncomes ?? [])]
  const isMonthly = income => currentDetail(income)?.frequency === 'monthly'
  const monthly = incomes.filter(isMonthly)
    .sort((a, b) => Number(currentDetail(a).day_deposited_for_monthly ?? 0) - Number(currentDetail(b).day_deposited_for_monthly ?? 0))
  return incomes.map(income => isMonthly(income) ? monthly.shift() : income)
})
const titheFromAll = computed(() => {
  const setting = usePage().props.settings?.[0]
  return !!setting?.tithe && !!setting?.tithe_all_incomes
})
</script>

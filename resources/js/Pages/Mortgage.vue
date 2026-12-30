<template>
  <div class="incomePage">
    <h2 class="addIncomeTitle">Mortgage</h2>

    <!-- One line for each bill marked as a mortgage, then a line for adding one. -->
    <div class="mortgageRow upcomingIncomeHeading">
      <div>Description</div>
      <div>Frequency</div>
      <div>Amount</div>
      <div>Due</div>
      <div>Notes</div>
      <div>Current amount owing</div>
      <div>Interest rate (%)</div>
      <div>Amortization period (years)</div>
      <div></div>
      <div>Amortization date</div>
      <div>Value of home</div>
      <div></div>
    </div>

    <!-- Each with its arrow: its changes, under it. -->
    <div v-for="mortgage in mortgages" :key="mortgage.id">
      <MortgageRow :mortgage="mortgage" />
      <LogArrow section="Mortgage" :item="mortgage.description" />
    </div>

    <MortgageRow />
  </div>
</template>

<script setup>
import LogArrow from './Components/LogArrow.vue'
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import MortgageRow from './MortgageRow.vue'

const page = usePage()

const mortgages = computed(() => (page.props.plannedFixedExpenses ?? []).filter(bill => bill.is_mortgage))
</script>

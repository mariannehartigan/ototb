<template>
  <div class="incomePage">
    <h2 class="addIncomeTitle">Mortgage</h2>

    <!-- One line for each bill marked as a mortgage, then a line for adding one. -->
    <div v-if="mortgages.length || adding" class="mortgageRow upcomingIncomeHeading">
      <div>Description</div>
      <div>Frequency</div>
      <div>Amount</div>
      <div>Due</div>
      <div>Current amount owing</div>
      <div>Interest rate (%)</div>
      <div>Amortization period</div>
      <div></div>
      <div>Amortization date</div>
      <div>Net sale price</div>
      <div>Equity</div>
      <div>Notes</div>
      <div></div>
    </div>

    <!-- Each with its arrow: its changes, under it. -->
    <div v-for="mortgage in mortgages" :key="mortgage.id">
      <MortgageRow :mortgage="mortgage" />
      <LogArrow section="Mortgage" :item="mortgage.description" />
    </div>

    <!-- Adding one: its boxes only once "+ Add a mortgage" is clicked
         (hidden again once it's added, or with Cancel). -->
    <MortgageRow v-if="adding" @added="adding = false" />
    <button type="button" class="mortgageAddToggle" :class="{ cancel: adding }" @click="adding = !adding">
      {{ adding ? 'Cancel' : '+ Add a mortgage' }}
    </button>

    <!-- Each one's payments until it's paid off: how much of each is
         interest and how much principal (only with the box opened up). -->
    <template v-if="expanded">
      <MortgageSplitChart v-for="mortgage in mortgages" :key="'split' + mortgage.id" :mortgage="mortgage" />
    </template>
  </div>
</template>

<script setup>
import LogArrow from './Components/LogArrow.vue'
import { computed, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import MortgageRow from './MortgageRow.vue'
import MortgageSplitChart from './Components/MortgageSplitChart.vue'

const page = usePage()

// (The Data tab's Mortgage box opened up to the whole page.)
defineProps({ expanded: { type: Boolean, default: false } })

const adding = ref(false)

const mortgages = computed(() => (page.props.plannedFixedExpenses ?? []).filter(bill => bill.is_mortgage))
</script>

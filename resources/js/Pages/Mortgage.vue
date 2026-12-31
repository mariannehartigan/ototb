<template>
  <div ref="root" class="incomePage">
    <h2 class="addIncomeTitle">Mortgage</h2>

    <!-- One line for each bill marked as a mortgage, then (its section's +
         pressed: adding) a line for adding one. -->
    <MortgageHeading v-if="mortgages.length || adding" />
    <p v-else class="accountsNone">None yet: add one with the + below.</p>

    <!-- Each with its arrow: its changes, under it. -->
    <div v-for="mortgage in mortgages" :key="mortgage.id">
      <MortgageRow :mortgage="mortgage" />
      <LogArrow section="Mortgage" :item="mortgage.description" />
    </div>

    <MortgageRow v-if="adding" @added="emit('added')" @close="emit('added')" />

    <!-- Each one's payments until it's paid off: how much of each is
         interest and how much principal (only with the box opened up). -->
    <template v-if="expanded">
      <MortgageSplitChart v-for="mortgage in mortgages" :key="'split' + mortgage.id" :mortgage="mortgage" />
    </template>
  </div>
</template>

<script setup>
import LogArrow from './Components/LogArrow.vue'
import { computed, nextTick, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import MortgageRow from './MortgageRow.vue'
import MortgageHeading from './MortgageHeading.vue'
import MortgageSplitChart from './Components/MortgageSplitChart.vue'

const page = usePage()

// (The Data tab's Mortgage box opened up to the whole page.)
// adding: its add line showing (the + by its heading, DataTab.vue).
const props = defineProps({ expanded: { type: Boolean, default: false }, adding: { type: Boolean, default: false } })
const emit = defineEmits(['added'])
// (Its add line ready to type in.)
const root = ref(null)
watch(() => props.adding, async on => { if (on) { await nextTick(); root.value?.querySelector('.mortgageAddRow input')?.focus() } }, { immediate: true })


const mortgages = computed(() => (page.props.plannedFixedExpenses ?? []).filter(bill => bill.is_mortgage))
</script>

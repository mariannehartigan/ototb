<template>
  <!-- A quarterly pay day: its four dates in the year (in calendar order),
       each a month and a day. Changing any one moves all four, as they're
       always 3 months apart. Before one is picked there's a single blank one. -->
  <div class="quarterlyDates">
    <MonthDayDropdown
      v-for="(date, index) in dates"
      :key="index"
      :model-value="date"
      @update:model-value="value => model = value"
    />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import MonthDayDropdown from './MonthDayDropdown.vue'

const model = defineModel({ default: '' })

const pad = n => String(n).padStart(2, '0')

// The four dates (yyyy-MM-dd, the year doesn't matter). A day past a month's
// end is that month's last day (February's 28th).
const dates = computed(() => {
  const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(model.value ?? '')
  if (!match) return ['']
  const [, year, month, day] = match
  return [0, 1, 2, 3]
    .map(i => (Number(month) - 1 + i * 3) % 12)
    .sort((a, b) => a - b)
    .map(m => {
      const lastDay = m === 1 ? 28 : new Date(2027, m + 1, 0).getDate()
      return `${year}-${pad(m + 1)}-${pad(Math.min(Number(day), lastDay))}`
    })
})
</script>

<style scoped>
.quarterlyDates {
  display: flex;
  flex-direction: column;
  gap: 0.4vh;
}
</style>

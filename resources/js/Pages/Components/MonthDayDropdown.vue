<template>
  <!-- A month and a day, for something that happens every year. The value is
       still a date (yyyy-MM-dd); the year doesn't matter, so this year's is
       used when there isn't one already. -->
  <span class="monthDayDropdown">
    <select :value="month" @change="pick(Number($event.target.value), day)">
      <option value="0">--month--</option>
      <option v-for="(name, index) in monthNames" :key="name" :value="index + 1">{{ name }}</option>
    </select>
    <select :value="day" @change="pick(month, Number($event.target.value))">
      <option value="0">--day--</option>
      <option v-for="n in daysIn(month)" :key="n" :value="n">{{ n }}</option>
    </select>
  </span>
</template>

<script setup>
import { computed, ref, watch } from 'vue'

const model = defineModel({ default: '' })

const monthNames = ['January', 'February', 'March', 'April', 'May', 'June', 'July',
  'August', 'September', 'October', 'November', 'December']

// (February has 28 here, so the date is real in any year.)
const daysIn = month => [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][month - 1] ?? 31

const parts = computed(() => {
  const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(model.value ?? '')
  return match ? { year: match[1], month: Number(match[2]), day: Number(match[3]) } : null
})

// What's picked so far (a month without a day isn't a date yet).
const month = ref(parts.value?.month ?? 0)
const day = ref(parts.value?.day ?? 0)
watch(parts, value => {
  if (value) { month.value = value.month; day.value = value.day }
})

function pick(newMonth, newDay) {
  month.value = newMonth
  day.value = newMonth && newDay > daysIn(newMonth) ? daysIn(newMonth) : newDay
  if (!month.value || !day.value) return
  const year = parts.value?.year ?? String(new Date().getFullYear())
  const pad = n => String(n).padStart(2, '0')
  model.value = `${year}-${pad(month.value)}-${pad(day.value)}`
}
</script>

<style scoped>
.monthDayDropdown {
  display: flex;
  gap: 0.3vw;
}

.monthDayDropdown select {
  min-width: 0;
}
</style>

<template>
  <select v-model="model">
    <option value="">--select day deposited--</option>
    <option v-for="day in 31" :key="day" :value="String(day)">{{ ordinal(day) }}</option>
    <option value="100">last day of month</option>
  </select>
</template>

<script setup>
const model = defineModel({
  default: ''
})

// 1 -> "1st", 2 -> "2nd", 11 -> "11th", 22 -> "22nd"...
function ordinal(day) {
  const lastTwo = day % 100
  if (lastTwo >= 11 && lastTwo <= 13) return day + 'th'
  return day + ({ 1: 'st', 2: 'nd', 3: 'rd' }[day % 10] ?? 'th')
}
</script>

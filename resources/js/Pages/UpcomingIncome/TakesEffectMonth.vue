<template>
  <!-- When a future change takes effect: a month and a year, no day (the day
       goes in Deposited). The year starts at this year; choosing a month
       that's already gone by this year (e.g. January in December) moves it
       to next year. The value is that month's 1st, "2027-01-01". -->
  <div class="takesEffect">
    <select
      class="takesEffectMonth"
      :value="month"
      @change="chooseMonth(Number($event.target.value))"
    >
      <option v-for="m in monthOrder" :key="m" :value="m">{{ monthNames[m - 1] }}</option>
    </select>
    <select
      class="takesEffectYear"
      :value="year"
      @change="chooseYear(Number($event.target.value))"
    >
      <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
    </select>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
  modelValue: { type: String, default: '' },
})
const emit = defineEmits(['update:modelValue'])

const monthNames = Array.from({ length: 12 }, (_, i) =>
  new Date(2000, i, 1).toLocaleString('en-CA', { month: 'long' }))

const now = new Date()
const thisYear = now.getFullYear()
const thisMonth = now.getMonth() + 1

// The months listed from this one on: in December, December, January, ...
const monthOrder = Array.from({ length: 12 }, (_, i) => (thisMonth - 1 + i) % 12 + 1)

// The month and year shown: the saved date's (a new change starts at this
// month and year).
const month = ref(thisMonth)
const year = ref(thisYear)
watch(() => props.modelValue, value => {
  if (!value) return
  year.value = Number(value.slice(0, 4))
  month.value = Number(value.slice(5, 7))
}, { immediate: true })

// This year and the next five, and a saved year outside them.
const years = computed(() => {
  const list = Array.from({ length: 6 }, (_, i) => thisYear + i)
  if (!list.includes(year.value)) list.push(year.value)
  return list.sort((a, b) => a - b)
})

const send = () => {
  if (!month.value) return
  emit('update:modelValue', `${year.value}-${String(month.value).padStart(2, '0')}-01`)
}

function chooseMonth(m) {
  month.value = m
  if (year.value === thisYear && m < thisMonth) year.value = thisYear + 1
  send()
}

function chooseYear(y) {
  year.value = y
  send()
}
</script>

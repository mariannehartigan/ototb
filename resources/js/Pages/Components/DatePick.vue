<template>
  <div ref="root" class="datePick">
    <!-- A date chosen from a little calendar: its arrows only flip months;
         clicking a day picks it (and closes the calendar). -->
    <button type="button" class="datePickButton" :aria-expanded="open" @click="toggle">
      {{ model ? shown(model) : placeholder }}
    </button>
    <div v-if="open" class="datePickCalendar" role="dialog" aria-label="Pick a date" @keydown.esc="open = false">
      <div class="datePickHeader">
        <button type="button" aria-label="Previous month" @click="flip(-1)">‹</button>
        <span>{{ monthTitle }}</span>
        <button type="button" aria-label="Next month" @click="flip(1)">›</button>
      </div>
      <div class="datePickGrid">
        <span v-for="name in weekDays" :key="name" class="datePickWeekDay">{{ name }}</span>
        <span v-for="n in leadingBlanks" :key="'blank' + n"></span>
        <button
          v-for="d in daysInMonth"
          :key="d"
          type="button"
          :class="{ today: iso(d) === todayIso, picked: iso(d) === model }"
          @click="pick(d)"
        >{{ d }}</button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'

// "2027-01-15", or '' until a day is clicked.
const model = defineModel({ default: '' })
defineProps({ placeholder: { type: String, default: '--pick a date--' } })
// A day was clicked.
const emit = defineEmits(['picked'])

const pad = n => String(n).padStart(2, '0')
const now = new Date()
const todayIso = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`

const open = ref(false)
// The month shown: its year and month (0 = January).
const year = ref(now.getFullYear())
const month = ref(now.getMonth())

const weekDays = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa']
const monthTitle = computed(() => new Date(year.value, month.value, 1)
  .toLocaleString('en-CA', { month: 'long', year: 'numeric' }))
const leadingBlanks = computed(() => new Date(year.value, month.value, 1).getDay())
const daysInMonth = computed(() => new Date(year.value, month.value + 1, 0).getDate())
const iso = d => `${year.value}-${pad(month.value + 1)}-${pad(d)}`

// e.g. "Fri, Jan 15, 2027"
const shown = value => new Date(`${value}T00:00:00`)
  .toLocaleString('en-CA', { weekday: 'short', month: 'short', day: 'numeric', year: 'numeric' })

// Opens on the month of the date picked (none: this month).
function toggle() {
  if (!open.value) {
    const start = model.value ? new Date(`${model.value}T00:00:00`) : now
    year.value = start.getFullYear()
    month.value = start.getMonth()
  }
  open.value = !open.value
}

function flip(step) {
  const next = new Date(year.value, month.value + step, 1)
  year.value = next.getFullYear()
  month.value = next.getMonth()
}

function pick(d) {
  model.value = iso(d)
  open.value = false
  emit('picked', model.value)
}

// A click anywhere else closes it.
const root = ref(null)
const closeIfOutside = event => { if (!root.value?.contains(event.target)) open.value = false }
watch(open, value => {
  if (value) document.addEventListener('pointerdown', closeIfOutside)
  else document.removeEventListener('pointerdown', closeIfOutside)
})
onBeforeUnmount(() => document.removeEventListener('pointerdown', closeIfOutside))

defineExpose({ focus: () => root.value?.querySelector('.datePickButton')?.focus() })
</script>

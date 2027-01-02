<template>
  <form ref="row" :data-income-id="income.id" :data-anchor="`i${income.id}`" @change="update">
      <div class="currentReceivedCol">
        <input v-model="form.received" type="checkbox" class="paidCheck" :title="form.received ? 'Received' : 'Mark as received'" :aria-label="form.received ? 'Received' : 'Mark as received'" />
      </div>
      <div class="currentDateCol">
        <input v-model="formattedDate" />
      </div>
      <div class="currentDescriptionCol">
        <input v-model="form.description" :title="form.description || null" />
      </div>
      <div class="currentAmountCol">
        <MoneyInput v-model="form.amount" />
      </div>
      <div v-if="showRemaining" class="remainingCol" :class="{ shortfall: Number(income.remaining) < 0 }">
        <DollarAmount :amount="income.remaining" />
      </div>
  </form>
</template>

<script setup>
import { useForm } from '@inertiajs/vue3'
import { computed, nextTick, ref } from 'vue'
import { expandForReceived } from './planView.js'

const { income } = defineProps({
  income: Object,
  // Its Remaining at the right (Expanded: at the bottom of its card
  // instead, under its bills).
  showRemaining: { type: Boolean, default: true },
})

const formattedDate = computed({
  get() {
    if (!form.date) return ''

    const date = new Date(form.date + 'T00:00:00')
    const currentYear = new Date().getFullYear()
    // (The month in full, e.g. "December 4"; its bills keep "Dec 4".)
    const month = date.toLocaleString('en-CA', { month: 'long' })
    const day = date.getDate()

    if (date.getFullYear() !== currentYear) {
      return `${month} ${day}, ${date.getFullYear()}`
    }
    return `${month} ${day}`
  },

  set(value) {
    const date = new Date(value)
    if (!isNaN(date.getTime())) {
      form.date = date.toISOString().split('T')[0]
    }
  }
})

const form = useForm({
  date: income.date.split('T')[0],
  description: income.description,
  amount: income.amount,
  received: income.received,
})

const row = ref(null)

// Puts this income's row back at the height it's at now (on the screen),
// after the Plan changes around it (found again by its id, as switching
// view makes a new row).
const keepInPlace = () => {
  const top = row.value.getBoundingClientRect().top
  const id = income.id
  return () => nextTick(() => {
    const now = document.querySelector(`.current-container [data-income-id="${id}"]`)
    if (now) now.closest('.current-container').scrollTop += now.getBoundingClientRect().top - top
  })
}

// Ticking it received switches Condensed to Expanded for now (planView.js);
// either way it stays at the same height.
const update = () => {
  if (form.received && !income.received) {
    const putBack = keepInPlace()
    expandForReceived()
    putBack()
    form.put(`/income/${income.id}`, { preserveScroll: true, onSuccess: putBack })
    return
  }
  form.put(`/income/${income.id}`)
}
</script>

<style scoped>
.remainingCol {
  font-weight: bold;
}
</style>
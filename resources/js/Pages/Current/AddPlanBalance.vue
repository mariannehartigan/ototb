<template>
  <!-- Adds a line to the Plan tab's Balances, like a spreadsheet row: a
       description and an amount, saved as soon as the cursor leaves the line
       (moving from one box to the other doesn't save yet; Enter leaves the
       box, see enterKey.js). Not on the Budget tab. -->
  <div ref="row" class="budgetBalanceRow addPlanBalance" @focusout="saveOnLeaving">
    <input
      ref="descriptionInput"
      v-model="form.description"
      type="text"
      title="Description"
    />
    <input
      v-model="form.amount"
      type="text"
      inputmode="decimal"
      title="Amount"
    />
    <div v-if="error" class="error">{{ error }}</div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'

const row = ref(null)
const descriptionInput = ref(null)
const error = ref('')

const form = useForm({
  description: '',
  amount: '',
})

// Left the line (not just gone to its other box): save it.
function saveOnLeaving(event) {
  if (row.value?.contains(event.relatedTarget)) return
  save()
}

function save() {
  if (form.processing) return
  const description = form.description.trim()
  if (!description) {
    error.value = form.amount === '' ? '' : 'Enter a description.'
    return
  }
  if (form.amount !== '' && isNaN(Number(form.amount))) {
    error.value = 'The amount must be a number.'
    return
  }
  error.value = ''

  form
    .transform(data => ({ description, amount: data.amount === '' ? null : data.amount }))
    .post('/budgetbalance', {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => form.reset(),
      onError: errors => { error.value = errors.description || errors.amount || 'Not saved.' },
    })
}
</script>

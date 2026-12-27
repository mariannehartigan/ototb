<template>
  <form
    ref="row"
    class="budgetBalanceRow"
    :class="{ noting: editing }"
    @focusout="saveOnLeaving"
    @submit.prevent="update"
  >
    <!-- A credit account's balance. Clicking into the amount shows a box
         beside it for an explanation of the change (not needed); it saves
         when the cursor leaves the line (or on Enter), and the box goes away.
         The arrow at the left opens every change of it. -->
    <div>{{ account.description }}</div>
    <input v-model="form.amount" v-money type="text" inputmode="decimal" @focus="editing = true" />
    <input
      v-if="editing"
      v-model="form.note"
      type="text"
      class="balanceNote notesBox"
      placeholder="explanation"
      title="Why it changed (not needed)"
    />
    <button
      type="button"
      class="balanceHistoryToggle"
      :class="{ open: showHistory }"
      :aria-expanded="showHistory"
      title="Every change: when, the amount, the explanation and who"
      @click="showHistory = !showHistory"
    >▸</button>
    <div v-if="form.errors.amount" class="error">{{ form.errors.amount }}</div>
    <div v-if="form.errors.note" class="error">{{ form.errors.note }}</div>
    <BalanceHistory
      v-if="showHistory"
      :url="`/account/${account.id}/history`"
      kind="account"
      :refresh="saves"
    />
  </form>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import BalanceHistory from './BalanceHistory.vue'

const props = defineProps({
  account: Object
})
const account = computed(() => props.account)

const form = useForm({
  amount: props.account.amount,
  note: '',
})

const row = ref(null)
// The explanation box is showing (the cursor is in the line).
const editing = ref(false)
const showHistory = ref(false)
// A click anywhere outside the line closes its history again.
const closeIfOutside = event => { if (!row.value?.contains(event.target)) showHistory.value = false }
watch(showHistory, open => {
  if (open) document.addEventListener('pointerdown', closeIfOutside)
  else document.removeEventListener('pointerdown', closeIfOutside)
})
onBeforeUnmount(() => document.removeEventListener('pointerdown', closeIfOutside))
// Counts saves, so an open history is fetched again.
const saves = ref(0)

// Show the new amount when it changes elsewhere (e.g. Done on Reconcile Expense).
watch(() => props.account.amount, (amount) => {
  form.amount = amount
  form.defaults({ amount })
  saves.value++
})

// Left the line (not just gone to its other box): save it, if the amount was
// changed or an explanation typed.
function saveOnLeaving(event) {
  if (row.value?.contains(event.relatedTarget)) return
  editing.value = false
  // (Not a number: sent, so it says what's wrong.)
  if (Number(form.amount) !== Number(props.account.amount) || String(form.note ?? '').trim()) update()
}

const update = () => {
  form.put(`/account/${props.account.id}`, {
    preserveScroll: true,
    onSuccess: () => { form.note = ''; saves.value++ },
  })
}
</script>

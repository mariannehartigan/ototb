<template>
  <form
    ref="row"
    class="budgetBalanceRow"
    :class="{ noting: editing, justChanged: highlighted, historyShown: showHistory }"
    @focusout="saveOnLeaving"
    @submit.prevent="update"
  >
    <!-- A credit account's balance. Clicking into the amount shows a box
         beside it for an explanation of the change (not needed); it saves
         when the cursor leaves the line (or on Enter), and the box goes away.
         The arrow at the left opens every change of it. -->
    <div>{{ account.description }}</div>
    <MoneyInput type="text" v-model="form.amount" class="balanceAmount" @focus="editing = true" />
    <input
      v-if="editing"
      v-model="form.note"
      type="text"
      class="balanceNote notesBox"
      placeholder="explanation"
      title="Why it changed (not needed)"
    />
    <!-- (Nothing to show in the column at the right: no arrow.) -->
    <button
      v-if="account.has_changes"
      type="button"
      class="balanceHistoryToggle"
      :class="{ open: showHistory }"
      :aria-expanded="showHistory"
      title="Every change: when, the amount, the explanation and who"
      @click="toggleHistory"
    >▸</button>
    <div v-if="form.errors.amount" class="error">{{ form.errors.amount }}</div>
    <div v-if="form.errors.note" class="error">{{ form.errors.note }}</div>
  </form>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { sidePanel, togglePanel } from '../../sidePanel.js'
import { justChanged } from './justChanged.js'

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

// Lit up for a moment after an expense changes it (brought into view if the
// list is scrolled past it).
const highlighted = computed(() => justChanged.accounts.includes(props.account.id))
watch(highlighted, lit => { if (lit && row.value?.offsetParent) row.value.scrollIntoView({ block: "nearest" }) })
// The arrow shows its changes in the column at the right (sidePanel.js);
// clicked again, or another's, they go.
const historyKey = computed(() => `account:${props.account.id}`)
const showHistory = computed(() => sidePanel.view?.key === historyKey.value)
function toggleHistory() {
  togglePanel({
    kind: 'history',
    key: historyKey.value,
    // (Its changes start level with the line, in the column.)
    top: row.value?.getBoundingClientRect().top,
    title: props.account.description,
    url: `/account/${props.account.id}/history`,
    historyKind: 'account',
    refresh: saves.value,
  })
}
// Counts saves, so its open history is fetched again.
const saves = ref(0)
watch(saves, count => { if (showHistory.value) sidePanel.view.refresh = count })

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

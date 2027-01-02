<template>
  <form
    ref="row"
    class="budgetBalanceRow creditRow"
    :class="{ noting: editing, justChanged: highlighted, historyShown: showHistory, lineClickable: account.has_changes }"
    :data-history-key="historyKey"
    @click="event => { if (account.has_changes && clickedOnLine(event)) toggleHistory() }"
    @focusout="saveOnLeaving"
    @submit.prevent="update"
  >
    <!-- A credit account: its statement's Due date, Statement balance and
         Minimum payment (if shown; see the Credit box's cog), each saved as
         soon as it's changed, then its balance. Clicking into the balance
         shows a box under it for an explanation of the change (not needed);
         it saves when the cursor leaves the line (or on Enter), and the box
         goes away. The arrow at the right (or a click anywhere on the line
         but its boxes) opens every change of it. -->
    <div class="creditName">{{ account.description }}</div>
    <input
      type="date"
      class="creditDueDate"
      :class="{ creditDueEmpty: !statement.due_date }"
      title="Due date"
      :value="statement.due_date"
      @change="saveStatement('due_date', $event.target.value || null)"
    />
    <MoneyInput type="text" v-model="statement.statement_balance" class="creditStatement" title="Statement balance" @change="saveStatement('statement_balance')" />
    <MoneyInput v-if="showMinimum" type="text" v-model="statement.minimum_payment" class="creditStatement" title="Minimum payment" @change="saveStatement('minimum_payment')" />
    <MoneyInput type="text" v-model="form.amount" class="balanceAmount" @focus="editing = true" />
    <input
      v-if="editing"
      v-model="form.note"
      type="text"
      class="balanceNote notesBox"
      placeholder="description"
      title="Why it changed (not needed)"
    />
    <!-- (Nothing to show under it: no arrow.) -->
    <button
      v-if="account.has_changes"
      type="button"
      class="balanceHistoryToggle"
      :class="{ open: showHistory }"
      :aria-expanded="showHistory"
      title="Every change: when, the amount, the description and who"
      @click="toggleHistory"
    ><span class="balanceHistoryGlyph">▸</span></button>
    <div v-if="form.errors.amount" class="error">{{ form.errors.amount }}</div>
    <div v-if="form.errors.note" class="error">{{ form.errors.note }}</div>
    <div v-for="(message, field) in statementErrors" :key="field" class="error">{{ message }}</div>
    <!-- Its arrow open: every change of it, right under the line. -->
    <BalanceHistory
      v-if="showHistory"
      :url="`/account/${account.id}/history`"
      :preview="account.history_preview"
      kind="account"
      :line="account.description"
      :refresh="saves"
      :add-url="`/balancechange/account/${account.id}`"
      hide-unchanged
    />
  </form>
</template>

<script setup>
import { clickedOnLine } from './rowClick.js'
import { computed, reactive, ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { isOpen, togglePanel } from '../../sidePanel.js'
import { justChanged } from './justChanged.js'
import BalanceHistory from './BalanceHistory.vue'

const props = defineProps({
  account: Object,
  // (The Credit box's cog.)
  showMinimum: Boolean,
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
// The arrow shows its changes under the line (sidePanel.js: one open at a
// time in each of Budget and Credit); clicked again, or another's in the
// same box, they go.
const historyKey = computed(() => `account:${props.account.id}`)
const showHistory = computed(() => isOpen(historyKey.value))
function toggleHistory() {
  togglePanel({
    kind: 'history',
    key: historyKey.value,
    title: props.account.description,
    historyKind: 'account',
  })
}
// Counts saves, so its open history is fetched again.
const saves = ref(0)

// Show the new amount when it changes elsewhere (e.g. Apply on Reconcile Expense).
watch(() => props.account.amount, (amount) => {
  form.amount = amount
  form.defaults({ amount })
  saves.value++
})

// Its statement, as typed (blank: none). Each kept up with its own saves
// (not the others': one just typed in stays while another's save comes back).
const asTyped = value => value === null || value === undefined ? '' : String(value)
const STATEMENT = ['due_date', 'statement_balance', 'minimum_payment']
const statement = reactive(Object.fromEntries(STATEMENT.map(field => [field, asTyped(props.account[field])])))
for (const field of STATEMENT) {
  watch(() => props.account[field], value => { statement[field] = asTyped(value) })
}
const statementErrors = ref({})

// One of them changed: saved by itself (the balance isn't touched).
function saveStatement(field, value = String(statement[field] ?? '').replace(/[$,\s]/g, '') || null) {
  const before = field === 'due_date' ? (props.account.due_date ?? null) : props.account[field]
  if (value === before || (value !== null && before !== null && field !== 'due_date' && Number(value) === Number(before))) return
  router.put(`/account/${props.account.id}`, { [field]: value }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => { statementErrors.value = {} },
    onError: errors => { statementErrors.value = errors },
  })
}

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

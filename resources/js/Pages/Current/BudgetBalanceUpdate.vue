<template>
  <form
    ref="row"
    class="budgetBalanceRow"
    :class="{ noting: editing, justChanged: highlighted, historyShown: showHistory, lineClickable: budgetBalance.has_changes || deletable }"
    :data-history-key="historyKey"
    @click="event => { if ((budgetBalance.has_changes || deletable) && clickedOnLine(event)) toggleHistory() }"
    @focusout="saveOnLeaving"
    @submit.prevent="update"
  >
    <!-- A balance in the Plan tab's Balances: its name, then its amount (saved
         on leaving the box). A line typed straight in here (not on the Budget
         tab) can be renamed too; clearing its name deletes it. -->
    <!-- Clicking into the amount shows a box beside it for an explanation of
         the change (not needed); the line saves when the cursor leaves it
         (or on Enter), and the box goes away. The arrow at the right (or a
         click anywhere on the line but its boxes) opens every change of it (when, how much, the explanation and who), and,
         for a budget item's balance or a line typed in here, Remove, once its
         balance has been saved at 0. (Tithe
         and 5-Friday have no Remove: they come from the settings and the
         weekly budgets.) -->
    <!-- (These notes are inside the form: the Plan tab's balances can be
         dragged, and the drag needs the form to be the only thing at the
         top.) -->
    <input
      v-if="budgetBalance.is_plan_only"
      v-model="form.description"
      type="text"
      class="budgetBalanceName"
      @focus="editing = true"
      title="Clear the name to delete this line"
    />
    <div v-else>{{ budgetBalance.description }}</div>
    <MoneyInput type="text" v-model="form.amount" class="balanceAmount" :class="{ negative: Number(form.amount) < 0 }" @focus="editing = true" />
    <!-- The pen just after the amount: the balance changed in Reconcile
         Expense instead (lit while it's there). Not on a read-only
         account. -->
    <button
      v-if="!readonly"
      type="button"
      class="balancePen"
      :class="{ showing: penShowing }"
      title="Change"
      aria-label="Change"
      @pointerdown.stop
      @mousedown.stop
      @touchstart.stop
      @click.stop="openChange"
    ><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zm17.71-10.21a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z" /></svg></button>
    <input
      v-if="editing"
      v-model="form.note"
      type="text"
      class="balanceNote notesBox"
      placeholder="description"
      title="Why it changed (not needed)"
    />
    <!-- (Nothing to show under it: no arrow, unless it's there for
         Remove.) -->
    <button
      v-if="budgetBalance.has_changes || deletable"
      type="button"
      class="balanceHistoryToggle"
      :class="{ open: showHistory }"
      :aria-expanded="showHistory"
      title="Every change: when, the amount, the description and who"
      @click="toggleHistory"
    ><span class="balanceHistoryGlyph">▸</span></button>
    <div v-if="form.errors.amount" class="error">{{ form.errors.amount }}</div>
    <div v-if="form.errors.description" class="error">{{ form.errors.description }}</div>
    <div v-if="form.errors.note" class="error">{{ form.errors.note }}</div>
    <button
      v-if="showHistory && deletable"
      type="button"
      class="balanceRemove"
      @click="deleteBalance"
    >Remove</button>
    <!-- Its arrow open: every change of it, right under the line. -->
    <BalanceHistory
      v-if="showHistory"
      :url="`/budgetbalance/${budgetBalance.id}/history`"
      :preview="budgetBalance.history_preview"
      kind="budget"
      :line="budgetBalance.description"
      :refresh="saves"
      :add-url="`/balancechange/budget/${budgetBalance.id}`"
      hide-unchanged
    />
  </form>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { isOpen, togglePanel, changeBalance, reconcileRequest } from '../../sidePanel.js'
import { justChanged } from './justChanged.js'
import BalanceHistory from './BalanceHistory.vue'
import { clickedOnLine } from './rowClick.js'
import { router, useForm, usePage } from '@inertiajs/vue3'

const props = defineProps({
  budgetBalance: Object
})
// (The latest entry: a save makes a new one, and the line stays the same.)
const budgetBalance = computed(() => props.budgetBalance)

const form = useForm({
  amount: props.budgetBalance.amount,
  description: props.budgetBalance.description,
  note: '',
})

const row = ref(null)
// The explanation box is showing (the cursor is in the line).
const editing = ref(false)

// Lit up for a moment after an expense changes it (brought into view if the
// list is scrolled past it).
const highlighted = computed(() => justChanged.budgets.includes(props.budgetBalance.order_key))
watch(highlighted, lit => { if (lit && row.value?.offsetParent) row.value.scrollIntoView({ block: "nearest" }) })
// The arrow shows its changes under the line (sidePanel.js: one open at a
// time in each of Budget and Credit); clicked again, or another's in the
// same box, they go.
// (By its key: a save makes a new entry, with a new id.)
const historyKey = computed(() => `budget:${props.budgetBalance.order_key}`)
const showHistory = computed(() => isOpen(historyKey.value))
function toggleHistory() {
  togglePanel({
    kind: 'history',
    key: historyKey.value,
    title: props.budgetBalance.description,
    historyKind: 'budget',
  })
}
// Its pen: the line's balance, to change in Reconcile Expense.
const penKey = computed(() => `balance:${props.budgetBalance.order_key}`)
const penShowing = computed(() => reconcileRequest.showingBalance === penKey.value)
function openChange() {
  changeBalance({
    key: penKey.value,
    id: props.budgetBalance.id,
    line: props.budgetBalance.description,
    amount: props.budgetBalance.amount,
  })
}
// Counts saves, so its open history is fetched again.
const saves = ref(0)

// Left the line (not just gone to another box in it): save it, if anything
// was changed or an explanation typed.
function saveOnLeaving(event) {
  if (row.value?.contains(event.relatedTarget)) return
  editing.value = false
  // (Not a number: sent, so it says what's wrong.)
  const changed = Number(form.amount) !== Number(props.budgetBalance.amount)
    || (props.budgetBalance.is_plan_only && form.description !== props.budgetBalance.description)
    || !!String(form.note ?? '').trim()
  if (changed) update()
}

// Show the new amount when it changes elsewhere (e.g. Apply on Reconcile Expense).
watch(() => props.budgetBalance.amount, (amount) => {
  form.amount = amount
  form.defaults({ amount })
})

const readonly = computed(() => !!usePage().props.activeAccount?.readonly)
// (Only once its balance is saved at 0: nothing left in it.)
const deletable = computed(() => !readonly.value
  && (props.budgetBalance.is_plan_only || !!props.budgetBalance.planned_budget_id)
  && Number(props.budgetBalance.amount) === 0)

// A line typed in here: just it. A budget item's balance: the budget item
// itself, on the Budget tab too (no question first), taken out of the plan
// from this month on except what's already paid.
function deleteBalance() {
  const balance = props.budgetBalance
  if (balance.is_plan_only) {
    router.delete(`/budgetbalance/${balance.id}`, { preserveScroll: true, preserveState: true })
    return
  }
  router.delete(`/plannedbudget/${balance.planned_budget_id}`, { data: { withBalance: true }, preserveScroll: true, preserveState: true })
}

const update = () => {
  const planOnly = props.budgetBalance.is_plan_only

  // A line typed in here with its name cleared: delete it.
  if (planOnly && !String(form.description ?? '').trim()) {
    router.delete(`/budgetbalance/${props.budgetBalance.id}`, { preserveScroll: true, preserveState: true })
    return
  }

  form
    .transform(data => planOnly ? data : { amount: data.amount, note: data.note })
    .put(`/budgetbalance/${props.budgetBalance.id}`, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => { form.note = ''; saves.value++ },
    })
}
</script>


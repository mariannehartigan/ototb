<template>
  <!-- The right side of the Plan tab, in boxes one above the other: Budget
       (its balances), Credit below it (when the account has credit
       accounts), each with its title at the top and scrolling on its own,
       so both are always in sight; and last the bottom lines, a box for each
       bank account (scrolling too, when there isn't room for them all).
       Between each two, a bar to drag up or down. -->
  <div ref="column" class="balances-column">
    <section class="balancesBox balancesBudget">
      <h3 class="balancesSectionTitle">Budget</h3>
      <div class="balancesScroll">
        <!-- Dragged into any order (kept for the account; not on a read-only
             one). Usually Month surplus/shortage, then the lines typed in
             here, last. -->
        <Draggable
          v-model="orderedBalances"
          item-key="order_key"
          animation="200"
          :force-fallback="true"
          :disabled="readonly"
          @end="saveOrder"
        >
          <template #item="{ element }">
            <BudgetBalanceUpdate :budgetBalance="element" />
          </template>
        </Draggable>
      </div>
      <!-- Adding a line: always at the bottom of the box, under the lines
           that scroll. (Readonly accounts can't add lines.) -->
      <div v-if="!readonly" class="balancesAdd">
        <AddPlanBalance />
      </div>
    </section>

    <!-- Between them, a bar to drag up or down (or arrow keys): Credit gets
         taller and Budget shorter, or the other way. Kept in this browser. -->
    <div
      v-if="creditAccounts.length"
      class="balancesSplitter"
      :class="{ dragging: dragging === 'credit' }"
      role="separator"
      aria-orientation="horizontal"
      aria-label="Drag to make Budget or Credit taller"
      tabindex="0"
      @pointerdown="event => startDrag(event, 'credit')"
      @keydown.up.prevent="nudge('credit', 0.03)"
      @keydown.down.prevent="nudge('credit', -0.03)"
    ></div>

    <!-- Credit: each card's Due date, Statement balance, Minimum payment
         (shown or not: the cog at the right of the title) and Balance. -->
    <section v-if="creditAccounts.length" ref="credit" class="balancesBox balancesCredit" :class="{ showMinimum }" :style="creditStyle">
      <h3 class="balancesSectionTitle balancesTitleWithCog">
        <span>Credit</span>
        <button
          ref="creditCog"
          type="button"
          class="balancesCog"
          :class="{ active: creditMenu }"
          title="What the Credit box shows"
          aria-label="What the Credit box shows"
          :aria-expanded="creditMenu"
          @click="toggleCreditMenu"
        ><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19.14 12.94a7.07 7.07 0 0 0 .06-.94 7.07 7.07 0 0 0-.06-.94l2.03-1.58a.48.48 0 0 0 .12-.61l-1.92-3.32a.49.49 0 0 0-.59-.22l-2.39.96a7.03 7.03 0 0 0-1.62-.94l-.36-2.54a.48.48 0 0 0-.48-.41h-3.84a.48.48 0 0 0-.48.41l-.36 2.54a7.03 7.03 0 0 0-1.62.94l-2.39-.96a.49.49 0 0 0-.59.22L2.71 8.87a.48.48 0 0 0 .12.61l2.03 1.58a7.07 7.07 0 0 0-.06.94c0 .32.02.63.06.94l-2.03 1.58a.48.48 0 0 0-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.5.38 1.04.7 1.62.94l.36 2.54c.05.24.25.41.48.41h3.84c.24 0 .44-.17.48-.41l.36-2.54a7.03 7.03 0 0 0 1.62-.94l2.39.96c.22.08.47 0 .59-.22l1.92-3.32a.48.48 0 0 0-.12-.61l-2.03-1.58zM12 15.6A3.6 3.6 0 1 1 12 8.4a3.6 3.6 0 0 1 0 7.2z" /></svg></button>
      </h3>
      <!-- (Fixed on the page: the box would cut it off.) -->
      <div v-if="creditMenu" ref="creditMenuBox" class="balancesCogMenu" :style="creditMenuAt">
        <label><input type="checkbox" :checked="showMinimum" @change="setShowMinimum($event.target.checked)" /> Show minimum payment</label>
      </div>
      <div class="balancesScroll">
        <div class="budgetBalanceRow creditRow creditHeading">
          <div></div>
          <div>Due date</div>
          <div>Statement balance</div>
          <div v-if="showMinimum">Minimum payment</div>
          <div>Balance</div>
        </div>
        <AccountUpdate
          v-for="account in creditAccounts"
          :key="account.id"
          :account="account"
          :show-minimum="showMinimum"
        />
      </div>
    </section>

    <!-- The same between Credit (or Budget, with no credit accounts) and the
         bottom lines: they get taller and the box above shorter, or the
         other way. -->
    <div
      v-if="bottomLines.length"
      class="balancesSplitter"
      :class="{ dragging: dragging === 'bottom' }"
      role="separator"
      aria-orientation="horizontal"
      aria-label="Drag to make the bank accounts' boxes taller or shorter"
      tabindex="0"
      @pointerdown="event => startDrag(event, 'bottom')"
      @keydown.up.prevent="nudge('bottom', 0.03)"
      @keydown.down.prevent="nudge('bottom', -0.03)"
    ></div>

    <!-- A bottom line for each bank account, a box each. -->
    <div v-if="bottomLines.length" ref="bottom" class="bottomLines" :style="bottomStyle">
      <div v-for="line in bottomLines" :key="line.accountId" class="bottomLineBox">
        <BottomLine :line="line" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import Draggable from 'vuedraggable'
import AddPlanBalance from './AddPlanBalance.vue'
import BudgetBalanceUpdate from './BudgetBalanceUpdate.vue'
import AccountUpdate from './AccountUpdate.vue'
import BottomLine from './BottomLine.vue'

const budgetBalances = computed(() => usePage().props.budgetBalances ?? [])

// The balances as dragged (the server's order until then).
const orderedBalances = ref([...budgetBalances.value])
watch(budgetBalances, balances => { orderedBalances.value = [...balances] })

// (Only when it was let go somewhere else: a click or a nudge that ends
// where it started isn't a move.)
function saveOrder(event) {
  if (event.oldIndex === event.newIndex) return
  router.put('/balanceorder', { keys: orderedBalances.value.map(balance => balance.order_key) }, {
    preserveScroll: true,
    preserveState: true,
  })
}
// Credit's and the bottom lines' heights, as parts of the column (null: as
// tall as their lines, up to a third (Credit) or a half (the bottom lines),
// until a bar is dragged). Budget takes what's left. Kept in this browser.
const column = ref(null)
const credit = ref(null)
const bottom = ref(null)
const parts = {
  credit: ref(Number(localStorage.getItem('planCreditPart')) || null),
  bottom: ref(Number(localStorage.getItem('planBottomPart')) || null),
}
const styleFor = part => computed(() => parts[part].value
  ? { flex: '0 0 auto', height: `${parts[part].value * 100}%`, maxHeight: 'none' }
  : null)
const creditStyle = styleFor('credit')
// (The bottom lines: at most that, never taller than their boxes.)
const bottomStyle = computed(() => parts.bottom.value ? { maxHeight: `${parts.bottom.value * 100}%` } : null)

const heightOf = element => element?.getBoundingClientRect().height ?? 0

// The least room a box can have: its title (and Budget's add line), its
// padding and one whole line, so nothing sticks out of it.
function smallest(box) {
  const scroll = box?.querySelector('.balancesScroll')
  if (!scroll) return 0
  const style = getComputedStyle(scroll)
  return Math.ceil(heightOf(box) - heightOf(scroll)
    + parseFloat(style.paddingTop) + parseFloat(style.paddingBottom)
    + heightOf(scroll.querySelector('.budgetBalanceRow'))) + 2
}

function keep(part, pixels) {
  parts[part].value = pixels / heightOf(column.value)
  localStorage.setItem(part === 'credit' ? 'planCreditPart' : 'planBottomPart', String(parts[part].value))
}

// A bar moved by `change` pixels (up: more). The credit bar: Credit grows
// (no taller than all its lines) and Budget shrinks. The bottom bar: the bottom lines grow, and Credit
// shrinks, then (once Credit is as small as it goes) Budget too, until the
// bottom lines are all in sight (never taller than that); dragged down,
// Credit grows, up to all its lines, then Budget (with no credit accounts:
// Budget, both ways). None smaller
// than it can be (see smallest; the bottom lines: one bank account's box).
function resize(part, start, change) {
  const budget = start.budget
  if (part === 'credit') {
    const height = Math.max(start.minCredit, Math.min(start.credit + budget - start.minBudget, start.maxCredit, start.credit + change))
    keep('credit', height)
    return
  }
  // (What the boxes above can give up.)
  const spare = Math.max(0, credit.value ? start.credit - start.minCredit : 0) + Math.max(0, budget - start.minBudget)
  // (No taller than its boxes.)
  const content = bottom.value.scrollHeight
  const height = Math.max(Math.min(start.minBottom, content), Math.min(start.bottom + spare, content, start.bottom + change))
  keep('bottom', height)
  // Credit gives up its room first (Budget takes what's left over).
  if (credit.value) keep('credit', Math.max(start.minCredit, Math.min(start.maxCredit, start.credit + start.bottom - height)))
}

// The most room Credit can have: all its lines in sight, and no more.
function largest(box) {
  const scroll = box?.querySelector('.balancesScroll')
  if (!scroll) return Infinity
  return Math.ceil(heightOf(box) - heightOf(scroll) + scroll.scrollHeight) + 2
}

const sizes = () => ({
  budget: heightOf(column.value.querySelector('.balancesBudget')),
  credit: heightOf(credit.value),
  bottom: heightOf(bottom.value),
  minBudget: smallest(column.value.querySelector('.balancesBudget')),
  minCredit: smallest(credit.value),
  maxCredit: largest(credit.value),
  minBottom: heightOf(bottom.value?.firstElementChild),
})

const dragging = ref(null)
function startDrag(event, part) {
  event.preventDefault()
  const startY = event.clientY
  const start = sizes()
  dragging.value = part
  const move = moveEvent => resize(part, start, startY - moveEvent.clientY)
  const stop = () => {
    dragging.value = null
    window.removeEventListener('pointermove', move)
    window.removeEventListener('pointerup', stop)
    window.removeEventListener('pointercancel', stop)
  }
  window.addEventListener('pointermove', move)
  window.addEventListener('pointerup', stop)
  window.addEventListener('pointercancel', stop)
}

// The arrow keys: up makes the box below the bar taller.
function nudge(part, share) {
  resize(part, sizes(), share * heightOf(column.value))
}

const bottomLines = computed(() => usePage().props.bottomLines ?? [])
const creditAccounts = computed(() => usePage().props.creditAccounts ?? [])

// The Credit box's cog: Show minimum payment (kept on the account's
// settings; shown straight away, then saved).
const savedShowMinimum = computed(() => !!usePage().props.settings?.[0]?.show_minimum_payment)
const showMinimum = ref(savedShowMinimum.value)
watch(savedShowMinimum, value => { showMinimum.value = value })
function setShowMinimum(value) {
  showMinimum.value = value
  // (Changed: the menu goes.)
  creditMenu.value = false
  router.put('/creditcolumns', { show_minimum_payment: value }, { preserveScroll: true, preserveState: true })
}
const creditMenu = ref(false)
const creditCog = ref(null)
const creditMenuBox = ref(null)
const creditMenuAt = ref(null)
function toggleCreditMenu() {
  creditMenu.value = !creditMenu.value
  if (!creditMenu.value) return
  const at = creditCog.value.getBoundingClientRect()
  creditMenuAt.value = { top: `${at.bottom + 4}px`, right: `${window.innerWidth - at.right}px` }
}
// A click anywhere else closes it.
const closeCreditMenu = event => {
  if (!creditMenuBox.value?.contains(event.target) && !creditCog.value?.contains(event.target)) creditMenu.value = false
}
watch(creditMenu, open => {
  if (open) document.addEventListener('pointerdown', closeCreditMenu)
  else document.removeEventListener('pointerdown', closeCreditMenu)
})
onBeforeUnmount(() => document.removeEventListener('pointerdown', closeCreditMenu))
const readonly = computed(() => !!usePage().props.activeAccount?.readonly)
</script>

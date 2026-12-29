<template>
  <!-- The right side of the Plan tab, in boxes one above the other: Budget
       (its balances), Credit below it (when the account has credit
       accounts), each with its title at the top and scrolling on its own,
       so both are always in sight; and last, always showing, the bottom
       line. -->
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
      :class="{ dragging }"
      role="separator"
      aria-orientation="horizontal"
      aria-label="Drag to make Budget or Credit taller"
      tabindex="0"
      @pointerdown="startDrag"
      @keydown.up.prevent="nudge(0.03)"
      @keydown.down.prevent="nudge(-0.03)"
    ></div>

    <section v-if="creditAccounts.length" ref="credit" class="balancesBox balancesCredit" :style="creditStyle">
      <h3 class="balancesSectionTitle">Credit</h3>
      <div class="balancesScroll">
        <AccountUpdate
          v-for="account in creditAccounts"
          :key="account.id"
          :account="account"
        />
      </div>
    </section>

    <!-- A bottom line for each bank account, a box each. -->
    <div v-if="bottomLines.length" class="bottomLines">
      <div v-for="line in bottomLines" :key="line.accountId" class="bottomLineBox">
        <BottomLine :line="line" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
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
// Credit's height, as a part of the column (null: as tall as its lines, up
// to a third, until the bar between the boxes is dragged).
const column = ref(null)
const credit = ref(null)
const creditPart = ref(Number(localStorage.getItem('planCreditPart')) || null)
const creditStyle = computed(() => creditPart.value
  ? { flex: '0 0 auto', height: `${creditPart.value * 100}%`, maxHeight: 'none' }
  : null)

// (Room kept for each: at least its title and a line or two.)
const MIN_BOX = 70
function setCreditHeight(pixels) {
  const columnHeight = column.value.getBoundingClientRect().height
  const bottomLine = column.value.querySelector('.bottomLines')?.getBoundingClientRect().height ?? 0
  const gaps = 2 * parseFloat(getComputedStyle(column.value).rowGap || 0)
  const most = columnHeight - bottomLine - gaps - MIN_BOX
  const height = Math.max(MIN_BOX, Math.min(most, pixels))
  creditPart.value = height / columnHeight
  localStorage.setItem('planCreditPart', String(creditPart.value))
}

const dragging = ref(false)
function startDrag(event) {
  event.preventDefault()
  const startY = event.clientY
  const startHeight = credit.value.getBoundingClientRect().height
  dragging.value = true
  const move = moveEvent => setCreditHeight(startHeight + startY - moveEvent.clientY)
  const stop = () => {
    dragging.value = false
    window.removeEventListener('pointermove', move)
    window.removeEventListener('pointerup', stop)
    window.removeEventListener('pointercancel', stop)
  }
  window.addEventListener('pointermove', move)
  window.addEventListener('pointerup', stop)
  window.addEventListener('pointercancel', stop)
}

// The arrow keys: up makes Credit taller.
function nudge(part) {
  const columnHeight = column.value.getBoundingClientRect().height
  setCreditHeight(credit.value.getBoundingClientRect().height + part * columnHeight)
}

const bottomLines = computed(() => usePage().props.bottomLines ?? [])
const creditAccounts = computed(() => usePage().props.creditAccounts ?? [])
const readonly = computed(() => !!usePage().props.activeAccount?.readonly)
</script>

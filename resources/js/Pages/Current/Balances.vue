<template>
  <!-- The right side of the Plan tab, in boxes one above the other: Budget
       (its balances), Credit below it (when the account has credit
       accounts), each with its title at the top and scrolling on its own,
       so both are always in sight; and last the bottom lines, a box for each
       bank account (scrolling too, when there isn't room for them all).
       Between each two, a bar to drag up or down. The arrows at the right
       of a box's title show it on its own, the others shrunk to their
       titles (the bars gone); pressed again, back as they were. -->
  <!-- (An amount clicked into: the cursor at its end, to add or take
       something off, e.g. +20.) -->
  <div ref="column" class="balances-column" @pointerdown.capture="pressedMoney" @click.capture="cursorToEnd">
    <section ref="budgetBox" class="balancesBox balancesBudget" :class="boxClass('budget')">
      <h3 class="balancesSectionTitle balancesTitleWithCog" :class="{ balancesTitleOpens: titleOnly.budget }" @click="event => titleClicked(event, 'budget')">
        <span>Budget</span>
        <BoxExpand :open="arrowsIn('budget')" @click="pressBox('budget')" />
      </h3>
      <div class="balancesScroll">
        <!-- Dragged into any order (kept for the account; not on a read-only
             one). Usually Month surplus/shortage, then the lines typed in
             here, last. -->
        <Draggable
          v-model="orderedBalances"
          item-key="order_key"
          animation="200"
          :force-fallback="true"
          :fallback-tolerance="5"
          :disabled="readonly"
          @end="saveOrder"
        >
          <template #item="{ element }">
            <BudgetBalanceUpdate :budgetBalance="element" />
          </template>
        </Draggable>
        <!-- Adding a line: after the last one, scrolled down to like the
             rest. (Readonly accounts can't add lines.) -->
        <div v-if="!readonly" class="balancesAdd">
          <AddPlanBalance />
        </div>
      </div>
    </section>

    <!-- Between them, a bar to drag up or down (or arrow keys): Credit gets
         taller and Budget shorter, or the other way. Kept in this browser. -->
    <div
      v-if="creditAccounts.length && !folded.size"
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
    <section v-if="creditAccounts.length" ref="credit" class="balancesBox balancesCredit" :class="[{ showMinimum }, boxClass('credit')]" :style="folded.has('credit') || fill === 'credit' ? null : creditStyle">
      <h3 class="balancesSectionTitle balancesTitleWithCog" :class="{ balancesTitleOpens: titleOnly.credit }" @click="event => titleClicked(event, 'credit')">
        <span>Credit</span>
        <span class="balancesTitleButtons">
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
        <BoxExpand :open="arrowsIn('credit')" @click="pressBox('credit')" />
        </span>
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
      v-if="bottomLines.length && !folded.size"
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

    <!-- Bank Account (Bank Accounts with more than one): each bank
         account's bottom lines, one under the other, a line between them
         (scrolling when there isn't room for them all). -->
    <section v-if="bottomLines.length" ref="bottom" class="balancesBox bottomLines" :class="boxClass('bank')" :style="folded.has('bank') || fill === 'bank' ? null : bottomStyle">
      <h3 class="balancesSectionTitle balancesTitleWithCog" :class="{ balancesTitleOpens: titleOnly.bank }" @click="event => titleClicked(event, 'bank')">
        <span>{{ bottomLines.length > 1 ? 'Bank Accounts' : 'Bank Account' }}</span>
        <BoxExpand :open="arrowsIn('bank')" @click="pressBox('bank')" />
      </h3>
      <div class="balancesScroll">
        <div v-for="line in bottomLines" :key="line.accountId" class="bottomLineBox">
          <BottomLine :line="line" />
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, onUpdated, reactive, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import Draggable from 'vuedraggable'
import AddPlanBalance from './AddPlanBalance.vue'
import BudgetBalanceUpdate from './BudgetBalanceUpdate.vue'
import AccountUpdate from './AccountUpdate.vue'
import BottomLine from './BottomLine.vue'
import BoxExpand from './BoxExpand.vue'
import { justChanged } from './justChanged.js'
import { sidePanel } from '../../sidePanel.js'

// An amount box clicked into (not one the cursor was already in, nor text
// dragged over): the cursor at the end of the number, not where it landed.
let focusingMoney = null
function pressedMoney(event) {
  const box = event.target.closest?.('input[data-money]')
  focusingMoney = box && box !== document.activeElement ? box : null
}
function cursorToEnd(event) {
  const box = focusingMoney
  focusingMoney = null
  // (The box itself may have moved from under the mouse: in Credit, the
  // explanation box opens beside it.)
  if (!box || document.activeElement !== box || box.selectionStart !== box.selectionEnd) return
  const end = box.value.length
  box.setSelectionRange(end, end)
}

// The arrows at the right of each box's title. A box with more than fits:
// arrows out, to make it tall enough for all of it, the room taken from
// the other two (the bigger first, each down to its title at most), so
// there's never a gap at the bottom; arrows in, to put the sizes back as
// they were. A box with all of it in sight already: arrows in, to shrink
// it to its title (in folded), and out again to open it. (Neither is kept:
// the page opens as sized.)
const expanded = ref(null)
let sizesBefore = null
const folded = reactive(new Set())
// Whether all of each box's lines are in sight (measured).
const fits = reactive({ budget: false, credit: false, bank: false })
const budgetBox = ref(null)
const boxOf = box => ({ budget: budgetBox, credit, bank: bottom })[box].value

const arrowsIn = box => expanded.value === box || (!folded.has(box) && fits[box])
function pressBox(box) {
  grownBefore = null
  if (expanded.value === box) {
    // Back as they were.
    for (const [part, name] of [['credit', 'planCreditPart'], ['bottom', 'planBottomPart']]) {
      parts[part].value = sizesBefore[part]
      if (sizesBefore[part]) localStorage.setItem(name, String(sizesBefore[part]))
      else localStorage.removeItem(name)
    }
    expanded.value = null
    return
  }
  if (folded.has(box)) return folded.delete(box)
  if (fits[box]) return folded.add(box)
  expandBox(box)
}

// (more: how much taller it's to be, at most; none: all of it in sight.
// Not pressed with the arrows: no arrows in for it.)
// (downFirst: the room taken only from the boxes below it, so its top, and
// the lines in it, stay where they are.)
function expandBox(box, more = Infinity, pressed = true, downFirst = false) {
  if (!expanded.value && pressed) sizesBefore = { credit: parts.credit.value, bottom: parts.bottom.value }
  const start = sizes()
  const height = { budget: start.budget, credit: start.credit, bank: start.bottom }
  const least = { budget: start.minBudget, credit: start.minCredit, bank: start.minBottom }
  const wanted = Math.max(0, Math.min(more, largest(boxOf(box)) - height[box]))
  let needed = wanted
  // (From the bigger of the other two first; downFirst, only the ones below
  // it, nearest first.)
  const order = ['budget', 'credit', 'bank']
  const others = downFirst
    ? order.filter(other => order.indexOf(other) > order.indexOf(box) && boxOf(other))
    : order.filter(other => other !== box && boxOf(other))
      .sort((a, b) => (height[b] - least[b]) - (height[a] - least[a]))
  for (const other of others) {
    const take = Math.min(needed, Math.max(0, height[other] - least[other]))
    height[other] -= take
    needed -= take
  }
  height[box] += wanted - needed
  // (Budget takes what's left of the column.)
  if (credit.value) keep('credit', height.credit)
  if (bottom.value) keep('bottom', height.bank)
  if (pressed) expanded.value = box
}

// A Budget or Credit line's changes opened in a small box: the box made
// taller, by as much as they take (no more than all of it in sight, nor
// than 60% of the column), the boxes below it giving up the room first, and
// the line clicked left where it was on the page; closed again, the sizes go back as they were
// (unless a bar was dragged or arrows pressed meanwhile).
let grownBefore = null
const panelBox = view => view?.kind === 'history' ? (view.historyKind === 'budget' ? 'budget' : 'credit') : null
watch(() => sidePanel.view, async (view, before) => {
  const box = panelBox(view)
  // Where its lines are now: the line clicked stays just there (its changes
  // open under it).
  const scrollBefore = box ? boxOf(box)?.querySelector('.balancesScroll') : null
  const held = scrollBefore ? { top: scrollBefore.getBoundingClientRect().top, scrollTop: scrollBefore.scrollTop } : null
  // (Sizes put back when its changes close, or another line's open in the
  // same box; a line in another box opened meanwhile, they wait, so that
  // line doesn't move.)
  if (panelBox(before) && grownBefore && !(box && box !== panelBox(before))) {
    if (!expanded.value) {
      for (const [part, name] of [['credit', 'planCreditPart'], ['bottom', 'planBottomPart']]) {
        parts[part].value = grownBefore[part]
        if (grownBefore[part]) localStorage.setItem(name, String(grownBefore[part]))
        else localStorage.removeItem(name)
      }
    }
    grownBefore = null
  }
  if (!box || expanded.value || folded.has(box)) return
  // (Once they've loaded: up to a second.)
  let history = null
  for (let tries = 0; tries < 20; tries++) {
    await new Promise(done => setTimeout(done, 50))
    history = boxOf(box)?.querySelector('.balanceHistory')
    if (history && !history.querySelector('.balanceHistoryEmpty')?.textContent.startsWith('Loading')) break
  }
  if (!history || sidePanel.view !== view) return
  await nextTick()
  const scroll = boxOf(box).querySelector('.balancesScroll')
  // (Already all in sight: nothing to do.)
  if (scroll.scrollHeight <= scroll.clientHeight + 1) return
  grownBefore = grownBefore ?? { credit: parts.credit.value, bottom: parts.bottom.value }
  // ("A bit bigger": no more than 60% of the column, the rest scrolling.)
  const now = heightOf(boxOf(box))
  const most = Math.max(now, heightOf(column.value) * 0.6)
  expandBox(box, Math.min(heightOf(history) + 8, most - now), false, true)
  await nextTick()
  // (Credit: the boxes below it couldn't give up all that after all, so the
  // rest came from Budget and its top moved up: as much given back.)
  const moved = held ? held.top - scroll.getBoundingClientRect().top : 0
  if (box === 'credit' && moved > 1) {
    keep('credit', Math.max(now, heightOf(boxOf(box)) - moved))
    await nextTick()
  }
  // (The line where it was: if the box's top had to move after all, its
  // lines scrolled by as much.)
  if (held) scroll.scrollTop = held.scrollTop + (scroll.getBoundingClientRect().top - held.top)
})

// With Budget shrunk to its title: the box under it fills the column (no
// gap at the bottom).
const fill = computed(() => {
  if (!folded.has('budget')) return null
  if (bottomLines.value.length && !folded.has('bank')) return 'bank'
  if (creditAccounts.value.length && !folded.has('credit')) return 'credit'
  return null
})
// Which boxes are down to just their title (folded, or squeezed by another
// one expanded or a bar dragged): clicking the title opens it, as its
// arrows would. (Not the cog or the arrows themselves.)
const titleOnly = reactive({ budget: false, credit: false, bank: false })
function titleClicked(event, box) {
  if (!titleOnly[box] || event.target.closest('button')) return
  pressBox(box)
}

const boxClass = box => ({ balancesShrunk: folded.has(box), balancesFill: fill.value === box })

// An account just changed (e.g. a budget's expense paid from it): its box
// opened if it's down to its title, and the account brought into view, lit
// up (justChanged.js).
watch(() => justChanged.accounts, async ids => {
  if (!ids.length) return
  const boxes = new Set()
  for (const id of ids) {
    if (creditAccounts.value.some(account => account.id === id)) boxes.add('credit')
    if (bottomLines.value.some(line => line.accountId === id)) boxes.add('bank')
  }
  for (const box of boxes) {
    if (folded.has(box)) folded.delete(box)
    else if (titleOnly[box]) expandBox(box)
  }
  await nextTick()
  await new Promise(requestAnimationFrame)
  for (const box of boxes) boxOf(box)?.querySelector('.justChanged')?.scrollIntoView({ block: 'nearest' })
})

// (Measured again whenever a box or its lines change size.)
function measure() {
  for (const [box, element] of [['budget', budgetBox.value], ['credit', credit.value], ['bank', bottom.value]]) {
    const scroll = element?.querySelector('.balancesScroll')
    titleOnly[box] = !!element && (folded.has(box) || heightOf(element) <= smallest(element) + 2)
    // (A shrunk one keeps what it was.)
    if (!scroll || scroll.offsetParent === null) continue
    fits[box] = scroll.scrollHeight <= scroll.clientHeight + 1
  }
}
let watcher = null
function watchSizes() {
  watcher?.disconnect()
  watcher = new ResizeObserver(() => measure())
  for (const box of column.value?.querySelectorAll('.balancesBox') ?? []) watcher.observe(box)
  for (const scroll of column.value?.querySelectorAll('.balancesScroll') ?? []) {
    watcher.observe(scroll)
    for (const child of scroll.children) watcher.observe(child)
  }
  measure()
}
onMounted(() => nextTick(watchSizes))
onUpdated(() => nextTick(watchSizes))
onBeforeUnmount(() => watcher?.disconnect())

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

// The least room a box can be dragged to: just its title bar.
function smallest(box) {
  if (!box) return 0
  return Math.ceil(heightOf(box.querySelector('.balancesSectionTitle'))) + 2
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
// Budget, both ways); pulled down, Budget grows, from Credit and then from
// the bank accounts' box. None smaller
// than its title bar (see smallest).
function resize(part, start, change) {
  const budget = start.budget
  if (part === 'credit' && change > 0) {
    // Pulled up: Credit grows (up to all its lines), then the bank
    // accounts' box under it (up to all of its), Budget giving up the room
    // (down to its title); once neither can grow, it goes no further.
    const room = Math.max(0, budget - start.minBudget)
    const growCredit = Math.max(0, Math.min(change, start.maxCredit - start.credit, room))
    keep('credit', start.credit + growCredit)
    if (bottom.value) {
      const growBottom = Math.max(0, Math.min(change - growCredit, start.maxBottom - start.bottom, room - growCredit))
      keep('bottom', start.bottom + growBottom)
    }
    return
  }
  if (part === 'credit') {
    const height = Math.max(start.minCredit, Math.min(start.credit + budget - start.minBudget, start.maxCredit, start.credit + change))
    keep('credit', height)
    // Pulled down past the smallest Credit can be (its title): Budget gets
    // more from the bank accounts' box under it (down to its title too);
    // back up, it gets it back.
    if (bottom.value) {
      const beyond = Math.min(0, start.credit + change - start.minCredit)
      keep('bottom', Math.max(Math.min(start.minBottom, start.bottom), start.bottom + beyond))
    }
    return
  }
  // (What the boxes above can give up.)
  const spare = Math.max(0, credit.value ? start.credit - start.minCredit : 0) + Math.max(0, budget - start.minBudget)
  // (No taller than its boxes.)
  const content = largest(bottom.value)
  const height = Math.max(Math.min(start.minBottom, content), Math.min(start.bottom + spare, content, start.bottom + change))
  keep('bottom', height)
  // Credit gives up its room first (Budget takes what's left over).
  if (credit.value) keep('credit', Math.max(start.minCredit, Math.min(start.maxCredit, start.credit + start.bottom - height)))
}

// The least room Bank Accounts can have: its title bar too.
const smallestBottom = () => smallest(bottom.value)

// The most room Credit (or Bank Accounts) can have: all its lines in sight, and no more.
function largest(box) {
  const scroll = box?.querySelector('.balancesScroll')
  if (!scroll) return Infinity
  // (Its title, its lines and anything else in it, each as tall as it is
  // when all in sight: measured part by part, since a box squeezed down to
  // its title squeezes the parts too. Not the cog's menu, which floats.)
  let height = 0
  for (const part of box.children) {
    if (getComputedStyle(part).position === 'fixed') continue
    height += part === scroll ? scroll.scrollHeight : heightOf(part)
  }
  return Math.ceil(height) + 2
}

const sizes = () => ({
  budget: heightOf(column.value.querySelector('.balancesBudget')),
  credit: heightOf(credit.value),
  bottom: heightOf(bottom.value),
  minBudget: smallest(column.value.querySelector('.balancesBudget')),
  minCredit: smallest(credit.value),
  maxCredit: largest(credit.value),
  minBottom: smallestBottom(),
  maxBottom: largest(bottom.value),
})

const dragging = ref(null)
function startDrag(event, part) {
  event.preventDefault()
  expanded.value = null
  grownBefore = null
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
  expanded.value = null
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

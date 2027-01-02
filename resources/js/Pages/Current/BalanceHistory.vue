<template>
  <div class="balanceHistory">
    <!-- Every change of the balance, newest first: when, how much it
         changed, its description (explanation), the balance it came to and who. An explanation can be
         typed in later (an empty box until then); one the app made, e.g.
         "Ticked Pay received", shows greyed out under it. -->
    <!-- At the top (in place of the headings): a line to type a change in
         (not on a read-only account). Its day: today, or clicked, one
         before. + or − at the left of the $: up or down (typing a number
         picks +, a - picks −; − picked first puts the - in the box; pressed,
         it switches). A description if wanted, and By: the person signed
         in, or another name typed. Enter or the + at the end adds it. -->
    <template v-if="addUrl && !readonly && !failed">
      <!-- (In the same columns as the changes under it: the day, the
           change, the description (and From) under theirs, By under who,
           the + at the end; its right edge where theirs is, beside their
           scroll bar.) -->
      <div class="balanceHistoryRow balanceHistoryAdd" :style="gutter ? { paddingRight: gutter + 'px' } : null" @keydown.enter.prevent.stop="add">
        <div class="balanceHistoryDate changeable balanceAddDate" :title="'Click to change the date'">
          {{ niceDate(newChange.date) }}
          <!-- (Cleared with the calendar's Clear: today again, as a change
               needs a day.) -->
          <input v-model="newChange.date" type="date" :max="today()" aria-label="Date" @change="event => { if (!event.target.value) { newChange.date = today(); event.target.value = newChange.date } }" />
        </div>
        <div class="balanceAddChange">
          <!-- (+ on top of −.) -->
          <span class="balanceAddSigns">
            <button type="button" class="balanceAddSign" :class="{ chosen: sign === '+' }" :aria-pressed="sign === '+'" title="Up" aria-label="Up (+)" @click="choose('+')">+</button>
            <button type="button" class="balanceAddSign" :class="{ chosen: sign === '-' }" :aria-pressed="sign === '-'" title="Down" aria-label="Down (−)" @click="choose('-')">−</button>
          </span>
          <span class="balanceAddDollar">$</span>
          <input ref="changeBox" v-model="newChange.change" type="text" inputmode="decimal" class="balanceAddAmount" aria-label="Change" @input="tidyChange" />
        </div>
        <div class="balanceAddMiddle">
        <input v-model="newChange.note" type="text" class="balanceAddNote" placeholder="description (optional)" aria-label="Description (optional)" />
        <!-- A budget's expense (−): the bank or credit account it was paid
             from, if any; added, it comes off that account too (onto what's
             owing, for a credit account), lit up on the right. (The + after
             it.) -->
        <label v-if="kind === 'budget' && payingAccounts.length" class="balanceAddFrom">
          <select v-model="newChange.from" :disabled="sign === '+'" :title="sign === '+' ? 'Only for an expense (−)' : 'The account it was paid from'" aria-label="From account">
            <option value="">Paid from</option>
            <option v-for="account in payingAccounts" :key="account.id" :value="account.id">{{ account.description }}</option>
          </select>
        </label>
        </div>
        <!-- (Clicked into: the name all selected, so typing replaces it. No
             list from the browser of names and email addresses it keeps.) -->
        <input v-model="newChange.by" type="text" class="balanceAddBy" title="Added by" aria-label="Added by" name="balance-change-entered-by" autocomplete="off" data-lpignore="true" data-1p-ignore @focus="selectAll" @mouseup="keepSelected" />
        <button type="button" class="addPlanBalanceSave balanceAddSave" title="Add this change" aria-label="Add this change" :disabled="adding" @click="add">+</button>
      </div>
      <div v-if="addError" class="error balanceAddError">{{ addError }}</div>
    </template>
    <p v-if="loading && !entries.length" class="balanceHistoryEmpty">Loading...</p>
    <p v-else-if="failed" class="balanceHistoryEmpty">The history couldn't be loaded.</p>
    <p v-else-if="!shownEntries.length" class="balanceHistoryEmpty">No changes yet.</p>
    <template v-else>
      <div v-if="!addUrl || readonly" class="balanceHistoryRow balanceHistoryHeading">
        <div>Date</div>
        <div>Change</div>
        <div>Description</div>
        <div>Balance</div>
        <div>By</div>
      </div>
      <!-- (Five of them in sight to start; more: a scrollbar, and the bar
           under it dragged down for more.) -->
      <div ref="list" class="balanceHistoryList" :style="listHeight ? { maxHeight: listHeight + 'px' } : null">
      <div v-for="entry in shownEntries" :key="entry.id" class="balanceHistoryRow">
        <!-- Clicked: a calendar to move it to another day (one from
             reconciling an expense takes the rest of that expense with it).
             Not the first, where the balance started. -->
        <div
          class="balanceHistoryDate"
          :class="{ changeable: canMove(entry) }"
          :title="[niceDate(entry.date) + (entry.time ? `, ${entry.time}` : ''), canMove(entry) ? (entry.receipt ? 'Click to change the date (the rest of this reconciled expense moves with it)' : 'Click to change the date') : ''].filter(Boolean).join(' · ')"
        >
          {{ niceDate(entry.date) }}
          <input
            v-if="canMove(entry)"
            type="date"
            :value="entry.date"
            :max="today()"
            @change="saveDate(entry, $event.target.value)"
          />
        </div>
        <DollarAmount :class="{ up: entry.change > 0, down: entry.change < 0 }" :amount="entry.change" plus />
        <div class="balanceHistoryNote">
          <!-- (A weekly budget applied, or a reconciled expense, has no box
               for one, unless it has one already.) -->
          <input
            v-if="(entry.source !== 'Weekly budget applied' && !entry.receipt_id) || entry.note"
            v-model="notes[entry.id]"
            type="text"
            class="notesBox"
            :class="{ notesEmpty: !notes[entry.id] }"
            :readonly="readonly"
            :title="readonly ? null : 'Add or change the description'"
            @change="saveNote(entry)"
            @keydown.enter.prevent="$event.target.blur()"
          />
          <span v-if="entry.source" class="balanceHistorySource" :title="sourceOf(entry)">{{ sourceOf(entry) }}</span>
        </div>
        <DollarAmount :amount="entry.amount" />
        <div class="balanceHistoryWho" :title="entry.user || null">{{ entry.user || '' }}</div>
        <!-- A description typed where there wasn't one: Done at the row's
             end, to save it (as Enter or clicking away do). (Pressed
             without the box losing its place first, so it's saved once.) -->
        <button
          v-if="typingNew(entry)"
          type="button"
          class="balanceNoteDone"
          @mousedown.prevent
          @click="saveNote(entry); $event.target.closest('.balanceHistoryRow')?.querySelector('.notesBox')?.blur()"
        >Done</button>
        <!-- Otherwise ←: the change in Reconcile Expense, at the left (a
             reconciled expense in its form, to see and change it; any other,
             its details); lit up while it's the one there. -->
        <button
          v-else
          type="button"
          class="balanceShow"
          :class="{ showing: isShowing(entry) }"
          :title="entry.receipt_id ? 'Show this expense in Reconcile Expense' : 'Show this change in Reconcile Expense'"
          :aria-label="entry.receipt_id ? 'Show this expense in Reconcile Expense' : 'Show this change in Reconcile Expense'"
          @click="show(entry)"
        >&#8592;</button>
      </div>
      </div>
      <!-- Under the list: a bar to drag down for more changes in sight (up
           for fewer; or the arrow keys), kept for every line on this
           computer. -->
      <div
        v-if="shownEntries.length > 1"
        class="balanceHistoryGrip"
        :class="{ dragging: draggingList }"
        role="separator"
        aria-orientation="horizontal"
        aria-label="Drag down to show more changes, up for fewer"
        title="Drag down to show more changes"
        tabindex="0"
        @pointerdown.stop="startListDrag"
        @mousedown.stop
        @touchstart.stop
        @keydown.down.prevent="nudgeRows(1)"
        @keydown.up.prevent="nudgeRows(-1)"
      ><span class="balanceHistoryGripLine"></span></div>
    </template>
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { investigate, reconcileRequest, showChange } from '../../sidePanel.js'
import { shortDate } from '../../shortDate.js'
import { showJustChanged } from './justChanged.js'

const props = defineProps({
  // Where the history comes from, e.g. /budgetbalance/12/history.
  url: String,
  // Its latest entries, sent with the page (HomeController): shown straight
  // away, until the whole list has come.
  preview: { type: Array, default: null },
  // Where an entry's explanation is saved: "budget" or "account" (see
  // BalanceNoteController).
  kind: String,
  // The line's name, e.g. Gas or Visa (for a change shown in Reconcile
  // Expense).
  line: { type: String, default: '' },
  // Changed when the balance was saved, so the list is fetched again.
  refresh: Number,
  // (Not the ones that changed nothing, e.g. where a balance started, at 0.)
  hideUnchanged: Boolean,
  // Where a change typed into the line at the top is sent, e.g.
  // /balancechange/budget/12 (none: no such line).
  addUrl: { type: String, default: null },
})

// What the app did, e.g. "Child benefit (Dec 20, 2026) received" (without
// "Ticked" in front).
const sourceOf = entry => String(entry.source ?? '').replace(/^Ticked /, '')

const readonly = computed(() => !!usePage().props.activeAccount?.readonly)

const entries = ref(props.preview ? [...props.preview] : [])
const shownEntries = computed(() => props.hideUnchanged
  ? entries.value.filter(entry => entry.change ? true : entry.change === null && entry.amount !== 0)
  : entries.value)
const notes = reactive(Object.fromEntries(entries.value.map(entry => [entry.id, entry.note ?? ''])))
const loading = ref(false)
const failed = ref(false)

async function load() {
  loading.value = true
  failed.value = false
  try {
    const { data } = await window.axios.get(props.url)
    entries.value = data
    for (const entry of data) notes[entry.id] = entry.note ?? ''
  } catch {
    failed.value = true
  } finally {
    loading.value = false
  }
}
onMounted(load)
watch(() => [props.url, props.refresh], load)
// (A change edited in Reconcile Expense: fetched again.)
watch(() => reconcileRequest.balanceEdits, load)

// ---- A change typed in at the top ----
const myName = () => usePage().props.user?.name ?? ''
// (The click that focused it would otherwise put the cursor in as the
// mouse button comes up: that once, it doesn't. Clicked again, it does.)
let justFocused = false
const selectAll = event => { event.target.select(); justFocused = true }
const keepSelected = event => { if (justFocused) event.preventDefault(); justFocused = false }
const newChange = reactive({ date: today(), change: '', note: '', by: myName(), from: '' })
// (As Reconcile Expense lists them: the most used first.)
const payingAccounts = computed(() => [...(usePage().props.debitCreditAccounts ?? [])]
  .sort((a, b) => (b.uses ?? 0) - (a.uses ?? 0) || a.id - b.id))
// + or − picked before anything's typed (after: what's typed says).
const chosenSign = ref(null)
const sign = computed(() => {
  const typed = newChange.change.trim()
  if (typed.startsWith('-')) return '-'
  if (typed) return '+'
  return chosenSign.value
})
const changeBox = ref(null)
// Just a number: digits, one point, a - only at the front (a + typed
// there picks +).
function tidyChange() {
  let typed = newChange.change
  if (typed.startsWith('+')) {
    chosenSign.value = '+'
    typed = typed.slice(1)
  }
  const negative = typed.startsWith('-')
  let rest = typed.replace(/[^\d.]/g, '')
  const point = rest.indexOf('.')
  if (point !== -1) rest = rest.slice(0, point + 1) + rest.slice(point + 1).replace(/\./g, '')
  newChange.change = (negative ? '-' : '') + rest
  if (negative) chosenSign.value = '-'
}
function choose(which) {
  chosenSign.value = which
  const typed = newChange.change.trim()
  newChange.change = which === '-'
    ? (typed.startsWith('-') ? typed : '-' + typed)
    : typed.replace(/^-/, '')
  changeBox.value?.focus()
}
const adding = ref(false)
const addError = ref('')
function add() {
  if (adding.value) return
  const amount = Number(newChange.change)
  if (!newChange.change.replace('-', '') || Number.isNaN(amount)) return (addError.value = 'Enter how much it changed.')
  if (amount === 0) return (addError.value = 'The change cannot be 0.')
  addError.value = ''
  adding.value = true
  const from = props.kind === 'budget' && amount < 0 && newChange.from !== '' ? newChange.from : null
  router.post(props.addUrl, { change: amount, date: newChange.date, note: newChange.note, by: newChange.by, from_account: from }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      Object.assign(newChange, { date: today(), change: '', note: '', by: myName(), from: '' })
      // (The account it came off: shown, and lit up for a moment.)
      if (from !== null) showJustChanged({ accounts: [from] })
      chosenSign.value = null
      load()
    },
    onError: errors => { addError.value = Object.values(errors)[0] ?? 'It couldn\'t be added.' },
    onFinish: () => { adding.value = false },
  })
}

// A description being typed in a box that had none (not saved yet).
const typingNew = entry => !readonly.value && !entry.note && (notes[entry.id] ?? '') !== ''

function saveNote(entry) {
  if (readonly.value || (notes[entry.id] ?? '') === (entry.note ?? '')) return
  // (Taken as saved straight away, so Done goes at once; back as it was
  // if it couldn't be.)
  const before = entry.note
  entry.note = notes[entry.id]
  router.put(`/balancenote/${props.kind}/${entry.id}`, { note: notes[entry.id] }, {
    preserveScroll: true,
    preserveState: true,
    onError: () => { entry.note = before },
  })
}

const canMove = entry => !readonly.value && entry.change !== null

// The computer's own day (not UTC's): no later than today.
function today() {
  const now = new Date()
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`
}

function saveDate(entry, date) {
  if (!date || date === entry.date || date > today()) return
  router.put(`/balancedate/${props.kind}/${entry.id}`, { date }, {
    preserveScroll: true,
    preserveState: true,
    onFinish: load,
  })
}

// e.g. "+4.00", "-20.00" (the first entry: nothing).

// e.g. "Dec 27, 2026"
// e.g. "Sat Dec 12" (the year only if it isn't this year).
const niceDate = date => date ? shortDate(new Date(`${date}T00:00:00`)) : ''

// ←: a reconciled expense into Reconcile Expense's form; any other change,
// its details there.
const changeKey = entry => `${props.kind}:${entry.id}`
const isShowing = entry => entry.receipt_id
  ? reconcileRequest.showing === entry.receipt_id
  : reconcileRequest.showingChange === changeKey(entry)
function show(entry) {
  if (entry.receipt_id) return investigate(entry.receipt_id)
  showChange({
    key: changeKey(entry),
    kind: props.kind,
    id: entry.id,
    section: props.kind === 'account' ? 'Credit' : 'Budget',
    line: props.line,
    date: niceDate(entry.date),
    isoDate: entry.date,
    time: entry.time,
    change: entry.change,
    previous: entry.change === null ? null : Math.round((entry.amount - entry.change) * 100) / 100,
    amount: entry.amount,
    note: notes[entry.id] || entry.note || '',
    what: sourceOf(entry),
    user: entry.user,
  })
}

// The list as tall as its first five changes to start, or as many as the
// bar under it was dragged to (kept on this computer); more scroll in it.
// None set when they're all in sight.
const ROWS_KEPT = 'balanceHistoryRows'
const shownRows = ref(Number(localStorage.getItem(ROWS_KEPT)) || 5)
const list = ref(null)
const listHeight = ref(null)
// (And how wide its scroll bar is, the entry line's right edge kept that
// far in to match: none, e.g. with the Mac's scroll bars.)
const gutter = ref(0)
// (How tall that many rows are, from the top of the first.)
const heightFor = count => {
  const rows = list.value?.children
  const last = rows[Math.min(count, rows.length) - 1]
  return Math.ceil(last.offsetTop + last.offsetHeight - rows[0].offsetTop)
}
async function fitList() {
  await nextTick()
  const rows = list.value?.children
  if (!rows?.length || rows.length <= shownRows.value) listHeight.value = null
  else listHeight.value = heightFor(shownRows.value)
  await nextTick()
  gutter.value = list.value ? list.value.offsetWidth - list.value.clientWidth : 0
}
watch(() => shownEntries.value.length, fitList, { immediate: true })
watch(shownRows, fitList)

// Dragged: as tall as the pointer goes (from one change to all of them);
// let go, to the nearest whole change, and kept.
const draggingList = ref(false)
function startListDrag(event) {
  const rows = list.value?.children
  if (!rows?.length) return
  event.preventDefault()
  draggingList.value = true
  const startY = event.clientY
  const startHeight = list.value.offsetHeight
  const most = heightFor(rows.length)
  const least = heightFor(1)
  const move = e => { listHeight.value = Math.round(Math.max(least, Math.min(most, startHeight + e.clientY - startY))) }
  const stop = () => {
    draggingList.value = false
    window.removeEventListener('pointermove', move)
    window.removeEventListener('pointerup', stop)
    window.removeEventListener('pointercancel', stop)
    // (The number of whole changes nearest what it was dragged to.)
    const height = listHeight.value ?? most
    let count = 1
    for (let i = 1; i <= rows.length; i++) {
      if (Math.abs(heightFor(i) - height) < Math.abs(heightFor(count) - height)) count = i
    }
    setRows(count)
    fitList()
  }
  window.addEventListener('pointermove', move)
  window.addEventListener('pointerup', stop)
  window.addEventListener('pointercancel', stop)
}
function setRows(count) {
  shownRows.value = Math.max(1, count)
  localStorage.setItem(ROWS_KEPT, String(shownRows.value))
}
// (The arrow keys: a change at a time.)
function nudgeRows(by) {
  const total = list.value?.children.length ?? 0
  setRows(Math.min(Math.max(total, 1), Math.min(shownRows.value, total) + by))
}
</script>

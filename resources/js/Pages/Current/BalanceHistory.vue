<template>
  <div class="balanceHistory">
    <!-- Every change of the balance, newest first: when, how much it
         changed, its description (explanation), the balance it came to and who. An explanation can be
         typed in later (an empty box until then); one the app made, e.g.
         "Ticked Pay received", shows greyed out under it. -->
    <p v-if="loading && !entries.length" class="balanceHistoryEmpty">Loading...</p>
    <p v-else-if="failed" class="balanceHistoryEmpty">The history couldn't be loaded.</p>
    <p v-else-if="!shownEntries.length" class="balanceHistoryEmpty">No changes yet.</p>
    <template v-else>
      <div class="balanceHistoryRow balanceHistoryHeading">
        <div>Date</div>
        <div>Change</div>
        <div>Description</div>
        <div>Balance</div>
        <div>By</div>
      </div>
      <!-- (Ten of them in sight; more: a scrollbar.) -->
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
            :title="readonly ? null : 'Add or change the explanation'"
            @change="saveNote(entry)"
            @keydown.enter.prevent="$event.target.blur()"
          />
          <span v-if="entry.source" class="balanceHistorySource" :title="sourceOf(entry)">{{ sourceOf(entry) }}</span>
          <!-- A reconciled expense: opens it in Reconcile Expense, to see it
               (and change it); just Showing while it's there. -->
          <span v-if="entry.receipt_id && reconcileRequest.showing === entry.receipt_id" class="balanceShowing">Showing</span>
          <button v-else-if="entry.receipt_id" type="button" class="balanceInvestigate" title="Open this expense in Reconcile Expense" @click="investigate(entry.receipt_id)">Show</button>
        </div>
        <DollarAmount :amount="entry.amount" />
        <div>{{ entry.user || '' }}</div>
      </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { investigate, reconcileRequest } from '../../sidePanel.js'
import { shortDate } from '../../shortDate.js'

const props = defineProps({
  // Where the history comes from, e.g. /budgetbalance/12/history.
  url: String,
  // Where an entry's explanation is saved: "budget" or "account" (see
  // BalanceNoteController).
  kind: String,
  // Changed when the balance was saved, so the list is fetched again.
  refresh: Number,
  // (Not the ones that changed nothing, e.g. where a balance started, at 0.)
  hideUnchanged: Boolean,
})

// What the app did, e.g. "Child benefit (Dec 20, 2026) received" (without
// "Ticked" in front).
const sourceOf = entry => String(entry.source ?? '').replace(/^Ticked /, '')

const readonly = computed(() => !!usePage().props.activeAccount?.readonly)

const entries = ref([])
const shownEntries = computed(() => props.hideUnchanged
  ? entries.value.filter(entry => entry.change ? true : entry.change === null && entry.amount !== 0)
  : entries.value)
const notes = reactive({})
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

function saveNote(entry) {
  if (readonly.value || (notes[entry.id] ?? '') === (entry.note ?? '')) return
  router.put(`/balancenote/${props.kind}/${entry.id}`, { note: notes[entry.id] }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => { entry.note = notes[entry.id] },
  })
}

const canMove = entry => !readonly.value && entry.change !== null

// The computer's own day (not UTC's): no later than today.
const today = () => {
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

// The list as tall as its first ten changes (more scroll in it); none set
// with ten or fewer.
const SHOWN = 10
const list = ref(null)
const listHeight = ref(null)
watch(() => shownEntries.value.length, async () => {
  await nextTick()
  const rows = list.value?.children
  if (!rows || rows.length <= SHOWN) return (listHeight.value = null)
  listHeight.value = Math.ceil(rows[SHOWN - 1].offsetTop + rows[SHOWN - 1].offsetHeight - rows[0].offsetTop)
}, { immediate: true })
</script>

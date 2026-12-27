<template>
  <div class="balanceHistory">
    <!-- Every change of the balance, newest first: when, how much it
         changed, the amount it came to, the explanation and who. An explanation can be
         typed in later (an empty box until then); one the app made, e.g.
         "Ticked Pay received", shows greyed out under it. -->
    <p v-if="loading && !entries.length" class="balanceHistoryEmpty">Loading...</p>
    <p v-else-if="failed" class="balanceHistoryEmpty">The history couldn't be loaded.</p>
    <p v-else-if="!entries.length" class="balanceHistoryEmpty">No changes yet.</p>
    <template v-else>
      <div class="balanceHistoryRow balanceHistoryHeading">
        <div>Date</div>
        <div>Change</div>
        <div>Amount</div>
        <div>Explanation</div>
        <div>By</div>
      </div>
      <div v-for="entry in entries" :key="entry.id" class="balanceHistoryRow">
        <div :title="entry.time ? `${niceDate(entry.date)}, ${entry.time}` : niceDate(entry.date)">{{ niceDate(entry.date) }}</div>
        <div :class="{ up: entry.change > 0, down: entry.change < 0 }">{{ change(entry.change) }}</div>
        <div>{{ money(entry.amount) }}</div>
        <div class="balanceHistoryNote">
          <input
            v-model="notes[entry.id]"
            type="text"
            class="notesBox"
            :class="{ notesEmpty: !notes[entry.id] }"
            :readonly="readonly"
            :title="readonly ? null : 'Add or change the explanation'"
            @change="saveNote(entry)"
            @keydown.enter.prevent="$event.target.blur()"
          />
          <span v-if="entry.source" class="balanceHistorySource">{{ entry.source }}</span>
        </div>
        <div>{{ entry.user || '' }}</div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { money } from '../../money.js'

const props = defineProps({
  // Where the history comes from, e.g. /budgetbalance/12/history.
  url: String,
  // Where an entry's explanation is saved: "budget" or "account" (see
  // BalanceNoteController).
  kind: String,
  // Changed when the balance was saved, so the list is fetched again.
  refresh: Number,
})

const readonly = computed(() => !!usePage().props.activeAccount?.readonly)

const entries = ref([])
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

// e.g. "+4.00", "-20.00" (the first entry: nothing).
const change = value => value === null || value === undefined ? '' : (value > 0 ? '+' : '') + money(value)

// e.g. "Dec 27, 2026"
const niceDate = date => date
  ? new Date(`${date}T00:00:00`).toLocaleDateString('en-CA', { month: 'short', day: 'numeric', year: 'numeric' })
  : ''
</script>

<template>
  <!-- The Change Log (in the column at the right, opened with the expand
       arrows on its tab): every change a user made to this account's
       Income, Bills, Budget, Accounts, Plan or Mortgage, newest first (the
       latest 500), a small card each. Changes the plan makes by itself aren't
       listed. With undoActionId: just what that one save changed. With
       highlight (across the page, with something showing in the column):
       those entries lit up. -->
  <div ref="root" class="changeLog">
    <select v-if="!undoActionId && !hideFilter && !item" v-model="section" class="changeLogShow" aria-label="Show">
      <option value="">{{ only ? 'Everything on this page' : 'Everything' }}</option>
      <option v-for="name in shownSections" :key="name" :value="name">{{ sectionLabel(name) }}</option>
    </select>

    <p v-if="!rows.length" class="historyEmpty">{{ (words.length || hasChoices) && logs.length ? 'No changes match.' : 'No changes yet.' }}</p>

    <div v-for="log in rows" :key="log.id" class="changeLogEntry" :class="{ changeLogLit: isLit(log) }">
      <div class="changeLogMeta">{{ when(log.at) }} · {{ log.user }}</div>
      <div class="changeLogWhat"><span class="changeLogSection">{{ sectionLabel(log.section) }}</span> {{ log.item }}</div>
      <div class="changeLogChange">
        <span v-if="log.action !== 'changed'" class="changeLogAction">{{ actionLabel[log.action] }}</span>
        <div v-for="(change, i) in log.changes" :key="i">
          <!-- Added (or re-added, or an add undone): just the value.
               Changed (or changed back): old → new. -->
          <template v-if="['added', 're-added', 'add-undone'].includes(log.action)">{{ fieldLabel(change.field) }}: {{ change.to || '(blank)' }}</template>
          <template v-else>
            {{ fieldLabel(change.field) }}: <span class="changeLogFrom">{{ change.from || '(blank)' }}</span>
            → {{ change.to || '(blank)' }}
          </template>
        </div>
      </div>
      <!-- The person's own change that can still be put back (with all the
           same save did); not on a read-only account. -->
      <div v-if="(log.undo === 'can' && !readonly) || log.undo === 'done'" class="changeLogUndo">
        <button
          v-if="log.undo === 'can' && !readonly"
          type="button"
          class="changeLogUndoButton"
          title="Put back everything this change did"
          @click="undoChange(log.undoActionId)"
        >Undo</button>
        <span v-else class="changeLogUndone">Undone</span>
      </div>
    </div>
  </div>
</template>

<script>
// The sections of the Accounts, Income & Expenses and Budget tabs (the Plan's are
// on the Current tab).
export const DATA_SECTIONS = {
  accounts: ['Accounts', 'Mortgage'],
  cashflow: ['Income', 'Bills'],
  budget: ['Budget'],
}

// Saved as 'Accounts'; the tab is now called Bank Accounts.
export const sectionLabel = name => name === 'Accounts' ? 'Bank Accounts' : name
// (A field's name as it is now, for changes made before it was renamed.)
const RENAMED = { 'Value of home': 'Net sale price', Explanation: 'Description' }
export const fieldLabel = name => RENAMED[name] ?? name

// What happened. (Changed: shown without a word, just old → new. The last
// four: a change put back with Undo.)
export const actionLabel = {
  added: 'Added',
  removed: 'Removed',
  rerun: 'Rerun plan',
  're-added': 'Re-added (undo selected)',
  'changed-back': 'Changed back (undo selected)',
  'add-undone': 'Removed (undo selected)',
  'rerun-undone': 'Rerun undone (undo selected)',
  undone: 'Undone',
}

// Whether an entry is one the Change Log tab's dropdowns pick (each one
// left blank: any).
export const matchesChoices = (log, choices) => !choices || (
  (!choices.section || log.section === choices.section) &&
  (!choices.item || log.item === choices.item) &&
  (!choices.user || log.user === choices.user) &&
  (!choices.action || log.action === choices.action) &&
  (!choices.field || (log.changes ?? []).some(change => fieldLabel(change.field) === choices.field))
)
</script>

<script setup>
import { shortDate } from '../shortDate.js'
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { undoChange } from '../undo.js'

const readonly = computed(() => !!usePage().props.activeAccount?.readonly)

const sections = ['Income', 'Bills', 'Budget', 'Accounts', 'Plan', 'Mortgage']
const section = ref('')

// (Given: only the changes one save made, e.g. a reconciled expense.)
const props = defineProps({
  undoActionId: { type: Number, default: null },
  // (Across the page: no Show box, everything listed.)
  hideFilter: Boolean,
  // Entries to light up: one line's ({ section, item }) or one save's
  // ({ undoActionId }).
  highlight: { type: Object, default: null },
  // Only these sections (one tab's: DATA_SECTIONS).
  only: { type: Array, default: null },
  // Only one item's ({ section, item }: its arrow on the Data tab).
  item: { type: Object, default: null },
  // Words to look for, split by commas (e.g. "budget, groceries"): only the
  // entries with every one of them in them, anywhere (case ignored).
  filter: { type: String, default: '' },
  // What the Change Log tab's dropdowns pick ({ section, item, user, action,
  // field }, each blank for any).
  choices: { type: Object, default: null },
})

const shownSections = computed(() => props.only ? sections.filter(name => props.only.includes(name)) : sections)

const logs = computed(() => (usePage().props.changeLogs ?? [])
  .filter(log => !props.undoActionId || log.undoActionId === props.undoActionId)
  .filter(log => !props.only || props.only.includes(log.section))
  .filter(log => !props.item || (log.section === props.item.section && log.item === props.item.item)))
const words = computed(() => props.filter.toLowerCase().split(',').map(word => word.trim()).filter(Boolean))
// (All of an entry's text, as shown.)
const textOf = log => [
  when(log.at), log.user, sectionLabel(log.section), log.section, log.item, actionLabel[log.action] ?? log.action,
  ...(log.changes ?? []).flatMap(change => [fieldLabel(change.field), change.from, change.to]),
].filter(part => part != null).join(' ').toLowerCase()
const rows = computed(() => logs.value
  .filter(log => props.hideFilter || !section.value || log.section === section.value)
  .filter(log => !words.value.length || words.value.every(word => textOf(log).includes(word)))
  .filter(log => matchesChoices(log, props.choices)))

const hasChoices = computed(() => !!props.choices && Object.values(props.choices).some(Boolean))

const isLit = log => !!props.highlight && (props.highlight.undoActionId
  ? log.undoActionId === props.highlight.undoActionId
  : log.section === props.highlight.section && log.item === props.highlight.item)

// (The first one lit up brought into view.)
const root = ref(null)
async function showLit() {
  if (!props.highlight) return
  await nextTick()
  root.value?.querySelector('.changeLogLit')?.scrollIntoView({ block: 'nearest' })
}
watch(() => props.highlight, showLit)
onMounted(showLit)


// In this computer's time zone, e.g. "Dec 20, 3:45 PM" (with the year if
// it isn't this year's).
function when(iso) {
  if (!iso) return ''
  // e.g. "Sat Dec 12, 6:42 PM" (the year only if it isn't this year).
  const date = new Date(iso)
  return `${shortDate(date)}, ${date.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' })}`
}
</script>

<style scoped>
.changeLog {
  font-size: 0.85vw;
}

.changeLogShow {
  width: 100%;
  margin-bottom: 1vh;
}

/* A card for each change. */
.changeLogEntry {
  padding: 0.8vh 0.5vw;
  margin-bottom: 0.8vh;
  border: 1px solid var(--theme-dce8d2);
  border-radius: 0.4vw;
  overflow-wrap: anywhere;
}

/* What was showing in the column (see highlight). */
.changeLogLit {
  background-color: #FFF59D;
  border-color: #E6D86A;
}

.changeLogMeta {
  color: var(--theme-8baa6e);
  font-size: 0.9em;
}

.changeLogWhat {
  margin: 0.3vh 0;
}

.changeLogSection {
  font-weight: bold;
  color: var(--theme-900);
}

.changeLogUndo {
  margin-top: 0.5vh;
}

.changeLogUndoButton {
  padding: 0.2vh 0.7vw;
  color: var(--theme-800);
  background-color: #ffffff;
  border: 0.1vw solid var(--theme-800);
  border-radius: 0.3vw;
  cursor: pointer;
}

.changeLogUndoButton:hover {
  background-color: var(--theme-100);
}

.changeLogUndone {
  color: var(--theme-8baa6e);
  font-style: italic;
}

.changeLogAction {
  font-weight: bold;
  color: var(--theme-800);
}

.changeLogFrom {
  color: var(--theme-8baa6e);
  text-decoration: line-through;
}
</style>

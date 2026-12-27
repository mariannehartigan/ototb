<template>
  <!-- Every change a user made to this account's Income, Bills, Budget,
       Accounts, Plan or Mortgage, newest first (the latest 500). Changes the
       plan makes by itself aren't listed. -->
  <div class="incomePage">
    <h2 class="addIncomeTitle">Change Log</h2>

    <div class="historyPickers">
      <div class="historyPicker">
        <label class="addIncomeLabel">Show</label>
        <select v-model="section">
          <option value="">Everything</option>
          <option v-for="name in sections" :key="name" :value="name">{{ sectionLabel(name) }}</option>
        </select>
      </div>
    </div>

    <p v-if="!rows.length" class="historyEmpty">No changes yet.</p>

    <template v-else>
      <div class="changeLogRow upcomingIncomeHeading">
        <div>Date and time</div>
        <div>User</div>
        <div>Section</div>
        <div>Item</div>
        <div>Change</div>
        <div></div>
      </div>

      <div v-for="log in rows" :key="log.id" class="changeLogRow incomeTableRow">
        <div>{{ when(log.at) }}</div>
        <div>{{ log.user }}</div>
        <div>{{ sectionLabel(log.section) }}</div>
        <div>{{ log.item }}</div>
        <div class="changeLogChange">
          <span v-if="log.action !== 'changed'" class="changeLogAction">{{ actionLabel[log.action] }}</span>
          <div v-for="(change, i) in log.changes" :key="i">
            <!-- Added (or re-added, or an add undone): just the value.
                 Changed (or changed back): old → new. -->
            <template v-if="['added', 're-added', 'add-undone'].includes(log.action)">{{ change.field }}: {{ change.to || '(blank)' }}</template>
            <template v-else>
              {{ change.field }}: <span class="changeLogFrom">{{ change.from || '(blank)' }}</span>
              → {{ change.to || '(blank)' }}
            </template>
          </div>
        </div>
        <!-- The person's own change that can still be put back (with all
             the same save did); not on a read-only account. -->
        <div class="changeLogUndo">
          <button
            v-if="log.undo === 'can' && !readonly"
            type="button"
            class="changeLogUndoButton"
            title="Put back everything this change did"
            @click="undoChange(log.undoActionId)"
          >Undo</button>
          <span v-else-if="log.undo === 'done'" class="changeLogUndone">Undone</span>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { undoChange } from '../undo.js'

const readonly = computed(() => !!usePage().props.activeAccount?.readonly)

const sections = ['Income', 'Bills', 'Budget', 'Accounts', 'Plan', 'Mortgage']
const section = ref('')
// Saved as 'Accounts'; the tab is now called Bank Accounts.
const sectionLabel = name => name === 'Accounts' ? 'Bank Accounts' : name

const logs = computed(() => usePage().props.changeLogs ?? [])
const rows = computed(() => logs.value.filter(log => !section.value || log.section === section.value))

// (The last four: a change put back with Undo.)
const actionLabel = {
  added: 'Added',
  removed: 'Removed',
  rerun: 'Rerun plan',
  're-added': 'Re-added (undo selected)',
  'changed-back': 'Changed back (undo selected)',
  'add-undone': 'Removed (undo selected)',
  'rerun-undone': 'Rerun undone (undo selected)',
  undone: 'Undone',
}

// In this computer's time zone, e.g. "Dec 20, 2026, 3:45 PM".
function when(iso) {
  if (!iso) return ''
  return new Date(iso).toLocaleString(undefined, {
    month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit',
  })
}
</script>

<style scoped>
.changeLogRow {
  display: grid;
  grid-template-columns:
    10vw    /* Date and time */
    8vw     /* User */
    6vw     /* Section */
    12vw    /* Item */
    24vw    /* Change */
    5vw;    /* Undo */
  column-gap: 1vw;
}

/* Plain text (not inputs), so indent it like the headings. */
.changeLogRow.incomeTableRow > div {
  padding-left: calc(0.4vw + 1px);
}

.changeLogUndoButton {
  padding: 0.2vh 0.7vw;
  color: #558B2F;
  background-color: #ffffff;
  border: 0.1vw solid #558B2F;
  border-radius: 0.3vw;
  cursor: pointer;
}

.changeLogUndoButton:hover {
  background-color: #DCEDC8;
}

.changeLogUndone {
  color: #8BAA6E;
  font-style: italic;
}

.changeLogAction {
  font-weight: bold;
  color: #558B2F;
}

.changeLogFrom {
  color: #8BAA6E;
  text-decoration: line-through;
}
</style>

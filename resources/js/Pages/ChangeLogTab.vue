<template>
  <!-- The Change Log tab (after History): every change made to this
       account, newest first, with dropdowns to narrow it down: which
       section, which item in it, who, what happened, which field. Each
       offers only what the entries picked by the others have (with how
       many); Clear puts them all back to any. -->
  <div class="incomePage historyPage changeLogPage">
    <h2 class="addIncomeTitle">Change Log</h2>

    <!-- e.g. "Weekly Budget December 30th was applied", with × to close it. -->
    <BudgetAppliedNotice />

    <div class="changeLogFilter">
      <label v-for="menu in menus" :key="menu.key" class="changeLogFilterPick">
        <span class="changeLogFilterName">{{ menu.name }}</span>
        <select v-model="choices[menu.key]" class="changeLogFilterBox" :class="{ chosen: choices[menu.key] }">
          <option value="">{{ menu.any }}</option>
          <option v-for="option in menu.options" :key="option.value" :value="option.value">{{ option.label }} ({{ option.count }})</option>
        </select>
      </label>
      <button v-if="anyChosen" type="button" class="changeLogFilterClear" @click="clear">Clear</button>
    </div>

    <ChangeLog hide-filter :choices="choices" />
  </div>
</template>

<script setup>
import { computed, reactive, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import ChangeLog, { actionLabel, fieldLabel, matchesChoices, sectionLabel } from './ChangeLog.vue'
import BudgetAppliedNotice from './Components/BudgetAppliedNotice.vue'

const choices = reactive({ section: '', item: '', user: '', action: '', field: '' })
const anyChosen = computed(() => Object.values(choices).some(Boolean))
const clear = () => { for (const key of Object.keys(choices)) choices[key] = '' }

// (Changed has no word of its own in the list: old → new.)
const actionName = action => action === 'changed' ? 'Changed' : (actionLabel[action] ?? action)

const MENUS = [
  { key: 'section', name: 'Section', any: 'All sections', values: log => [log.section], label: sectionLabel, sorted: false },
  { key: 'item', name: 'Item', any: 'All items', values: log => [log.item], label: item => item },
  { key: 'user', name: 'Who', any: 'Anyone', values: log => [log.user], label: user => user },
  { key: 'action', name: 'What happened', any: 'Anything', values: log => [log.action], label: actionName },
  { key: 'field', name: 'Field', any: 'Any field', values: log => [...new Set((log.changes ?? []).map(change => fieldLabel(change.field)))], label: field => field },
]
const SECTION_ORDER = ['Income', 'Bills', 'Budget', 'Accounts', 'Mortgage', 'Plan']

const logs = computed(() => usePage().props.changeLogs ?? [])

// Each dropdown's choices: what's in the entries the other dropdowns pick,
// with how many of them have it.
const menus = computed(() => MENUS.map(menu => {
  const others = { ...choices, [menu.key]: '' }
  const counts = new Map()
  for (const log of logs.value) {
    if (!matchesChoices(log, others)) continue
    for (const value of menu.values(log)) {
      if (value == null || value === '') continue
      counts.set(value, (counts.get(value) ?? 0) + 1)
    }
  }
  const options = [...counts].map(([value, count]) => ({ value, count, label: menu.label(value) }))
  if (menu.key === 'section') options.sort((a, b) => SECTION_ORDER.indexOf(a.value) - SECTION_ORDER.indexOf(b.value))
  else options.sort((a, b) => String(a.label).localeCompare(String(b.label)))
  return { ...menu, options }
}))

// (A choice no longer there, e.g. an item from another section after the
// section changed: back to any.)
watch(menus, list => {
  for (const menu of list) {
    if (choices[menu.key] && !menu.options.some(option => option.value === choices[menu.key])) choices[menu.key] = ''
  }
})
</script>

<style scoped>
.changeLogFilter {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: 0.6vh 1vw;
  margin-bottom: 1.5vh;
}

.changeLogFilterPick {
  display: flex;
  flex-direction: column;
  gap: 0.3vh;
}

.changeLogFilterName {
  display: block;
  color: var(--theme-800);
  font-size: 0.85vw;
}

.changeLogFilterBox {
  min-width: 9vw;
  max-width: 16vw;
  padding: 0.5vh 1.6vw 0.5vh 0.5vw;
  cursor: pointer;
  /* (A little down arrow at the right, so it reads as a dropdown.) */
  appearance: none;
  background-image: linear-gradient(45deg, transparent 50%, var(--theme-700) 50%), linear-gradient(135deg, var(--theme-700) 50%, transparent 50%);
  background-position: calc(100% - 0.85vw) 55%, calc(100% - 0.55vw) 55%;
  background-size: 0.3vw 0.3vw, 0.3vw 0.3vw;
  background-repeat: no-repeat;
  font-size: 0.9vw;
  background-color: #ffffff;
  border: 1px solid var(--theme-200);
  border-radius: 0.3vw;
}

.changeLogFilterBox.chosen {
  border-color: var(--theme-700);
  background-color: var(--theme-50);
}

.changeLogFilterClear {
  padding: 0.5vh 0.9vw;
  font-size: 0.9vw;
  color: var(--theme-800);
  border: 1px solid var(--theme-200);
  border-radius: 0.3vw;
  background-color: #ffffff;
}

.changeLogFilterClear:hover {
  background-color: var(--theme-50);
}
</style>

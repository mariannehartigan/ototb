<template>
  <!-- The whole Change Log across the page, opened with the Change Log tab
       (see Home.vue), with what's open on the page lit up: a line's changes
       (its arrow, on the Current, Accounts, Income & Expenses or Budget tab, opens
       them under the line) or what a reconciled expense changed. On
       Accounts, Income & Expenses or Budget: just that tab's changes. -->
  <template v-if="sidePanel.expanded">
    <!-- At the top: e.g. "Weekly Budget December 30th was applied", with ×
         to close it. -->
    <BudgetAppliedNotice />
    <ChangeLog hide-filter :highlight="highlight" :only="DATA_SECTIONS[sidePanel.page] ?? null" />
  </template>
</template>

<script setup>
import { computed } from 'vue'
import { sidePanel } from '../../sidePanel.js'
import ChangeLog, { DATA_SECTIONS } from '../ChangeLog.vue'
import BudgetAppliedNotice from './BudgetAppliedNotice.vue'

// What's lit up: a balance's changes (its Budget or Bank Accounts entries),
// an Accounts, Income & Expenses or Budget item's, or what a reconciled expense changed (that save's).
const highlight = computed(() => {
  const showing = sidePanel.view
  if (!showing) return null
  if (showing.kind === 'changes') return { undoActionId: showing.undoActionId }
  if (showing.kind === 'log') return { section: showing.section, item: showing.item }
  return { section: showing.historyKind === 'account' ? 'Accounts' : 'Budget', item: showing.title }
})
</script>

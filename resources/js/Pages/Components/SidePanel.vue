<template>
  <!-- The column at the right, under the Change Log tab (see sidePanel.js):
       blank at first; a balance's changes (its arrow on the Current tab,
       the line itself lit up there); or what a reconciled expense changed.
       On the Data tab: blank until an item's arrow there shows its changes.
       At the top right of what it shows, × to clear it. (The arrows to show
       the whole Change Log across the page, with what it was showing lit up,
       are on the Change Log tab: see Home.vue.) -->
  <!-- At the top, in the column and across the page: e.g. "Weekly Budget
       December 30th was applied", with × to close it. -->
  <BudgetAppliedNotice />

  <!-- Across the page: the whole Change Log, with what the column was
       showing lit up (on the Data tab: its changes, all but the Plan's). -->
  <ChangeLog v-if="sidePanel.expanded" hide-filter :highlight="highlight" :only="sidePanel.page === 'data' ? DATA_SECTIONS : null" />

  <template v-else-if="view">
    <!-- A balance's (or a Data item's) changes start level with its line,
         the × above them (scroll down for the rest). -->
    <div ref="spacer" :style="{ height: offset + 'px' }"></div>
    <!-- At its top right: × to clear it (what it changed: beside its title). -->
    <div ref="head" class="sidePanelHead">
      <div v-if="view.kind === 'changes'" class="sidePanelTitle">{{ view.title }}</div>
      <button type="button" class="sidePanelClose" title="Close" aria-label="Close" @click="closePanel">×</button>
    </div>
    <BalanceHistory
      v-if="view.kind === 'history'"
      :key="view.key"
      :url="view.url"
      :kind="view.historyKind"
      :refresh="view.refresh"
      hide-unchanged
    />
    <ChangeLog v-else-if="view.kind === 'changes'" :undo-action-id="view.undoActionId" />
    <ChangeLog v-else-if="view.kind === 'log'" :key="view.key" :item="{ section: view.section, item: view.item }" />
  </template>

</template>

<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { sidePanel, closePanel } from '../../sidePanel.js'
import ChangeLog, { DATA_SECTIONS } from '../ChangeLog.vue'
import BudgetAppliedNotice from './BudgetAppliedNotice.vue'
import BalanceHistory from '../Current/BalanceHistory.vue'

const view = computed(() => sidePanel.view)

// What's lit up across the page: a balance's changes (its Budget or Bank
// Accounts entries), or what a reconciled expense changed (that save's).
const highlight = computed(() => {
  const showing = sidePanel.view
  if (!showing) return null
  if (showing.kind === 'changes') return { undoActionId: showing.undoActionId }
  if (showing.kind === 'log') return { section: showing.section, item: showing.item }
  return { section: showing.historyKind === 'account' ? 'Accounts' : 'Budget', item: showing.title }
})

const spacer = ref(null)
const offset = ref(0)
const head = ref(null)
// After a refresh: where its line is now (once the Current tab has drawn
// it; not showing: at the top).
async function findLine() {
  sidePanel.restored = false
  const key = sidePanel.view?.key
  for (let tries = 0; tries < 20 && sidePanel.view?.key === key; tries++) {
    const line = document.querySelector(`[data-history-key="${CSS.escape(key)}"]`)
    if (line?.offsetParent) {
      sidePanel.view.top = line.getBoundingClientRect().top
      return
    }
    await new Promise(resolve => setTimeout(resolve, 100))
  }
  if (sidePanel.view?.key === key) sidePanel.view.top = null
}
onMounted(() => { if (sidePanel.restored) findLine() })
// (Back on a tab whose column showed a line's changes: see sidePanel.js.)
watch(() => sidePanel.restored, restored => { if (restored) findLine() })

watch(() => [sidePanel.view?.key ?? sidePanel.view, sidePanel.view?.top], async () => {
  offset.value = 0
  await nextTick()
  const column = spacer.value?.closest('.column3')
  if (!column) return
  column.scrollTop = 0
  const top = sidePanel.view?.top
  if (top == null) return
  // (The × goes above the line, so the changes start level with it.)
  const above = ['history', 'log'].includes(view.value?.kind) && head.value
    ? head.value.getBoundingClientRect().bottom + parseFloat(getComputedStyle(head.value).marginBottom) - spacer.value.getBoundingClientRect().top
    : 0
  offset.value = Math.max(0, top - spacer.value.getBoundingClientRect().top - above)
}, { immediate: true })
</script>

<template>
  <!-- The column at the right, under the Change Log tab (see sidePanel.js):
       blank at first; a balance's changes (its arrow on the Current tab,
       the line itself lit up there); or what a reconciled expense changed.
       At its top right, always: arrows to show the whole Change Log across
       the page, with what it was showing lit up (pointing in: back); and at
       the top right of what it shows, × to clear it. -->
  <div class="sidePanelControls">
    <button v-if="sidePanel.expanded" type="button" class="graphExpand" title="Back" aria-label="Back" @click="sidePanel.expanded = false"><svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M13.5 2.5 9 7M9 3.5V7h3.5M2.5 13.5 7 9M7 12.5V9H3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg></button>
    <button v-else type="button" class="graphExpand" title="Show the whole Change Log" aria-label="Show the whole Change Log" @click="sidePanel.expanded = true"><svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M9.5 2.5h4v4M13.5 2.5 9 7M6.5 13.5h-4v-4M2.5 13.5 7 9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg></button>
  </div>

  <!-- Across the page: the whole Change Log, with what the column was
       showing lit up. -->
  <ChangeLog v-if="sidePanel.expanded" hide-filter :highlight="highlight" />

  <template v-else-if="view">
    <!-- A balance's changes start level with its line (scroll down for the
         rest). -->
    <div ref="spacer" :style="{ height: offset + 'px' }"></div>
    <!-- At its top right: × to clear it (what it changed: beside its title). -->
    <div class="sidePanelHead">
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
  </template>
</template>

<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import { sidePanel, closePanel } from '../../sidePanel.js'
import ChangeLog from '../ChangeLog.vue'
import BalanceHistory from '../Current/BalanceHistory.vue'

const view = computed(() => sidePanel.view)

// What's lit up across the page: a balance's changes (its Budget or Bank
// Accounts entries), or what a reconciled expense changed (that save's).
const highlight = computed(() => {
  const showing = sidePanel.view
  if (!showing) return null
  if (showing.kind === 'changes') return { undoActionId: showing.undoActionId }
  return { section: showing.historyKind === 'account' ? 'Accounts' : 'Budget', item: showing.title }
})

const spacer = ref(null)
const offset = ref(0)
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

watch(() => [sidePanel.view?.key ?? sidePanel.view, sidePanel.view?.top], async () => {
  offset.value = 0
  await nextTick()
  const column = spacer.value?.closest('.column3')
  if (!column) return
  column.scrollTop = 0
  const top = sidePanel.view?.top
  if (top == null) return
  offset.value = Math.max(0, top - spacer.value.getBoundingClientRect().top)
}, { immediate: true })
</script>

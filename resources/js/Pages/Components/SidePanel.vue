<template>
  <!-- The column at the right, under the Change Log tab (see sidePanel.js):
       blank at first; a balance's changes (its arrow on the Plan tab); what
       a reconciled expense changed; or, expanded, the whole Change Log. -->
  <ChangeLog v-if="sidePanel.expanded" />

  <template v-else-if="view">
    <div class="sidePanelHead">
      <div class="sidePanelTitle">{{ view.title }}</div>
      <button type="button" class="sidePanelClose" title="Close" aria-label="Close" @click="closePanel">×</button>
    </div>
    <BalanceHistory
      v-if="view.kind === 'history'"
      :key="view.key"
      :url="view.url"
      :kind="view.historyKind"
      :refresh="view.refresh"
    />
    <ChangeLog v-else-if="view.kind === 'changes'" :undo-action-id="view.undoActionId" />
  </template>
</template>

<script setup>
import { computed } from 'vue'
import { sidePanel, closePanel } from '../../sidePanel.js'
import ChangeLog from '../ChangeLog.vue'
import BalanceHistory from '../Current/BalanceHistory.vue'

const view = computed(() => sidePanel.view)
</script>

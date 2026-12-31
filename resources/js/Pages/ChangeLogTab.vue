<template>
  <!-- The Change Log tab (after History): every change made to this
       account, newest first, with a box to narrow it down: e.g. "budget,
       groceries" shows only the entries that have both words in them. -->
  <div class="incomePage historyPage changeLogPage">
    <h2 class="addIncomeTitle">Change Log</h2>

    <!-- e.g. "Weekly Budget December 30th was applied", with × to close it. -->
    <BudgetAppliedNotice />

    <div class="changeLogFilter">
      <input
        v-model="filter"
        type="search"
        class="changeLogFilterBox"
        placeholder="Filter, e.g. budget, groceries"
        aria-label="Filter the Change Log"
      >
    </div>

    <ChangeLog hide-filter :filter="filter" />
  </div>
</template>

<script setup>
import { ref } from 'vue'
import ChangeLog from './ChangeLog.vue'
import BudgetAppliedNotice from './Components/BudgetAppliedNotice.vue'

const filter = ref('')
</script>

<style scoped>
.changeLogFilter {
  margin-bottom: 1.5vh;
}

.changeLogFilterBox {
  width: 28vw;
  padding: 0.6vh 0.6vw;
  font-size: 0.95vw;
  border: 1px solid var(--theme-200);
  border-radius: 0.3vw;
}
</style>

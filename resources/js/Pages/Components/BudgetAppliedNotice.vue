<template>
  <!-- e.g. "Weekly Budget January 1st was applied": shown when a budget day
       has moved a weekly budget into its items' balances. Each goes after
       10 seconds of the page being looked at (or when clicked). -->
  <div v-if="notices.length" class="budgetAppliedNotices" role="status">
    <div
      v-for="notice in notices"
      :key="notice.id"
      class="budgetAppliedNotice"
      @click="dismiss(notice.id)"
    >{{ notice.text }}</div>
  </div>
</template>

<script setup>
import { onBeforeUnmount, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'

const SHOW_SECONDS = 10

const page = usePage()
const notices = ref([])
let nextId = 1

// Each message comes once (the server sends it on the load that applied it);
// kept here, as later loads don't send it again.
watch(() => page.props.budgetsApplied, messages => {
  for (const text of messages ?? []) {
    notices.value.push({ id: nextId++, text, secondsLeft: SHOW_SECONDS })
  }
}, { immediate: true })

// Counts down only while the page is being looked at (its tab showing and
// the window in front).
const timer = setInterval(() => {
  if (!notices.value.length || document.visibilityState !== 'visible' || !document.hasFocus()) return
  for (const notice of notices.value) notice.secondsLeft--
  notices.value = notices.value.filter(notice => notice.secondsLeft > 0)
}, 1000)
onBeforeUnmount(() => clearInterval(timer))

function dismiss(id) {
  notices.value = notices.value.filter(notice => notice.id !== id)
}
</script>

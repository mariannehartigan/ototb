<template>
  <!-- e.g. "Weekly Budget December 30th was applied": shown at the top of
       the Change Log column (and the whole Change Log across the page) when
       a budget day has moved a weekly budget into its items' balances. Kept
       until the end of the day it was applied (here, by this computer's
       clock); applied in the last hour before midnight, for an hour. × closes
       it for everyone on the account. -->
  <div v-if="shown.length" class="budgetAppliedNotices" role="status">
    <div v-for="notice in shown" :key="notice.id" class="budgetAppliedNotice">
      <span class="budgetAppliedText">{{ notice.text }}</span>
      <button type="button" class="budgetAppliedClose" title="Close" aria-label="Close" @click="dismiss(notice.id)">×</button>
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

const HOUR = 60 * 60 * 1000

const page = usePage()
const closed = ref(new Set())

// Checked again each minute, so one goes at midnight (or its hour's end).
const now = ref(Date.now())
const timer = setInterval(() => { now.value = Date.now() }, 60 * 1000)
onBeforeUnmount(() => clearInterval(timer))

function showUntil(at) {
  const applied = new Date(at).getTime()
  const midnight = new Date(applied)
  midnight.setHours(24, 0, 0, 0)
  return Math.max(midnight.getTime(), applied + HOUR)
}

const shown = computed(() => (page.props.budgetNotices ?? [])
  .filter(notice => !closed.value.has(notice.id) && now.value < showUntil(notice.at)))

// Gone straight away; the server remembers it's closed.
function dismiss(id) {
  closed.value = new Set([...closed.value, id])
  router.post(`/budgetnotices/${id}/dismiss`, {}, { only: ['budgetNotices'], preserveScroll: true, preserveState: true })
}
</script>

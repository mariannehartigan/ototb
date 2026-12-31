<template>
  <!-- At the right of a Plan box's title (Budget, Credit, Bank Accounts):
       arrows out, to show that box on its own (the others just their
       titles); arrows in, to put them back. -->
  <button
    type="button"
    class="balancesExpand"
    :aria-label="open ? 'Shrink' : 'Expand'"
    :aria-pressed="open"
  >
    <svg v-if="open" viewBox="0 0 16 16" aria-hidden="true"><path d="M13.5 2.5 9 7M9 3.5V7h3.5M2.5 13.5 7 9M7 12.5V9H3.5" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
    <svg v-else viewBox="0 0 16 16" aria-hidden="true"><path d="M9.5 2.5h4v4M13.5 2.5 9 7M6.5 13.5h-4v-4M2.5 13.5 7 9" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" /></svg>
  </button>
</template>

<script setup>
defineProps({ open: { type: Boolean, default: false } })
</script>

<template>
  <!-- The Plan tab's bank accounts: a box across the bottom of the whole
       page, under the plan and Balances, as tall as one bank account. Each
       bank account's bottom lines (BottomLine.vue) side by side, sharing
       the width; more than fit, it scrolls sideways. One or two: only as wide
       as they need, in the middle. -->
  <section v-if="bottomLines.length" class="balancesBox bankStrip" :class="{ bankStripScrolls: scrolls && bottomLines.length > 2, bankStripFew: bottomLines.length <= 2 }">
    <h3 class="balancesSectionTitle">{{ bottomLines.length > 1 ? 'Bank Accounts' : 'Bank Account' }}</h3>
    <div ref="row" class="bankStripRow">
      <div v-for="line in bottomLines" :key="line.accountId" class="bankStripAccount">
        <BottomLine :line="line" />
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import BottomLine from './BottomLine.vue'
import { justChanged } from './justChanged.js'

const bottomLines = computed(() => usePage().props.bottomLines ?? [])

// Whether they're more than fit across, so the row scrolls sideways. (Only
// then: a box that scrolls would cut off the pop-ups that say how each
// amount is worked out, which open above the lines.)
const row = ref(null)
const scrolls = ref(false)
const measure = () => {
  const box = row.value
  if (!box) return
  // (Measured as it would be without scrolling.)
  scrolls.value = box.scrollWidth > box.clientWidth + 1
}
let observer = null
onMounted(() => {
  observer = new ResizeObserver(measure)
  watch(row, box => { observer.disconnect(); if (box) observer.observe(box) }, { immediate: true })
})
onBeforeUnmount(() => observer?.disconnect())
watch(() => bottomLines.value.length, () => nextTick(measure))

// An account just changed (e.g. a budget's expense paid from it): brought
// into view, lit up (justChanged.js).
watch(() => justChanged.accounts, async ids => {
  if (!ids.length) return
  await nextTick()
  row.value?.querySelector('.justChanged')?.closest('.bankStripAccount')?.scrollIntoView({ block: 'nearest', inline: 'nearest' })
})
</script>

<template>
  <!-- A Data item's arrow (▸): its changes, right under it (and the item lit
       up); clicked again, or another's, they go (sidePanel.js: one open at a
       time). At the right edge of the box, level with the item's first line,
       whatever part of the line shows. Only once it has changes in the
       Change Log. (Put last in the item, so its changes go under it.) -->
  <button
    v-if="count"
    ref="button"
    type="button"
    class="logArrow"
    :class="{ open }"
    :style="place"
    :aria-expanded="open"
    title="Its changes"
    @click="toggle"
  ><span class="balanceHistoryGlyph">▸</span></button>
  <div v-if="open" ref="changes" class="logArrowChanges">
    <ChangeLog :item="{ section, item }" />
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { sidePanel, togglePanel } from '../../sidePanel.js'
import ChangeLog from '../ChangeLog.vue'

const props = defineProps({
  // As the Change Log saves them: e.g. 'Bills', and the bill's description.
  section: String,
  item: String,
})

const key = computed(() => `log:${props.section}:${props.item}`)
const count = computed(() => (usePage().props.changeLogs ?? [])
  .filter(log => log.section === props.section && log.item === props.item).length)
const open = computed(() => sidePanel.view?.key === key.value)

// Its line: what it's in (e.g. a bill's block), made the place it's put
// against; level with the first line in it.
const button = ref(null)
const changes = ref(null)
const place = ref({})
const line = () => button.value?.parentElement
function measure() {
  const parent = line()
  const first = [...(parent?.children ?? [])].find(child => child !== button.value && child !== changes.value)
  if (!parent || !first) return
  parent.classList.add('logArrowLine')
  place.value = { top: `${first.offsetTop}px`, height: `${first.offsetHeight}px` }
}
// (Again when the line changes size, e.g. its tab shown or the box opened.)
const resized = new ResizeObserver(() => measure())
watch(button, (now, before) => {
  if (before?.parentElement) resized.unobserve(before.parentElement)
  if (now?.parentElement) {
    resized.observe(now.parentElement)
    nextTick(measure)
  }
})
onMounted(measure)
onBeforeUnmount(() => {
  resized.disconnect()
  line()?.classList.remove('historyShown')
})

// The line lit up while its changes show.
watch([open, button], () => line()?.classList.toggle('historyShown', open.value), { immediate: true })

function toggle() {
  togglePanel({ kind: 'log', key: key.value, section: props.section, item: props.item })
}
</script>

<template>
  <!-- A bar graph, one bar each (the Graphs tab's yearly one). Bars go up from
       $0 (green) or down from it (red, below $0), each with its amount on
       it. Hovering a bar shows the "tooltip" slot (given its index) beside it. -->
  <div ref="plotBox" class="graphPlot" @mouseleave="hovered = null">
    <svg :width="width" :height="height" role="img" :aria-label="label">
      <g class="graphGrid">
        <template v-for="tick in yTicks" :key="tick">
          <line :x1="PAD.left" :x2="width - PAD.right" :y1="y(tick)" :y2="y(tick)" :class="{ graphZero: tick === 0 }" />
          <text :x="PAD.left - 8" :y="y(tick)" dy="0.32em" text-anchor="end">{{ axisMoney(tick) }}</text>
        </template>
      </g>

      <g v-for="(value, i) in values" :key="labels[i]">
        <path
          class="graphBar"
          :class="{ graphBarBelow: value < 0, graphBarHovered: hovered === i, graphBarSoFar: soFar && i === values.length - 1 }"
          :d="barPath(i)"
        />
        <!-- Its amount, just past the end of the bar. -->
        <text
          class="graphBarValue"
          :x="barX(i) + barWidth / 2"
          :y="value < 0 ? y(value) + 16 : y(value) - 6"
          text-anchor="middle"
        >{{ shortMoney(value) }}</text>
        <text class="graphBarLabel" :x="barX(i) + barWidth / 2" :y="height - PAD.bottom + 20" text-anchor="middle">{{ labels[i] }}</text>
        <!-- (Hovering anywhere in its column, not only on the bar.) -->
        <rect
          class="graphBarHit"
          :x="barX(i) - gap / 2"
          :y="PAD.top"
          :width="barWidth + gap"
          :height="height - PAD.top - PAD.bottom"
          @mouseenter="hovered = i"
        />
      </g>
    </svg>

    <div v-if="hovered !== null" class="graphTooltip" :style="tooltipStyle">
      <slot name="tooltip" :index="hovered" />
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

const props = defineProps({
  // What's under each bar (e.g. "2025").
  labels: { type: Array, required: true },
  values: { type: Array, required: true },
  // The last bar isn't finished yet (lighter).
  soFar: { type: Boolean, default: false },
  label: { type: String, default: '' },
  // Its height (px).
  height: { type: Number, default: 320 },
})

// ---- Size ----
const PAD = { top: 24, right: 24, bottom: 36, left: 84 }
const plotBox = ref(null)
const width = ref(800)
let observer = null
onMounted(() => {
  observer = new ResizeObserver(([entry]) => { width.value = Math.max(320, Math.floor(entry.contentRect.width)) })
  observer.observe(plotBox.value)
})
onBeforeUnmount(() => observer?.disconnect())

// ---- Scales ----
const yTicks = computed(() => {
  const low = Math.min(0, ...props.values)
  const high = Math.max(0, ...props.values)
  const rough = (high - low || 1) / 5
  const power = 10 ** Math.floor(Math.log10(rough))
  const step = [1, 2, 2.5, 5, 10].map(f => f * power).find(s => s >= rough)
  const ticks = []
  for (let t = Math.floor(low / step) * step; t <= Math.ceil(high / step) * step + step / 2; t += step) ticks.push(Math.round(t))
  return ticks
})
const yMin = computed(() => yTicks.value[0])
const yMax = computed(() => yTicks.value[yTicks.value.length - 1])
const y = value => PAD.top + (yMax.value - value) / ((yMax.value - yMin.value) || 1) * (props.height - PAD.top - PAD.bottom)

// Bars no wider than 120px, with room between them.
const slot = computed(() => (width.value - PAD.left - PAD.right) / Math.max(1, props.values.length))
const barWidth = computed(() => Math.min(120, slot.value * 0.6))
const gap = computed(() => slot.value - barWidth.value)
const barX = i => PAD.left + i * slot.value + (slot.value - barWidth.value) / 2

// From $0 to the amount, its far end rounded (4px).
function barPath(i) {
  const value = props.values[i]
  const x0 = barX(i)
  const x1 = x0 + barWidth.value
  const base = y(0)
  const end = y(value)
  const r = Math.min(4, Math.abs(base - end) / 2, barWidth.value / 2)
  if (value >= 0) {
    return `M${x0},${base} V${end + r} Q${x0},${end} ${x0 + r},${end} H${x1 - r} Q${x1},${end} ${x1},${end + r} V${base} Z`
  }
  return `M${x0},${base} V${end - r} Q${x0},${end} ${x0 + r},${end} H${x1 - r} Q${x1},${end} ${x1},${end - r} V${base} Z`
}

// ---- Hover ----
const hovered = ref(null)
const tooltipStyle = computed(() => {
  const right = barX(hovered.value) + barWidth.value
  const left = right + 254 > width.value ? barX(hovered.value) - 254 : right + 12
  return { left: `${Math.max(0, left)}px`, top: `${PAD.top}px` }
})

// ---- Words ----
const axisMoney = value => (value < 0 ? '−$' : '$') + Math.abs(value).toLocaleString('en-CA')
const shortMoney = value => (value < 0 ? '−$' : '$') + Math.round(Math.abs(value)).toLocaleString('en-CA')
</script>

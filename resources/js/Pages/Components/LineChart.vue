<template>
  <!-- A line graph with one point a month (the Graphs tab). $0 is marked;
       the last month, if it isn't over yet (soFar), is dashed. Only one
       month (no line to draw): a dot for it, hollow if it isn't over yet.
       Hovering
       shows a line down through the nearest month and the "tooltip" slot
       (given that month's index) beside it. -->
  <div ref="plotBox" class="graphPlot" @mouseleave="hovered = null">
    <svg :width="width" :height="height" role="img" :aria-label="label" @mousemove="hover">
      <!-- Grid and the $ amounts on the left. -->
      <g class="graphGrid">
        <template v-for="tick in yTicks" :key="tick">
          <line :x1="PAD.left" :x2="width - PAD.right" :y1="y(tick)" :y2="y(tick)" :class="{ graphZero: tick === 0 }" />
          <text :x="PAD.left - 8" :y="y(tick)" dy="0.32em" text-anchor="end">{{ axisMoney(tick) }}</text>
        </template>
      </g>

      <!-- Along the bottom: a tick for every month, each month's name
           (just its first letter when they're close together), and under
           them each year, with a line between the years. -->
      <g class="graphXLabels">
        <line v-for="(month, i) in months" :key="month" class="graphXTick" :x1="x(i)" :x2="x(i)" :y1="height - PAD.bottom" :y2="height - PAD.bottom + 4" />
        <text v-for="label in xLabels" :key="label.i" :x="x(label.i)" :y="height - PAD.bottom + 17" text-anchor="middle">{{ label.text }}</text>
        <line v-for="split in yearSplits" :key="split" class="graphYearSplit" :x1="split" :x2="split" :y1="height - PAD.bottom" :y2="height - 4" />
        <text v-for="year in years" :key="year.year" class="graphYearLabel" :x="year.x" :y="height - PAD.bottom + 36" text-anchor="middle">{{ year.year }}</text>
      </g>

      <!-- (Red below $0: the same line again, each part cut off at $0.) -->
      <defs v-if="redBelowZero">
        <clipPath :id="`${uid}-above`"><rect x="0" y="0" :width="width" :height="y(0)" /></clipPath>
        <clipPath :id="`${uid}-below`"><rect x="0" :y="y(0)" :width="width" :height="height" /></clipPath>
      </defs>
      <g v-for="part in parts" :key="part.id" :clip-path="part.clip" :class="part.class">
        <path class="graphLine" :d="linePath(complete)" />
        <path v-if="soFarSegment" class="graphLine graphLineSoFar" :d="soFarSegment" />
      </g>

      <circle
        v-if="months.length === 1"
        class="graphPoint graphOnlyPoint"
        :class="{ graphBelowZero: redBelowZero && values[0] < 0, graphPointSoFar: soFar }"
        :cx="x(0)"
        :cy="y(values[0])"
        r="5"
      />

      <template v-if="hovered !== null">
        <line class="graphCrosshair" :x1="x(hovered)" :x2="x(hovered)" :y1="PAD.top" :y2="height - PAD.bottom" />
        <circle class="graphPoint" :class="{ graphBelowZero: redBelowZero && values[hovered] < 0 }" :cx="x(hovered)" :cy="y(values[hovered])" r="5" />
      </template>
    </svg>

    <div v-if="hovered !== null" class="graphTooltip" :style="tooltipStyle">
      <slot name="tooltip" :index="hovered" />
    </div>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'

const props = defineProps({
  // 'YYYY-MM', one a month, oldest first.
  months: { type: Array, required: true },
  // The amount for each month.
  values: { type: Array, required: true },
  // The last month isn't over yet.
  soFar: { type: Boolean, default: false },
  // Green above $0, red below it (e.g. income minus spending).
  redBelowZero: { type: Boolean, default: false },
  // What the graph shows, for screen readers.
  label: { type: String, default: '' },
  // Its height (px).
  height: { type: Number, default: 360 },
})

// ---- Size ----
const PAD = { top: 16, right: 24, bottom: 52, left: 84 }
const plotBox = ref(null)
const width = ref(800)
let observer = null
onMounted(() => {
  observer = new ResizeObserver(([entry]) => { width.value = Math.max(320, Math.floor(entry.contentRect.width)) })
  observer.observe(plotBox.value)
})
onBeforeUnmount(() => observer?.disconnect())

// ---- Scales ----
// Round steps ($500, $1,000, $2,000, $5,000, ...) with $0 always shown.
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

const x = i => {
  const n = props.months.length
  const inner = width.value - PAD.left - PAD.right
  return n <= 1 ? PAD.left + inner / 2 : PAD.left + (i / (n - 1)) * inner
}

// Each month's name: "Jan" when there's room, "J" when they're close
// together; when even letters would run into each other, the letters of as
// many as fit (every month still has its tick).
const xLabels = computed(() => {
  const n = props.months.length
  const gap = n <= 1 ? Infinity : (width.value - PAD.left - PAD.right) / (n - 1)
  const short = gap >= 30
  const every = gap >= 11 ? 1 : Math.ceil(11 / gap)
  return props.months
    .map((month, i) => ({ i, month }))
    .filter(label => label.i % every === 0)
    .map(label => ({ i: label.i, text: monthName(label.month, short) }))
})

// Each year under its months (in the middle of them), and a line halfway
// between each December and January.
const years = computed(() => {
  const spans = []
  props.months.forEach((month, i) => {
    const year = month.slice(0, 4)
    if (spans.length && spans[spans.length - 1].year === year) spans[spans.length - 1].last = i
    else spans.push({ year, first: i, last: i })
  })
  return spans.map(span => ({ year: span.year, x: (x(span.first) + x(span.last)) / 2 }))
})
const yearSplits = computed(() =>
  props.months.slice(1).flatMap((month, k) => (month.slice(5) === '01' ? [(x(k) + x(k + 1)) / 2] : []))
)

// ---- The line ----
const complete = computed(() => {
  const last = props.soFar ? props.months.length - 1 : props.months.length
  return props.months.map((m, i) => i).filter(i => i < last)
})
const linePath = indexes => indexes.map((i, k) => `${k ? 'L' : 'M'}${x(i)},${y(props.values[i])}`).join(' ')
// The line once, or (redBelowZero) twice: green cut off at $0 from above,
// red from below.
const uid = `graph${Math.random().toString(36).slice(2, 9)}`
const parts = computed(() =>
  props.redBelowZero
    ? [
        { id: 'above', clip: `url(#${uid}-above)`, class: '' },
        { id: 'below', clip: `url(#${uid}-below)`, class: 'graphBelowZero' },
      ]
    : [{ id: 'all', clip: null, class: '' }]
)

const soFarSegment = computed(() => {
  const last = props.months.length - 1
  return props.soFar && last > 0 ? linePath([last - 1, last]) : ''
})

// ---- Hover ----
const hovered = ref(null)
function hover(event) {
  const n = props.months.length
  if (!n) return
  const box = event.currentTarget.getBoundingClientRect()
  const inner = width.value - PAD.left - PAD.right
  const i = n <= 1 ? 0 : Math.round(((event.clientX - box.left - PAD.left) / inner) * (n - 1))
  hovered.value = Math.min(n - 1, Math.max(0, i))
}
// Beside the point, on whichever side has room.
const tooltipStyle = computed(() => {
  const px = x(hovered.value)
  const left = px > width.value - 260 ? px - 252 : px + 14
  return { left: `${left}px`, top: `${Math.max(0, y(props.values[hovered.value]) - 50)}px` }
})

// ---- Words ----
const axisMoney = value => (value < 0 ? '−$' : '$') + Math.abs(value).toLocaleString('en-CA')
const monthName = (month, short) => {
  const name = new Date(`${month}-01T00:00:00`).toLocaleDateString('en-CA', { month: 'short' }).replace('.', '')
  return short ? name : name[0]
}
</script>

<template>
  <!-- A donut (pie) chart: one slice each, biggest first from the top, going
       clockwise, with a thin white gap between slices and the total in the
       middle. Slices big enough have their name and share on them; hovering
       one lifts it out a little and shows the "tooltip" slot (given the slice). -->
  <div class="graphPie" @mouseleave="hovered = null">
    <svg :width="SIZE" :height="SIZE" :viewBox="`0 0 ${SIZE} ${SIZE}`" role="img" :aria-label="label">
      <path
        v-for="slice in arcs"
        :key="slice.key"
        class="graphSlice"
        :d="slice.path"
        :fill="slice.color"
        :transform="hovered === slice.key ? slice.lift : ''"
        @mouseenter="hovered = slice.key"
      />
      <!-- (Only on slices big enough to hold it.) -->
      <template v-for="slice in arcs" :key="`${slice.key}-label`">
        <text
          v-if="slice.share >= 0.06"
          class="graphSliceLabel"
          :fill="slice.ink"
          :x="slice.labelAt[0]"
          :y="slice.labelAt[1]"
          text-anchor="middle"
        >
          <tspan :x="slice.labelAt[0]" dy="-0.2em">{{ slice.name }}</tspan>
          <tspan :x="slice.labelAt[0]" dy="1.15em">{{ Math.round(slice.share * 100) }}%</tspan>
        </text>
      </template>
      <text class="graphPieTotal" :x="SIZE / 2" :y="SIZE / 2" text-anchor="middle">
        <tspan :x="SIZE / 2" dy="-0.3em">{{ centerTitle }}</tspan>
        <tspan :x="SIZE / 2" dy="1.4em" class="graphPieTotalAmount">{{ centerAmount }}</tspan>
      </text>
    </svg>

    <div v-if="hoveredSlice" class="graphTooltip graphPieTooltip" :style="{ left: `${size / 2 - 90}px`, top: `${size / 2 - 40}px` }">
      <slot name="tooltip" :slice="hoveredSlice" />
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
  // [{ key, name, value, color, ink (its label's colour) }], biggest first.
  slices: { type: Array, required: true },
  // In the middle (e.g. "Total" / "$12,345").
  centerTitle: { type: String, default: '' },
  centerAmount: { type: String, default: '' },
  label: { type: String, default: '' },
  // Its width and height (px).
  size: { type: Number, default: 380 },
})

const SIZE = computed(() => props.size)
const OUTER = computed(() => props.size * 0.463)
const INNER = computed(() => props.size * 0.274)
const C = computed(() => props.size / 2)

const point = (angle, radius) => [C.value + radius * Math.sin(angle), C.value - radius * Math.cos(angle)]

const arcs = computed(() => {
  const total = props.slices.reduce((sum, slice) => sum + slice.value, 0) || 1
  let angle = 0
  return props.slices.map(slice => {
    const share = slice.value / total
    const start = angle
    // (A whole circle can't be one arc: just short of it.)
    const end = angle + Math.min(share, 0.99999) * 2 * Math.PI
    angle += share * 2 * Math.PI
    const large = end - start > Math.PI ? 1 : 0
    const [outer, inner] = [OUTER.value, INNER.value]
    const [x0, y0] = point(start, outer)
    const [x1, y1] = point(end, outer)
    const [x2, y2] = point(end, inner)
    const [x3, y3] = point(start, inner)
    const middle = (start + end) / 2
    const [lx, ly] = point(middle, 6)
    return {
      ...slice,
      share,
      path: `M${x0},${y0} A${outer},${outer} 0 ${large} 1 ${x1},${y1} L${x2},${y2} A${inner},${inner} 0 ${large} 0 ${x3},${y3} Z`,
      labelAt: point(middle, (outer + inner) / 2),
      lift: `translate(${lx - C.value},${ly - C.value})`,
    }
  })
})

const hovered = ref(null)
const hoveredSlice = computed(() => arcs.value.find(slice => slice.key === hovered.value) ?? null)
</script>

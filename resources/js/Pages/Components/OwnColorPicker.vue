<template>
  <!-- "Your own" colour, big (ColorTheme.vue shows it to the right of its
       window): a square to drag for how bright and how strong, a bar for
       the colour itself, and the colour's code to type in. Every change is
       sent straight away (as "#RRGGBB"). -->
  <div class="ownPicker">
    <div
      ref="square"
      class="ownPickerSquare"
      :style="{ backgroundColor: `hsl(${hue}, 100%, 50%)` }"
      @pointerdown="startDrag($event, 'square')"
    >
      <span class="ownPickerDot" :style="{ left: `${sat * 100}%`, top: `${(1 - val) * 100}%`, backgroundColor: hex }" />
    </div>
    <div ref="bar" class="ownPickerHue" @pointerdown="startDrag($event, 'hue')">
      <span class="ownPickerHueMark" :style="{ left: `${hue / 360 * 100}%` }" />
    </div>
    <div class="ownPickerCode">
      <span class="ownPickerSample" :style="{ backgroundColor: hex }" />
      <input
        type="text"
        class="ownPickerHex"
        :value="typed ?? hex"
        maxlength="7"
        spellcheck="false"
        aria-label="Colour code"
        @input="typeCode($event.target.value)"
        @blur="typed = null"
      />
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({ modelValue: { type: String, default: '#4DB6AC' } })
const emit = defineEmits(['update:modelValue'])

// Hue 0-360, saturation and value 0-1.
const hue = ref(0), sat = ref(0), val = ref(0)
const typed = ref(null)
const square = ref(null), bar = ref(null)

function fromHex(code) {
  const m = /^#?([0-9a-f]{6})$/i.exec(code ?? '')
  if (!m) return false
  const n = parseInt(m[1], 16)
  const r = (n >> 16 & 255) / 255, g = (n >> 8 & 255) / 255, b = (n & 255) / 255
  const max = Math.max(r, g, b), min = Math.min(r, g, b), d = max - min
  let h = 0
  if (d) {
    if (max === r) h = ((g - b) / d) % 6
    else if (max === g) h = (b - r) / d + 2
    else h = (r - g) / d + 4
    h = (h * 60 + 360) % 360
    hue.value = h // (a grey keeps the hue it had)
  }
  sat.value = max ? d / max : 0
  val.value = max
  return true
}

const hex = computed(() => {
  const h = hue.value / 60, s = sat.value, v = val.value
  const c = v * s, x = c * (1 - Math.abs(h % 2 - 1)), m = v - c
  const [r, g, b] = h < 1 ? [c, x, 0] : h < 2 ? [x, c, 0] : h < 3 ? [0, c, x]
    : h < 4 ? [0, x, c] : h < 5 ? [x, 0, c] : [c, 0, x]
  return '#' + [r, g, b].map(n => Math.round((n + m) * 255).toString(16).padStart(2, '0')).join('').toUpperCase()
})

fromHex(props.modelValue)
watch(() => props.modelValue, code => { if (code?.toUpperCase() !== hex.value) fromHex(code) })

// Sent at most once a frame while dragging (the whole page recolours).
let frame = 0
function send() {
  if (frame) return
  frame = requestAnimationFrame(() => { frame = 0; emit('update:modelValue', hex.value) })
}

const clamp = n => Math.min(1, Math.max(0, n))
function moveTo(event, what) {
  const box = (what === 'square' ? square.value : bar.value).getBoundingClientRect()
  const x = clamp((event.clientX - box.left) / box.width)
  if (what === 'square') {
    sat.value = x
    val.value = 1 - clamp((event.clientY - box.top) / box.height)
  } else {
    hue.value = Math.min(359.9, x * 360)
  }
  typed.value = null
  send()
}

function startDrag(event, what) {
  event.preventDefault()
  moveTo(event, what)
  const move = e => moveTo(e, what)
  const up = () => { window.removeEventListener('pointermove', move); window.removeEventListener('pointerup', up) }
  window.addEventListener('pointermove', move)
  window.addEventListener('pointerup', up)
}

// A typed code is used once it's a whole one ("#2E7D32" or "2E7D32").
function typeCode(code) {
  typed.value = code
  if (fromHex(code.trim())) send()
}
</script>

<style>
.ownPicker {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
  width: 17rem;
}

/* White to the left, black at the bottom, over the colour. */
.ownPickerSquare {
  position: relative;
  width: 100%;
  aspect-ratio: 1;
  border-radius: 0.5rem;
  background-image: linear-gradient(to top, #000, transparent), linear-gradient(to right, #fff, transparent);
  cursor: crosshair;
  touch-action: none;
}

.ownPickerDot {
  display: block;
  position: absolute;
  width: 1.1rem;
  height: 1.1rem;
  border: 2px solid #ffffff;
  border-radius: 50%;
  box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.35), 0 1px 3px rgba(0, 0, 0, 0.3);
  transform: translate(-50%, -50%);
  pointer-events: none;
}

.ownPickerHue {
  position: relative;
  height: 1.1rem;
  border-radius: 0.55rem;
  background: linear-gradient(to right, #f00, #ff0, #0f0, #0ff, #00f, #f0f, #f00);
  cursor: pointer;
  touch-action: none;
}

.ownPickerHueMark {
  display: block;
  position: absolute;
  top: 50%;
  width: 0.7rem;
  height: 1.5rem;
  border: 2px solid #ffffff;
  border-radius: 0.3rem;
  box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.35);
  transform: translate(-50%, -50%);
  pointer-events: none;
}

.ownPickerCode {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.ownPickerSample {
  display: block;
  flex: none;
  width: 2.2rem;
  height: 2.2rem;
  border-radius: 0.4rem;
  box-shadow: inset 0 0 0 1px rgba(0, 0, 0, 0.12);
}

/* (reset.css's text boxes have only a line under them.) */
.ownPicker input.ownPickerHex {
  width: 7rem;
  padding: 0.35rem 0.5rem;
  font-family: monospace;
  font-size: 1em;
  text-transform: uppercase;
  background-color: #ffffff !important;
  border: 1px solid var(--theme-200) !important;
  border-radius: 0.3rem;
}

.ownPicker input.ownPickerHex:focus {
  border-color: var(--theme-500) !important;
}
</style>

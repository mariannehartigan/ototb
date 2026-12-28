<template>
  <!-- A graph's Time: which months it shows (see rangeOf). Custom: From and
       To months (either can be left blank: no limit that side), and × to
       go back to what it was before (e.g. Custom picked by mistake). -->
  <div class="graphTime">
    <label class="addIncomeLabel" :for="`${uid}-time`">Time</label>
    <select :id="`${uid}-time`" :value="modelValue.preset" @change="choose($event.target.value)">
      <option v-for="option in options" :key="option.value" :value="option.value">{{ option.label }}</option>
    </select>
    <template v-if="modelValue.preset === 'custom'">
      <label class="addIncomeLabel" :for="`${uid}-from`">From</label>
      <input :id="`${uid}-from`" type="month" class="graphMonthInput" :value="modelValue.from" :max="modelValue.to || thisMonth" @change="set({ from: $event.target.value })" />
      <label class="addIncomeLabel" :for="`${uid}-to`">To</label>
      <input :id="`${uid}-to`" type="month" class="graphMonthInput" :value="modelValue.to" :min="modelValue.from" :max="thisMonth" @change="set({ to: $event.target.value })" />
      <button type="button" class="graphTimeCancel" title="Cancel Custom" aria-label="Cancel Custom" @click="cancelCustom">×</button>
    </template>
  </div>
</template>

<script setup>
import { thisMonth } from '../graphTime.js'

const props = defineProps({
  // { preset, from, to, before } (from and to: 'YYYY-MM', for Custom; before:
  // what it was before Custom).
  modelValue: { type: Object, required: true },
  // [{ value, label }]
  options: { type: Array, required: true },
})
const emit = defineEmits(['update:modelValue'])

const uid = `time${Math.random().toString(36).slice(2, 9)}`
const set = changes => emit('update:modelValue', { ...props.modelValue, ...changes })

// Custom remembers what it was before, for ×.
const choose = preset => set(preset === 'custom' ? { preset, before: props.modelValue.preset } : { preset })
const cancelCustom = () => set({ preset: props.modelValue.before ?? props.options[0].value })
</script>

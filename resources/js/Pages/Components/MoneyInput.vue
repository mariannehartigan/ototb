<template>
  <!-- An amount box with its $ at the left and the number at the right, so
       in a list the $ signs line up, and so do the decimal points. What's
       typed is what's saved (the $ isn't part of it); v-money shows it with
       two decimal places and works out sums (see money.js). Everything given
       to it (class, type, @change, placeholder…) goes on the box itself. -->
  <span class="moneyBox">
    <span class="moneySign" aria-hidden="true">$</span>
    <input
      v-bind="$attrs"
      v-money
      inputmode="decimal"
      :value="modelValue"
      @input="$emit('update:modelValue', $event.target.value)"
    />
  </span>
</template>

<script setup>
defineOptions({ inheritAttrs: false })
defineProps({ modelValue: { type: [String, Number], default: '' } })
defineEmits(['update:modelValue'])
</script>

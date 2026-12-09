<template>
  <select :value="modelValue" @change="$emit('update:modelValue', $event.target.value)"
  >
    <option value="">{{ placeholder }}</option>
    <option value="weekly">weekly</option>
    <option v-if="!noBiweekly" value="biweekly">biweekly</option>
    <option value="monthly">monthly</option>
    <option value="quarterly">quarterly</option>
    <option value="yearly">yearly</option>
    <option value="onetime">one-time</option>
  </select>
</template>

<script setup>
defineProps({
  modelValue: String,
  // Text for the blank choice.
  placeholder: { type: String, default: '--select frequency--' },
  // Budgets can't be biweekly.
  noBiweekly: Boolean,
})

defineEmits(['update:modelValue'])
</script>
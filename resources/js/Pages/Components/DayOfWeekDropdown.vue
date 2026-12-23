<template>
  <select v-model="model">
    <option value="">--select day of week--</option>
    <option v-for="day in days" :key="day" :value="day">{{ plain ? day : 'every ' + day }}</option>
  </select>
</template>

<script setup>
const model = defineModel({
  default: ''
})

// plain: just the day (e.g. "Friday") rather than "every Friday".
defineProps({
  plain: Boolean,
})

const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']
</script>

<style scoped>
option {
    text-align: center;
}
</style>

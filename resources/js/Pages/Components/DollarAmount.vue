<template>
  <!-- An amount shown with its $ at the left and the number at the right, so
       in a list the $ signs line up, and so do the decimal points:
       "$    78.75", "$  -492.55", "$        0". commas: "1,234.50".
       exact: always two decimal places, even 0.00. plus: a + on an amount
       over 0 (a change: "+4.00"). -->
  <span v-if="shown === ''" class="moneyBox"></span>
  <span v-else-if="!isNumber" class="moneyBox"><span class="moneyNumber">{{ shown }}</span></span>
  <span v-else class="moneyBox">
    <span class="moneySign">$</span>
    <span class="moneyNumber">{{ shown }}</span>
  </span>
</template>

<script setup>
import { computed } from 'vue'
import { money, moneyWithCommas } from '../../money.js'

const props = defineProps({
  amount: { type: [String, Number], default: null },
  commas: Boolean,
  exact: Boolean,
  plus: Boolean,
})

const shown = computed(() => {
  const text = number.value
  return props.plus && Number(props.amount) > 0 && /\d/.test(text) ? '+' + text : text
})
const number = computed(() => {
  const value = props.amount
  if (value === null || value === undefined || value === '') return ''
  if (props.exact) {
    const cents = Math.round(Number(value) * 100)
    if (Number.isNaN(cents)) return String(value)
    // (cents || 0: a hair under 0, which rounds to -0, is just 0.00.)
    return ((cents || 0) / 100).toLocaleString('en-CA', {
      minimumFractionDigits: 2, maximumFractionDigits: 2, useGrouping: props.commas,
    })
  }
  return props.commas ? moneyWithCommas(value) : money(value)
})
const isNumber = computed(() => /\d/.test(shown.value) && /^[-+]?[\d,]*\.?\d*$/.test(shown.value))
</script>

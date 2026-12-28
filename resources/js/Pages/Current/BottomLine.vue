<template>
  <div v-if="bottomLine" class="bottomLine">
    <form class="budgetBalanceRow" :class="{ justChanged: justChanged.accounts.includes(bottomLine.accountId) }" @change="updateBalance" @submit.prevent="updateBalance">
      <div>{{ bottomLine.description }} Balance</div>
      <MoneyInput type="text" v-model="form.amount" class="balanceAmount" />
      <div v-if="form.errors.amount" class="error">{{ form.errors.amount }}</div>
    </form>
    <div class="budgetBalanceRow">
      <div>Balance after bills &amp; budget</div>
      <!-- Hovered: how it's worked out, with the amounts. (Always two
           decimal places, even at nothing: 0.00.) -->
      <div class="bottomLineAmount bottomLineTooltip" tabindex="0">
        <DollarAmount :amount="bottomLine.balanceAfterBillsAndBudget" exact />
        <span class="bottomLinePopup" role="tooltip">
          <template v-for="line in afterAllTip" :key="line.label">
            <span :class="{ bottomLineResult: line.result }">{{ line.label }}</span>
            <span :class="{ bottomLineResult: line.result }">{{ line.amount }}</span>
          </template>
        </span>
      </div>
    </div>
    <div class="budgetBalanceRow">
      <div>Just bills</div>
      <div class="bottomLineAmount bottomLineTooltip" tabindex="0">
        <DollarAmount :amount="bottomLine.justBills" />
        <span class="bottomLinePopup" role="tooltip">
          <template v-for="line in justBillsTip" :key="line.label">
            <span :class="{ bottomLineResult: line.result }">{{ line.label }}</span>
            <span :class="{ bottomLineResult: line.result }">{{ line.amount }}</span>
          </template>
        </span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, watch } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import { justChanged } from './justChanged.js'

const bottomLine = computed(() => usePage().props.bottomLine)

import { money } from '../../money.js'

// How each is worked out: a line for each amount (in a column), then the
// answer, e.g. RBC balance $1,782.28 / − Bills still to come out $2,569.26
// / = −$786.98.
const dollars = value => (Number(value) < 0 ? '−$' : '$') + money(Math.abs(Number(value ?? 0)))
// Always two decimal places, worked out in cents, so a hair under 0 is
// $0.00, not −$0.00.
const exactDollars = value => {
  const cents = Math.round(Number(value ?? 0) * 100)
  return (cents < 0 ? '−$' : '$') + (Math.abs(cents) / 100).toFixed(2)
}
// (exact: the answer always with two decimal places, even $0.00.)
const tipLines = (lines, result, exact = false) => [
  { label: `${bottomLine.value.description} balance`, amount: dollars(bottomLine.value.balance) },
  ...lines.map(([label, value]) => ({ label: `− ${label}`, amount: dollars(value) })),
  { label: '=', amount: exact ? exactDollars(result) : dollars(result), result: true },
]
const billsLine = 'Bills still to come out (not paid, on incomes received)'
const afterAllTip = computed(() => bottomLine.value ? tipLines([
  [billsLine, bottomLine.value.unpaidBills],
  ['Budget balances above (added up)', bottomLine.value.budgets],
  ['Credit accounts above (added up)', bottomLine.value.credit],
], bottomLine.value.balanceAfterBillsAndBudget, true) : [])
const justBillsTip = computed(() => bottomLine.value ? tipLines([
  [billsLine, bottomLine.value.unpaidBills],
], bottomLine.value.justBills) : [])

// Changing the balance adds a new entry for the debit account (like credit accounts).
const form = useForm({
  amount: bottomLine.value?.balance ?? '',
})

watch(() => bottomLine.value?.balance, (balance) => {
  form.amount = balance ?? ''
})

const updateBalance = () => {
  form.put(`/account/${bottomLine.value.accountId}`, { preserveScroll: true })
}
</script>

<template>
  <!-- Same box (size and border) as Current.vue. -->
  <div class="current-container">
    <form class="reconcile" @submit.prevent="save">

      <!-- One grid, one row per line:
           Receipt Total | From Account | Allocated To | each tax rate | No tax | Total.
           A new line appears once the last one is used. -->
      <div class="reconcileLine reconcileHeading" :style="gridColumns">
        <div>Receipt Total</div>
        <div>From Account</div>
        <div>Allocated To</div>
        <div v-for="(rate, r) in rates" :key="r" class="reconcileRate">
          <!-- Tax rates can be changed right here. -->
          Amount at <input v-model="rates[r]" type="text" inputmode="decimal" />%
        </div>
        <div>No tax</div>
        <div class="reconcileTotal">Total</div>
      </div>

      <div v-for="(line, l) in lines" :key="l" class="reconcileLine" :style="gridColumns">
        <!-- The receipt itself goes on the first line only. -->
        <template v-if="l === 0">
          <input v-model="receiptTotal" type="text" inputmode="decimal" />
          <select v-model="fromAccount">
            <option :value="null" disabled>Choose an account</option>
            <option v-for="account in debitCreditAccounts" :key="account.id" :value="account.id">
              {{ account.description }}
            </option>
          </select>
        </template>
        <template v-else>
          <div></div>
          <div></div>
        </template>
        <select v-model="line.allocatedTo">
          <option value=""></option>
          <option v-for="description in allocatedToOptions" :key="description" :value="description">
            {{ description }}
          </option>
        </select>
        <input v-for="(rate, r) in rates" :key="r" v-model="line.amounts[r]" type="text" inputmode="decimal" />
        <input v-model="line.noTax" type="text" inputmode="decimal" />
        <div class="reconcileTotal">{{ money(lineTotal(line)) }}</div>
      </div>

      <!-- Whatever is left of the receipt goes to the budget picked here. -->
      <div class="reconcileLine reconcileRemaining" :style="gridColumns">
        <div></div>
        <div>Remaining</div>
        <select v-model="remainingAllocatedTo">
          <option value=""></option>
          <option v-for="description in allocatedToOptions" :key="description" :value="description">
            {{ description }}
          </option>
        </select>
        <div class="reconcileTotal" :style="{ gridColumn: '-2' }">{{ money(remaining) }}</div>
      </div>

      <div v-if="errorMessages.length" class="error reconcileErrors">
        <div v-for="message in errorMessages" :key="message">{{ message }}</div>
      </div>

      <button type="submit" class="reconcileSave" :disabled="saving">Done</button>
    </form>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

// Debit and credit accounts for the From Account dropdown.
const debitCreditAccounts = computed(() => usePage().props.debitCreditAccounts ?? [])

// Budget descriptions (from budget_balances) for the Allocated To dropdown.
const allocatedToOptions = computed(() =>
  [...new Set((usePage().props.budgetBalances ?? []).map(balance => balance.description))]
)

const receiptTotal = ref('')
const fromAccount = ref(null)

// Sales tax rates, as percentages. Defaults: 13% and 5%.
const rates = ref([13, 5])

// Receipt Total, From Account, Allocated To, one per tax rate, No tax, Total.
const gridColumns = computed(() => ({
  gridTemplateColumns: `minmax(0, 1.1fr) minmax(0, 1.5fr) minmax(0, 1.7fr) repeat(${rates.value.length + 1}, minmax(0, 1fr)) minmax(0, 1fr)`,
}))

const newLine = () => ({
  allocatedTo: '',
  amounts: rates.value.map(() => ''),
  noTax: '',
})

const lines = ref([newLine()])

const isUsed = (line) => line.allocatedTo !== '' || line.noTax !== '' || line.amounts.some(amount => amount !== '')

// When the last line gets filled in, add another empty one below it.
watch(lines, () => {
  if (isUsed(lines.value[lines.value.length - 1])) {
    lines.value.push(newLine())
  }
}, { deep: true })

// "$1,234.50" or "" -> 1234.5 or 0
const toNumber = (value) => parseFloat(String(value ?? '').replace(/[$,\s]/g, '')) || 0

const round2 = (value) => Math.round(value * 100) / 100

const money = (value) => value.toLocaleString('en-CA', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

// Each amount plus its sales tax, plus the no-tax amount.
const lineTotal = (line) => round2(
  line.amounts.reduce((sum, amount, r) => sum + toNumber(amount) * (1 + toNumber(rates.value[r]) / 100), 0)
  + toNumber(line.noTax)
)

// The budget that whatever is left of the receipt goes to.
const remainingAllocatedTo = ref('')

// Receipt Total minus every line's total.
const remaining = computed(() => round2(
  toNumber(receiptTotal.value) - lines.value.reduce((sum, line) => sum + lineTotal(line), 0)
))

const saving = ref(false)
const errors = ref({})
const errorMessages = computed(() => [...new Set(Object.values(errors.value))])

// Reasons Done can't save yet. Every penny has to be allocated: Remaining is
// 0.00, or it has an Allocated To.
function problems() {
  const found = []
  if (toNumber(receiptTotal.value) === 0) found.push('Enter the Receipt Total.')
  if (fromAccount.value === null) found.push('Choose the From Account.')
  if (lines.value.some(line => isUsed(line) && line.allocatedTo === '')) {
    found.push('Choose an Allocated To for every line with an amount.')
  }
  if (remaining.value !== 0 && remainingAllocatedTo.value === '') {
    found.push('Choose an Allocated To for Remaining or make Remaining zero.')
  }
  return found
}

// Nothing entered at all: blank Receipt Total, no From Account, no lines,
// no Remaining budget. (The tax rates don't count.)
const isEmpty = () =>
  String(receiptTotal.value).trim() === ''
  && fromAccount.value === null
  && remainingAllocatedTo.value === ''
  && !lines.value.some(isUsed)

function save() {
  // Done on an empty form does nothing.
  if (isEmpty()) {
    errors.value = {}
    return
  }

  // Tell the user what's missing instead of saving.
  const found = problems()
  if (found.length) {
    errors.value = Object.fromEntries(found.map((message, i) => [i, message]))
    return
  }

  // Only the lines that were used, and only the amounts that were entered.
  const usedLines = lines.value.filter(isUsed).map(line => ({
    allocated_to: line.allocatedTo,
    amounts: [
      ...line.amounts
        .map((amount, r) => ({ amount, sales_tax_rate: toNumber(rates.value[r]) }))
        .filter(({ amount }) => amount !== ''),
      ...(line.noTax !== '' ? [{ amount: line.noTax, sales_tax_rate: 0 }] : []),
    ].map(({ amount, sales_tax_rate }) => ({ amount: toNumber(amount), sales_tax_rate })),
  }))

  // Remaining goes to its budget as one more line (no tax: it's already a final amount).
  if (remainingAllocatedTo.value !== '' && remaining.value !== 0) {
    usedLines.push({
      allocated_to: remainingAllocatedTo.value,
      amounts: [{ amount: remaining.value, sales_tax_rate: 0 }],
    })
  }

  saving.value = true
  router.post('/receipt', {
    receipt_total: toNumber(receiptTotal.value),
    from_account: fromAccount.value,
    lines: usedLines,
  }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      // Start a fresh receipt (keep the tax rates).
      receiptTotal.value = ''
      fromAccount.value = null
      lines.value = [newLine()]
      remainingAllocatedTo.value = ''
      errors.value = {}
    },
    onError: (e) => { errors.value = e },
    onFinish: () => { saving.value = false },
  })
}
</script>

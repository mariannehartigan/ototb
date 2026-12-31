<template>
  <!-- One kind of account (debit or credit): a table. (One is added with the + by
       its section's heading on the Accounts tab: DataTab.vue.) -->
  <div>
    <h2 class="addIncomeTitle">
      {{ title }} <span v-if="hint" class="accountSectionHint">({{ hint }})</span>
    </h2>

    <!-- Table of accounts, once there is at least one. -->
    <template v-if="accounts.length">
      <div class="assetRow upcomingIncomeHeading">
        <div>{{ nameLabel }}</div>
        <div>Balance</div>
        <div>As of</div>
      </div>

      <div v-for="account in accounts" :key="account.id" class="incomeBlock">
        <div class="assetRow incomeTableRow">
          <div>
            <input
              :value="account.description"
              @change="event => save(account, { description: event.target.value })"
            />
            <!-- What it is and what goes with it (from Add an account). -->
            <div v-if="details(account)" class="accountDetails">{{ details(account) }}</div>
          </div>
          <div>
            <MoneyInput
              :model-value="money(account.amount)"
              @change="event => save(account, { amount: event.target.value })"
            />
          </div>
          <div class="assetDate">{{ niceDate(account.date) }}</div>
        </div>
        <!-- Its changes (and its balance's), under it (its arrow). -->
        <LogArrow section="Accounts" :item="account.description" />
      </div>
    </template>

    <p v-else class="accountsNone">None yet: add one with the + below.</p>
  </div>
</template>

<script setup>
import LogArrow from '../Components/LogArrow.vue'
import { router } from '@inertiajs/vue3'
import { money as formatMoney } from '../../money.js'

defineProps({
  // 'debit' or 'credit'
  type: String,
  title: String,
  hint: String,
  accounts: Array,
  // The heading over the account names.
  nameLabel: { type: String, default: 'Name' },
})

function money(amount) {
  return formatMoney(amount ?? 0)
}

// e.g. "Dec 8, 2026"
function niceDate(date) {
  if (!date) return ''
  return new Date(date + 'T00:00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

const KIND_NAMES = {
  bank: 'Bank account', investment: 'Other investment', credit_card: 'Credit card', line_of_credit: 'Line of credit',
  car_loan: 'Car loan', personal_loan: 'Personal loan', student_loan: 'Student loan', other: 'Other',
}
// e.g. "Car loan · 6.9% · $350.00 a month · paid off Jun 2029 (30 months left)"
// (nothing for one with none of them).
function details(account) {
  const parts = []
  if (account.kind && account.kind !== 'bank' && account.kind !== 'credit_card') parts.push(KIND_NAMES[account.kind])
  if (account.interest_rate !== null && account.interest_rate !== undefined) parts.push(`${Number(account.interest_rate)}%`)
  if (account.monthly_payment !== null && account.monthly_payment !== undefined) parts.push(`$${formatMoney(account.monthly_payment)} a month`)
  if (account.end_date) {
    const end = new Date(account.end_date + 'T00:00:00'), now = new Date()
    const left = Math.max(0, (end.getFullYear() - now.getFullYear()) * 12 + end.getMonth() - now.getMonth())
    parts.push(`paid off ${end.toLocaleDateString('en-US', { month: 'short', year: 'numeric' })} (${left} month${left === 1 ? '' : 's'} left)`)
  }
  return parts.join(' · ')
}

// Renaming an account or changing its balance (a new balance is dated today).
function save(account, changes) {
  router.put(`/account/${account.id}`, changes, { preserveScroll: true, preserveState: true })
}

</script>

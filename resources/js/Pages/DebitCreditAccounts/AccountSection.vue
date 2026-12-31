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

// Renaming an account or changing its balance (a new balance is dated today).
function save(account, changes) {
  router.put(`/account/${account.id}`, changes, { preserveScroll: true, preserveState: true })
}

</script>

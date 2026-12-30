<template>
  <!-- One kind of account (debit or credit): a table, then a box for adding one. -->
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
        <!-- Its changes (and its balance's), in the Change Log column. -->
        <LogArrow section="Accounts" :item="account.description" />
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
      </div>
    </template>

    <!-- Form for adding an account, with a label over each field.
         data-enter-form: Enter in a box presses Add (see enterKey.js). -->
    <div class="assetRow addIncomeCard" data-enter-form>
      <div>
        <label class="addIncomeLabel">{{ nameLabel }}</label>
        <input type="text" v-model="form.description">
      </div>
      <div>
        <label class="addIncomeLabel">Balance</label>
        <MoneyInput type="text" v-model="form.amount" placeholder="0.00" />
      </div>
      <div></div>
      <div class="assetAddCol">
        <div v-if="formError" class="addIncomeError">{{ formError }}</div>
        <button type="button" class="addIncomeButton" data-enter-button @click="addAccount">
          <!-- Bank accounts: just "Add account". -->
          Add {{ type === 'debit' ? '' : type + ' ' }}account
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import LogArrow from '../Components/LogArrow.vue'
import { ref } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { money as formatMoney } from '../../money.js'

const props = defineProps({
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

const form = useForm({ type: props.type, description: '', amount: '' })
const formError = ref('')

function addAccount() {
  if (!form.description.trim()) {
    formError.value = 'Enter the account name.'
    return
  }
  if (form.amount !== '' && isNaN(Number(form.amount))) {
    formError.value = 'The balance must be a number.'
    return
  }
  formError.value = ''

  form.post('/account', {
    preserveScroll: true, preserveState: true,
    onSuccess: () => form.reset('description', 'amount'),
  })
}
</script>

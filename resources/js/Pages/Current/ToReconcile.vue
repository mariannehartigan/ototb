<template>
  <!-- Under Reconcile Expense: transactions imported from the bank's download
       file (a CSV, e.g. from RBC's website), oldest first. Reconcile puts one
       in the form above; once it's saved it comes off the list. Skip takes
       one off without reconciling it (e.g. a transfer, a pay, a bill ticked
       paid on the Plan). × at the right closes it (remembered), leaving
       just Import bank file and a way to show it again. -->
  <div class="toReconcile" :class="{ toReconcileClosed: closed }">
    <div class="toReconcileTop">
      <!-- (A title only on the skipped ones, to tell them from the list.) -->
      <div v-if="showSkipped" class="toReconcileTitle">
        Skipped<template v-if="list.length"> ({{ list.length }})</template>
      </div>
      <template v-if="!readonly">
        <button type="button" class="toReconcileImport" :disabled="importing" @click="fileBox?.click()">Import bank file</button>
        <input ref="fileBox" type="file" accept=".csv,text/csv" class="toReconcileFile" @change="importFile" />
        <button v-if="list.length && !showSkipped && !closed" type="button" class="toReconcileLink" @click="skipAll">Skip all</button>
      </template>
      <template v-if="!closed">
        <button v-if="skippedCount || showSkipped" type="button" class="toReconcileLink" @click="toggleSkipped">
          {{ showSkipped ? 'Back to the list' : `Show skipped (${skippedCount})` }}
        </button>
      </template>
      <button v-else-if="list.length" type="button" class="toReconcileLink" @click="setClosed(false)">Show bank transactions ({{ list.length }})</button>
      <div class="toReconcileStatus" :class="{ problem: status.problem }">{{ status.text }}</div>
      <button v-if="!closed" type="button" class="sidePanelClose toReconcileClose" title="Close" aria-label="Close the bank transactions" @click="setClosed(true)">×</button>
    </div>

    <template v-if="!closed">

    <!-- Which of the bank and credit card accounts each account in the
         files is (asked once; can be changed). -->
    <div v-for="bank in bankAccounts" :key="bank.name" class="toReconcileWhich">
      <div>“{{ bank.name }}” in the bank file is</div>
      <select :value="bank.account ?? ''" :disabled="readonly" @change="link(bank.name, $event.target.value)">
        <option value="" disabled>Choose account</option>
        <option v-for="account in debitCreditAccounts" :key="account.id" :value="account.id">{{ account.description }}</option>
      </select>
    </div>

    <div v-if="!list.length && loaded" class="toReconcileEmpty">
      <template v-if="showSkipped">Nothing skipped.</template>
      <template v-else>Download your transactions from your bank's website as a CSV file, then import it here.</template>
    </div>

    <div class="toReconcileList">
      <div
        v-for="transaction in list"
        :key="transaction.id"
        class="toReconcileRow"
        :class="{ active: transaction.id === activeId, moneyIn: transaction.amount > 0 }"
      >
        <div class="toReconcileDate">{{ dayOf(transaction.date) }}</div>
        <div class="toReconcileDescription" :title="transaction.bank_account">{{ transaction.description }}</div>
        <DollarAmount class="toReconcileAmount" :amount="transaction.amount" commas exact />
        <div class="toReconcileButtons">
          <template v-if="!readonly">
            <!-- (Money in, e.g. a pay or a refund: nothing to reconcile.) -->
            <button v-if="!showSkipped && transaction.amount < 0" type="button" class="toReconcileUse" @click="emit('reconcile', transaction)">Reconcile</button>
            <button type="button" class="toReconcileLink" @click="setSkipped(transaction, !showSkipped)">{{ showSkipped ? 'Put back' : 'Skip' }}</button>
          </template>
        </div>
      </div>
    </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onActivated, onMounted, reactive, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import axios from 'axios'
import DollarAmount from '../Components/DollarAmount.vue'

// activeId: the one in the form now.
defineProps({ activeId: { type: Number, default: null } })
const emit = defineEmits(['reconcile'])

const page = usePage()
const readonly = computed(() => !!page.props.activeAccount?.readonly)
const debitCreditAccounts = computed(() => page.props.debitCreditAccounts ?? [])

const list = ref([])
const bankAccounts = ref([])
const skippedCount = ref(0)
const showSkipped = ref(false)
const loaded = ref(false)
const status = reactive({ text: '', problem: false })
const say = (text, problem = false) => { status.text = text; status.problem = problem }

async function refresh() {
  try {
    const { data } = await axios.get('/banktransactions', { params: { skipped: showSkipped.value ? 1 : 0 } })
    list.value = data.transactions
    bankAccounts.value = data.bankAccounts
    skippedCount.value = data.skippedCount
    loaded.value = true
  } catch {
    say("Couldn't load the list", true)
  }
}
onMounted(refresh)
onActivated(refresh)

const fileBox = ref(null)
const importing = ref(false)
// Closed with ×: only Import bank file (and Show bank transactions) left,
// until shown again or a file's imported. (Remembered on this computer.)
const CLOSED = 'toReconcileClosed'
const closed = ref(localStorage.getItem(CLOSED) === '1')
function setClosed(value) {
  closed.value = value
  if (value) localStorage.setItem(CLOSED, '1')
  else localStorage.removeItem(CLOSED)
}

async function importFile(event) {
  const file = event.target.files?.[0]
  event.target.value = ''
  if (!file) return
  setClosed(false)
  importing.value = true
  say('Importing…')
  try {
    const body = new FormData()
    body.append('file', file)
    const { data } = await axios.post('/banktransactions/import', body)
    say(data.added === 0
      ? `Nothing new in that file (all ${data.inFile} were imported before).`
      : `${data.added} new from that file${data.added < data.inFile ? ` (${data.inFile - data.added} were imported before)` : ''}.`)
    showSkipped.value = false
    await refresh()
  } catch (error) {
    say(error.response?.data?.errors?.file?.[0] ?? "Couldn't import that file", true)
  } finally {
    importing.value = false
  }
}

async function setSkipped(transaction, skipped) {
  try {
    await axios.put(`/banktransactions/${transaction.id}`, { skipped })
    list.value = list.value.filter(t => t.id !== transaction.id)
    skippedCount.value += skipped ? 1 : -1
    say('')
  } catch {
    say("Couldn't change that", true)
  }
}

async function skipAll() {
  if (!window.confirm(`Skip all ${list.value.length} on the list? (They can be put back from Show skipped.)`)) return
  try {
    await axios.put('/banktransactions/skipall')
    await refresh()
  } catch {
    say("Couldn't skip them", true)
  }
}

async function link(bankAccount, account) {
  try {
    await axios.put('/banktransactions/link', { bank_account: bankAccount, account: Number(account) })
    await refresh()
  } catch {
    say("Couldn't save that", true)
  }
}

function toggleSkipped() {
  showSkipped.value = !showSkipped.value
  refresh()
}

// "2026-12-15" -> "Dec 15"
const dayOf = date => new Date(`${date}T00:00:00`).toLocaleDateString('en-CA', { month: 'short', day: 'numeric' })

defineExpose({ refresh })
</script>

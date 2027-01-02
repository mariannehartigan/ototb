<template>
  <!-- Same box (size and border) as Current.vue. -->
  <div v-more-below class="current-container">
    <!-- A change from a Budget or Credit line's list (←) that isn't a
         reconciled expense: what it was, in place of the form; Close, back
         to Cash Flow. -->
    <!-- A Budget line's pen: its balance, changed here (as typing into it
         on the line does), with a description of why if wanted. -->
    <div v-if="shownBalance" class="reconcileChange">
      <div class="reconcileFromBank">
        <div class="reconcileChangeTitle">Change Budget: {{ shownBalance.line }}</div>
        <button type="button" class="toReconcileLink" @click="closeBalance">Close</button>
      </div>
      <form class="reconcileChangeDetails" @submit.prevent="saveBalance">
        <div class="reconcileChangeLabel">Balance now</div>
        <div class="reconcileChangeText" :class="{ down: Number(balanceNow) < 0 }">{{ dollarsWithCommas(balanceNow) }}</div>
        <label for="balanceNew">New balance</label>
        <div><MoneyInput id="balanceNew" v-model="balanceForm.amount" type="text" class="reconcileChangeInput reconcileChangeMoney" /></div>
        <template v-if="balanceDifference">
          <div class="reconcileChangeLabel">Change</div>
          <div :class="{ up: balanceDifference > 0, down: balanceDifference < 0 }">{{ signedDollars(balanceDifference) }}</div>
        </template>
        <label for="balanceNote">Description</label>
        <div><input id="balanceNote" v-model="balanceForm.note" type="text" maxlength="255" placeholder="Why it changed (not needed)" class="reconcileChangeInput reconcileChangeWide" /></div>
        <div></div>
        <div class="reconcileChangeSave">
          <button v-if="balanceEdited" type="submit" class="reconcileSave" :disabled="balanceForm.processing">{{ balanceForm.processing ? 'Saving...' : 'Save change' }}</button>
          <span v-else-if="balanceSaved" class="reconcileChangeSaved">Saved</span>
          <span v-if="balanceError" class="error">{{ balanceError }}</span>
        </div>
      </form>
    </div>
    <div v-else-if="shownChange" class="reconcileChange">
      <div class="reconcileFromBank">
        <div class="reconcileChangeTitle">{{ shownChange.section }}: {{ shownChange.line }}</div>
        <button type="button" class="toReconcileLink" @click="closeChange">Close</button>
      </div>
      <!-- What it is now, to change (not on a read-only account): its date
           and how much it changed (not where the balance started), its
           description and who it was by; Save changes once anything is. -->
      <form class="reconcileChangeDetails" @submit.prevent="saveChange">
        <label for="changeDate">Date</label>
        <div>
          <input v-if="canEditChange && !changeIsFirst" id="changeDate" v-model="edit.date" type="date" :max="today()" class="reconcileChangeInput" />
          <span v-else class="reconcileChangeText">{{ niceDay(current.date) }}</span>
          <span v-if="current.time" class="reconcileChangeTime">{{ current.time }}</span>
        </div>
        <template v-if="!changeIsFirst">
          <label for="changeAmount">Change</label>
          <div>
            <input v-if="canEditChange" id="changeAmount" v-model="edit.change" type="text" inputmode="decimal" class="reconcileChangeInput reconcileChangeMoney" :class="{ up: Number(edit.change) > 0, down: Number(edit.change) < 0 }" title="How much it went up (+) or down (−)" />
            <span v-else :class="{ up: current.change > 0, down: current.change < 0 }">{{ signedDollars(current.change) }}</span>
          </div>
          <div class="reconcileChangeLabel">Balance</div>
          <div class="reconcileChangeText">{{ dollarsWithCommas(current.previous) }} → {{ dollarsWithCommas(current.amount) }}</div>
        </template>
        <template v-else>
          <div class="reconcileChangeLabel">Balance</div>
          <div class="reconcileChangeText">{{ dollarsWithCommas(current.amount) }} (where it started)</div>
        </template>
        <template v-if="current.what">
          <div class="reconcileChangeLabel">What happened</div>
          <div class="reconcileChangeText">{{ current.what }}</div>
        </template>
        <label for="changeNote">Description</label>
        <div>
          <input v-if="canEditChange" id="changeNote" v-model="edit.note" type="text" maxlength="255" placeholder="None" class="reconcileChangeInput reconcileChangeWide" />
          <span v-else :class="{ reconcileChangeNone: !current.note }">{{ current.note || 'None' }}</span>
        </div>
        <label for="changeBy">By</label>
        <div>
          <input v-if="canEditChange" id="changeBy" v-model="edit.by" type="text" maxlength="60" class="reconcileChangeInput" />
          <span v-else>{{ current.user || 'Unknown' }}</span>
        </div>
        <div></div>
        <div v-if="canEditChange" class="reconcileChangeSave">
          <button v-if="changeEdited" type="submit" class="reconcileSave" :disabled="savingChange">{{ savingChange ? 'Saving...' : 'Save changes' }}</button>
          <span v-if="changeError" class="error">{{ changeError }}</span>
        </div>
      </form>
      <!-- Its edits since it was made, newest first: what was changed, from
           what to what, who and when. -->
      <div class="reconcileChangeEdits">
        <div class="reconcileChangeEditsTitle">Earlier edits</div>
        <p v-if="!changeEdits.length" class="reconcileChangeNone">None yet.</p>
        <div v-for="(item, i) in changeEdits" :key="i" class="reconcileChangeEdit">
          <div><span class="reconcileChangeEditField">{{ editLabel(item.field) }}:</span> {{ editValue(item.field, item.from) }} → {{ editValue(item.field, item.to) }}</div>
          <div class="reconcileChangeEditWho">{{ item.by }} · {{ editWhen(item.at) }}</div>
        </div>
      </div>
    </div>
    <form v-show="!shownChange && !shownBalance" ref="form" class="reconcile" @submit.prevent="save">
      <!-- Investigating an expense already reconciled (from its balance's
           changes in the column at the right): Update expense once anything
           is changed; Close, a fresh form and back to Cash Flow. -->
      <div v-if="investigating" class="reconcileFromBank">
        <div>Originally entered {{ enteredOn(investigating) }}<template v-if="investigating.enteredBy"> by {{ investigating.enteredBy }}</template></div>
        <button type="button" class="toReconcileLink" @click="closeInvestigating">Close</button>
      </div>
      <!-- Reconciling one from the "To reconcile" list (under the form). -->
      <div v-if="bankTransaction" class="reconcileFromBank">
        <div>From the bank: {{ bankTransaction.description }}</div>
        <button type="button" class="toReconcileLink" @click="clearForm">Cancel</button>
      </div>

      <!-- One grid: the receipt (its Total and From account) on the first
           line, with where it goes beside it; each line after that is
           another part of it. A line: Applied to | Description | each tax
           rate | No tax | Total. A new line appears once the last one is used. -->
      <div class="reconcileLine reconcileHeading" :style="gridColumns">
        <div>Date</div>
        <div>Total</div>
        <div>From account</div>
        <div>Applied to</div>
        <div>Store (optional)</div>
        <div>Description (optional)</div>
        <div v-for="(rate, r) in rates" :key="r" class="reconcileRate">
          <!-- Tax rates can be changed right here. -->
          <span class="reconcileRateWords">Amount at</span>
          <span class="reconcileRateNumber"><input v-model="rates[r]" type="text" inputmode="decimal" />%</span>
        </div>
        <div>No tax</div>
        <div class="reconcileTotal">Total</div>
      </div>

      <div v-for="(line, l) in lines" :key="l" class="reconcileLine" :style="gridColumns">
        <!-- The receipt itself goes on the first line only. -->
        <template v-if="l === 0">
          <input v-model="receiptDate" type="date" class="reconcileDate" />
          <MoneyInput type="text" v-model="receiptTotal" />
          <select v-model="fromAccount">
            <option :value="null" disabled>Choose account</option>
            <option v-for="account in debitCreditAccounts" :key="account.id" :value="account.id">
              {{ account.description }}
            </option>
          </select>
        </template>
        <template v-else>
          <div></div>
          <div></div>
          <div></div>
        </template>
        <select v-model="line.allocatedTo">
          <!-- (Can be chosen again, to take a line back off.) -->
          <option value="">Choose budget</option>
          <option v-for="balance in allocatedToOptions" :key="balance.order_key" :value="balance.order_key">
            {{ balance.description }}
          </option>
        </select>
        <!-- Where it was bought: one for the whole expense (first line). -->
        <StorePicker v-if="l === 0" v-model="store" />
        <div v-else></div>
        <!-- What this part was, if wanted (its budget's explanation on the
             right). -->
        <input
          v-model="line.description"
          type="text"
          class="reconcileDescription"
          maxlength="255"
        />
        <MoneyInput type="text" v-for="(rate, r) in rates" :key="r" v-model="line.amounts[r]" @focus="line.splitting = true" @blur="stopSplitting(line)" />
        <MoneyInput type="text" v-model="line.noTax" @focus="line.splitting = true" @blur="stopSplitting(line)" />
        <DollarAmount class="reconcileTotal" :amount="totalOf(line, l)" commas />
      </div>

      <!-- Whatever is left of the receipt: the budget it goes to, and what it
           was. The budget can always be chosen, even before anything is left. -->
      <div class="reconcileLine reconcileRemaining" :style="gridColumns">
        <div class="reconcileRemainingLabel">Remaining</div>
        <select v-model="remainingAllocatedTo">
          <option value="" disabled>Choose budget</option>
          <option v-for="balance in allocatedToOptions" :key="balance.order_key" :value="balance.order_key">
            {{ balance.description }}
          </option>
        </select>
        <div></div>
        <input
          v-model="remainingDescription"
          type="text"
          class="reconcileDescription"
          maxlength="255"
          :disabled="remaining === 0"
        />
        <DollarAmount class="reconcileTotal" :style="{ gridColumn: rates.length + 8 }" :amount="remaining" commas />
      </div>

      <div v-if="errorMessages.length" class="error reconcileErrors">
        <div v-for="message in errorMessages" :key="message">{{ message }}</div>
      </div>

      <button v-if="!investigating" type="submit" class="reconcileSave" :disabled="saving">Apply</button>
      <button v-else-if="changed" type="submit" class="reconcileSave" :disabled="saving">Update expense</button>
    </form>

    <!-- Once applied: what it changed (e.g. "Reconciled an expense at
         Costco"), with × to close it. -->
    <div v-if="appliedChanges" class="reconcileChanges">
      <div class="sidePanelHead">
        <div class="sidePanelTitle">{{ appliedChanges.title }}</div>
        <button type="button" class="sidePanelClose" title="Close" aria-label="Close" @click="closePanel">×</button>
      </div>
      <ChangeLog :undo-action-id="appliedChanges.undoActionId" />
    </div>

    <ToReconcile ref="toReconcile" :active-id="bankTransaction?.id ?? null" @reconcile="fillFrom" />
  </div>
</template>

<script setup>
import { computed, nextTick, onActivated, onMounted, onUnmounted, ref, watch } from 'vue'
import { router, useForm, usePage } from '@inertiajs/vue3'
import { showJustChanged } from './justChanged.js'
import { sidePanel, showInPanel, closePanel, reconcileRequest, planRequest } from '../../sidePanel.js'
import { dollarsWithCommas } from '../../money.js'
import { shortDate } from '../../shortDate.js'
import ChangeLog from '../ChangeLog.vue'

import StorePicker from './StorePicker.vue'
import ToReconcile from './ToReconcile.vue'

// Debit and credit accounts for the From dropdown.
// The most used first; until then (and among ones used as often), in the
// order they were added.
const debitCreditAccounts = computed(() => [...(usePage().props.debitCreditAccounts ?? [])]
  .sort((a, b) => (b.uses ?? 0) - (a.uses ?? 0) || a.id - b.id))

// The budget balances, as on the right, for Applied to: each by its key
// (two can have the same name, e.g. Tithe).
const allocatedToOptions = computed(() => usePage().props.budgetBalances ?? [])

// The day of the expense: today unless changed (the computer's own day,
// not UTC's).
const today = () => {
  const now = new Date()
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}-${String(now.getDate()).padStart(2, "0")}`
}
const receiptDate = ref(today())
const receiptTotal = ref('')

// Opening Reconcile Expense puts the cursor in the Total, ready to type.
const form = ref(null)
const focusTotal = () => nextTick(() => form.value?.querySelector('.moneyBox input')?.focus())
onMounted(focusTotal)
onActivated(focusTotal)
const fromAccount = ref(null)

// Sales tax rates, as percentages. Defaults: 13% and 5%.
const rates = ref([13, 5])

// Date, Total, From account, Applied to, Store, Description, one per tax rate, No tax,
// Total.
const gridColumns = computed(() => ({
  gridTemplateColumns: `minmax(0, 1.2fr) minmax(0, 0.65fr) minmax(0, 1.15fr) minmax(0, 1.15fr) minmax(0, 1fr) minmax(0, 1fr) repeat(${rates.value.length + 1}, minmax(0, 0.62fr)) minmax(0, 0.6fr)`,
}))

const newLine = () => ({
  allocatedTo: '',
  description: '',
  amounts: rates.value.map(() => ''),
  noTax: '',
  // In one of its amount boxes, or has amounts: no longer the whole Total.
  splitting: false,
})

const lines = ref([newLine()])

// (An amount deleted becomes 0, which is as good as nothing.)
const hasAmount = (amount) => String(amount ?? '').trim() !== '' && toNumber(amount) !== 0
const hasAmounts = (line) => hasAmount(line.noTax) || line.amounts.some(hasAmount)
const isUsed = (line) => line.allocatedTo !== '' || line.description.trim() !== '' || hasAmounts(line)

// The first line, until an amount is typed on it, is the whole receipt: its
// Total is the receipt's Total (so an expense for one budget is just Total,
// From account and Applied to, and a Description if wanted).
// As soon as one of its amount boxes is clicked into, it starts from 0 and
// the Total goes to Remaining; left without an amount, it takes the whole
// Total again.
const takesWholeTotal = (line, l) => l === 0 && !line.splitting && !hasAmounts(line)
const stopSplitting = (line) => {
  if (!hasAmounts(line)) {
    line.splitting = false
  }
}
// Lines that go somewhere: used ones, and the first while it takes the
// whole Total (once there is one).
const counts = (line, l) => isUsed(line) || (takesWholeTotal(line, l) && toNumber(receiptTotal.value) !== 0)

// Another line appears once the last one has an amount (the receipt being
// split up); and when a line's amounts are taken off again, the empty line
// under it goes.
watch(lines, () => {
  if (hasAmounts(lines.value[lines.value.length - 1])) {
    lines.value.push(newLine())
  }
  while (lines.value.length > 1 && !isUsed(lines.value[lines.value.length - 1]) && !hasAmounts(lines.value[lines.value.length - 2])) {
    lines.value.pop()
  }
}, { deep: true })

// "$1,234.50" or "" -> 1234.5 or 0
const toNumber = (value) => parseFloat(String(value ?? '').replace(/[$,\s]/g, '')) || 0

const round2 = (value) => Math.round(value * 100) / 100

import { dollarsWithCommas as money } from '../../money.js'

// Each amount plus its sales tax, plus the no-tax amount.
const lineTotal = (line) => round2(
  line.amounts.reduce((sum, amount, r) => sum + toNumber(amount) * (1 + toNumber(rates.value[r]) / 100), 0)
  + toNumber(line.noTax)
)

// Where whatever is left of the receipt goes (Remaining's budget), and what
// it was.
const remainingAllocatedTo = ref('')
const remainingDescription = ref('')
// Where it was bought (a name: a new one is added to the list on saving).
const store = ref('')

// A line's Total as shown (the first one's is the receipt's, until it has
// amounts of its own).
const totalOf = (line, l) => takesWholeTotal(line, l) ? round2(toNumber(receiptTotal.value)) : lineTotal(line)

// Total (at the left) minus every line's total.
const remaining = computed(() => round2(
  toNumber(receiptTotal.value) - lines.value.reduce((sum, line, l) => sum + totalOf(line, l), 0)
))

// The transaction from the "To reconcile" list being reconciled (null: a
// receipt typed in).
const bankTransaction = ref(null)
const toReconcile = ref(null)

// Reconcile on the list: its Date, Total, From account (the one its bank
// account is) and Store go in the form, ready to choose the budget.
function fillFrom(transaction) {
  clearForm()
  bankTransaction.value = transaction
  receiptDate.value = transaction.date
  receiptTotal.value = Math.abs(transaction.amount).toFixed(2)
  fromAccount.value = transaction.from_account
  store.value = transaction.store ?? ''
  nextTick(() => {
    form.value?.scrollIntoView({ block: 'nearest' })
    form.value?.querySelector(transaction.from_account ? '.reconcileLine:not(.reconcileHeading) select:nth-of-type(2)' : '.reconcileLine:not(.reconcileHeading) select')?.focus()
  })
}

// The expense being investigated (Investigate, in a balance's changes):
// { id, date, budgets and account it changed }, and the form as it was
// loaded, so Update expense shows once something is changed.
const investigating = ref(null)
// What the last Apply changed, under the form (sidePanel.js), until closed.
const appliedChanges = computed(() => sidePanel.view?.kind === 'changes' ? sidePanel.view : null)
// The day it was first saved, here (or its date, if that isn't known).
const enteredOn = receipt => {
  if (!receipt.enteredAt) return niceDate(receipt.date)
  const at = new Date(receipt.enteredAt)
  const pad = n => String(n).padStart(2, '0')
  return niceDate(`${at.getFullYear()}-${pad(at.getMonth() + 1)}-${pad(at.getDate())}`)
}
const loaded = ref('')
const snapshot = () => JSON.stringify([
  receiptDate.value, String(receiptTotal.value), fromAccount.value, store.value.trim(),
  remainingAllocatedTo.value, remainingDescription.value.trim(), rates.value.map(String),
  lines.value.filter(isUsed).map(line => [line.allocatedTo, line.description.trim(), line.amounts.map(String), String(line.noTax)]),
])
const changed = computed(() => investigating.value !== null && snapshot() !== loaded.value)

const niceDate = date => date
  ? new Date(date + 'T00:00').toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' })
  : ''

// Puts a reconciled expense in the form, as it was typed in as near as can
// be: one budget for the whole Total stays just that; otherwise each line
// with its amounts under their tax rates (a rate not there yet is added).
async function investigateReceipt(id) {
  let receipt
  try {
    receipt = (await window.axios.get(`/receipt/${id}`)).data
  } catch {
    errors.value = { load: "That expense couldn't be opened." }
    return
  }
  clearForm()
  const amounts = receipt.lines.flatMap(line => line.amounts)
  for (const { sales_tax_rate: rate } of amounts) {
    if (rate > 0 && !rates.value.some(each => toNumber(each) === rate)) rates.value.push(rate)
  }
  receiptDate.value = receipt.date
  receiptTotal.value = receipt.receipt_total.toFixed(2)
  fromAccount.value = receipt.from_account
  store.value = receipt.store ?? ''
  const whole = receipt.lines.length === 1 && amounts.length === 1
    && amounts[0].sales_tax_rate === 0 && amounts[0].amount === receipt.receipt_total
  lines.value = receipt.lines.map(each => {
    const line = newLine()
    line.allocatedTo = each.budget
    line.description = each.description
    if (!whole) {
      line.splitting = true
      let noTax = 0
      for (const { amount, sales_tax_rate: rate } of each.amounts) {
        const r = rates.value.findIndex(rateHere => toNumber(rateHere) === rate)
        if (rate > 0 && r >= 0) line.amounts[r] = round2(toNumber(line.amounts[r]) + amount).toFixed(2)
        else noTax += amount
      }
      if (noTax !== 0 || each.amounts.every(({ sales_tax_rate }) => sales_tax_rate === 0)) line.noTax = round2(noTax).toFixed(2)
    }
    return line
  })
  investigating.value = {
    id: receipt.id,
    date: receipt.date,
    enteredAt: receipt.entered_at,
    enteredBy: receipt.entered_by,
    budgets: receipt.lines.map(line => line.budget),
    account: receipt.from_account,
  }
  await nextTick()
  loaded.value = snapshot()
  form.value?.scrollIntoView({ block: 'nearest' })
}
// A change that isn't a reconciled expense, shown in place of the form:
// what it is now (fetched, with its edits since), and what's typed over it.
const shownChange = ref(null)
// (A Budget line's balance being changed: its pen, further down.)
const shownBalance = ref(null)
const current = ref({})
const changeEdits = ref([])
const edit = ref({ date: '', change: '', note: '', by: '' })
const savingChange = ref(false)
const changeError = ref('')
const canEditChange = computed(() => !usePage().props.activeAccount?.readonly)
const changeIsFirst = computed(() => current.value.change === null || current.value.change === undefined)
const startOf = row => ({
  date: row.date ?? '',
  change: row.change === null || row.change === undefined ? '' : (row.change > 0 ? '+' : '') + Number(row.change).toFixed(2),
  note: row.note ?? '',
  by: row.user ?? '',
})
let started = startOf({})
const changeEdited = computed(() => JSON.stringify(edit.value) !== JSON.stringify(started))
function showCurrent(row) {
  current.value = { ...row, what: String(row.source ?? '').replace(/^Ticked /, '') }
  started = startOf(row)
  edit.value = { ...started }
}
async function loadChange() {
  const shown = shownChange.value
  if (!shown?.kind) return
  try {
    const { data } = await window.axios.get(`/balanceedit/${shown.kind}/${shown.id}`)
    if (shownChange.value !== shown) return
    showCurrent(data.entry)
    changeEdits.value = data.edits
  } catch {
    changeError.value = 'It couldn\'t be fetched just now.'
  }
}
watch(shownChange, value => {
  changeError.value = ''
  changeEdits.value = []
  if (!value) return
  // (What the list had, straight away; then what's kept, with its edits.)
  showCurrent({ date: value.isoDate, time: value.time, change: value.change, previous: value.previous, amount: value.amount, note: value.note, source: value.what, user: value.user })
  loadChange()
})
function saveChange() {
  const shown = shownChange.value
  if (!shown || !changeEdited.value) return
  const change = String(edit.value.change).replace(/[$,\s]/g, '').replace('−', '-')
  savingChange.value = true
  changeError.value = ''
  router.put(`/balanceedit/${shown.kind}/${shown.id}`, {
    date: changeIsFirst.value ? null : edit.value.date,
    change: changeIsFirst.value ? null : change,
    note: edit.value.note,
    by: edit.value.by,
  }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => { reconcileRequest.balanceEdits++; loadChange() },
    onError: errors => { changeError.value = Object.values(errors)[0] ?? 'It couldn\'t be saved.' },
    onFinish: () => { savingChange.value = false },
  })
}
const EDIT_LABELS = { date: 'Date', change: 'Change', note: 'Description', by: 'By' }
const editLabel = field => EDIT_LABELS[field] ?? field
const niceDay = date => date ? shortDate(new Date(`${date}T00:00:00`)) : ''
const editValue = (field, value) => {
  if (value === null || value === undefined || value === '') return 'none'
  if (field === 'date') return niceDay(value)
  if (field === 'change') return signedDollars(Number(value))
  return `"${value}"`
}
const editWhen = at => at ? new Date(at).toLocaleString('en-CA', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit' }) : ''

// (Asked for before the form was showing, too.)
watch(() => reconcileRequest.receiptId, id => {
  if (!id) return
  reconcileRequest.receiptId = null
  shownChange.value = null
  shownBalance.value = null
  investigateReceipt(id)
}, { immediate: true })

// A change that isn't a reconciled expense (← in a Budget or Credit line's
// list): its details, in place of the form (cleared).
watch(() => shownChange.value?.key ?? null, key => { reconcileRequest.showingChange = key })
function closeChange() {
  shownChange.value = null
  planRequest.n++
}
// A Budget line's balance being changed (its pen): what it is now (kept up
// as it changes), the new balance and a description typed.
const balanceForm = useForm({ amount: '', note: '' })
const balanceError = ref('')
const balanceSaved = ref(false)
const balanceNow = computed(() => {
  const key = shownBalance.value?.key?.replace(/^balance:/, '')
  const line = (usePage().props.budgetBalances ?? []).find(b => String(b.order_key) === key)
  return line ? line.amount : shownBalance.value?.amount
})
const balanceDifference = computed(() => {
  const typed = Number(balanceForm.amount)
  if (balanceForm.amount === '' || Number.isNaN(typed)) return 0
  return Math.round((typed - Number(balanceNow.value)) * 100) / 100
})
const balanceEdited = computed(() => !!balanceDifference.value || !!String(balanceForm.note).trim())
watch(shownBalance, value => {
  balanceError.value = ''
  balanceSaved.value = false
  balanceForm.amount = value ? Number(value.amount).toFixed(2) : ''
  balanceForm.note = ''
})
watch(() => shownBalance.value?.key ?? null, key => { reconcileRequest.showingBalance = key })
function saveBalance() {
  const shown = shownBalance.value
  if (!shown || !balanceEdited.value) return
  balanceError.value = ''
  balanceForm
    .transform(data => ({ amount: balanceDifference.value ? data.amount : balanceNow.value, note: data.note }))
    .put(`/budgetbalance/${shown.id}`, {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        balanceSaved.value = true
        balanceForm.note = ''
        balanceForm.amount = Number(balanceNow.value).toFixed(2)
        // (The line has a new entry now: its id, for another change.)
        const key = shown.key.replace(/^balance:/, '')
        const line = (usePage().props.budgetBalances ?? []).find(b => String(b.order_key) === key)
        if (line && shownBalance.value === shown) shown.id = line.id
        reconcileRequest.balanceEdits++
      },
      onError: errors => { balanceError.value = Object.values(errors)[0] ?? 'It couldn\'t be saved.' },
    })
}
function closeBalance() {
  shownBalance.value = null
  planRequest.n++
}
const signedDollars = value => (value > 0 ? '+' : value < 0 ? '−' : '') + dollarsWithCommas(Math.abs(value))

// The reconciled expense showing (Show) is kept through a
// refresh, in this browser tab, for the account it's on. (What was changed
// in it and not saved isn't.)
const SHOWING_KEY = 'reconcileShowing'
const accountId = () => usePage().props.activeAccount?.id ?? null
watch(() => investigating.value?.id ?? null, id => {
  reconcileRequest.showing = id
  if (id) sessionStorage.setItem(SHOWING_KEY, JSON.stringify({ account: accountId(), receipt: id }))
  else sessionStorage.removeItem(SHOWING_KEY)
})
const kept = (() => {
  try { return JSON.parse(sessionStorage.getItem(SHOWING_KEY) ?? 'null') } catch { return null }
})()
if (kept?.receipt && !investigating.value) {
  if (kept.account === accountId()) investigateReceipt(kept.receipt)
  else sessionStorage.removeItem(SHOWING_KEY)
}

onUnmounted(() => { reconcileRequest.showing = null; reconcileRequest.showingChange = null })

// A fresh receipt (the tax rates kept).
// Close (on an expense already reconciled, opened from a balance's changes):
// the form cleared, and back to Cash Flow.
function closeInvestigating() {
  clearForm()
  planRequest.n++
}

function clearForm() {
  shownChange.value = null
  shownBalance.value = null
  bankTransaction.value = null
  investigating.value = null
  receiptDate.value = today()
  receiptTotal.value = ''
  fromAccount.value = null
  lines.value = [newLine()]
  remainingAllocatedTo.value = ''
  remainingDescription.value = ''
  store.value = ''
  errors.value = {}
}

const saving = ref(false)
const errors = ref({})
const errorMessages = computed(() => [...new Set(Object.values(errors.value))])

// Reasons Apply can't save yet. Every penny has to be allocated: Remaining is
// 0.00, or it has a To.
function problems() {
  const found = []
  if (!receiptDate.value) found.push('Enter the Date.')
  if (toNumber(receiptTotal.value) === 0) found.push('Enter the Total (at the left).')
  if (fromAccount.value === null) found.push('Choose a From account.')
  if (remaining.value !== 0 && remainingAllocatedTo.value === '') {
    found.push('Choose a budget for Remaining.')
  }
  if (lines.value.some((line, l) => counts(line, l) && line.allocatedTo === '')) {
    found.push('Choose what each line is applied to.')
  }
  if (lines.value.some((line, l) => counts(line, l) && !takesWholeTotal(line, l) && !hasAmounts(line))) {
    found.push('Enter an amount for each line.')
  }
  return found
}

// Nothing entered at all: blank Total, no From account, no lines, nothing
// for Remaining. (The tax rates don't count.)
const isEmpty = () =>
  String(receiptTotal.value).trim() === ''
  && fromAccount.value === null
  && remainingAllocatedTo.value === ''
  && remainingDescription.value.trim() === ''
  && store.value.trim() === ''
  && !lines.value.some(isUsed)

function save() {
  // Apply on an empty form does nothing.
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

  // Only the lines that were used, and only the amounts that were entered
  // (the first line, with none, is the whole Total).
  const usedLines = lines.value.map((line, l) => [line, l]).filter(([line, l]) => counts(line, l)).map(([line, l]) => ({
    budget: line.allocatedTo,
    description: line.description.trim(),
    amounts: takesWholeTotal(line, l) ? [{ amount: toNumber(receiptTotal.value), sales_tax_rate: 0 }] : [
      ...line.amounts
        .map((amount, r) => ({ amount, sales_tax_rate: toNumber(rates.value[r]) }))
        .filter(({ amount }) => amount !== ''),
      ...(line.noTax !== '' ? [{ amount: line.noTax, sales_tax_rate: 0 }] : []),
    ].map(({ amount, sales_tax_rate }) => ({ amount: toNumber(amount), sales_tax_rate })),
  }))

  // Remaining goes to its budget as one more line (no tax: it's already a final amount).
  if (remainingAllocatedTo.value !== '' && remaining.value !== 0) {
    usedLines.push({
      budget: remainingAllocatedTo.value,
      description: remainingDescription.value.trim(),
      amounts: [{ amount: remaining.value, sales_tax_rate: 0 }],
    })
  }

  saving.value = true
  const updating = investigating.value
  router[updating ? 'put' : 'post'](updating ? `/receipt/${updating.id}` : '/receipt', {
    date: receiptDate.value,
    receipt_total: toNumber(receiptTotal.value),
    from_account: fromAccount.value,
    store: store.value.trim(),
    bank_transaction_id: bankTransaction.value?.id ?? null,
    lines: usedLines,
  }, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      // Light up, on the right, the budgets and the account it changed, and
      // show what it changed under the form (lit up in the whole Change Log
      // too).
      // (Changed: what it was on before, too.)
      showJustChanged({
        budgets: [...usedLines.map(line => line.budget), ...(updating?.budgets ?? [])],
        accounts: [fromAccount.value, ...(updating ? [updating.account] : [])],
      })
      const saved = usePage().props.lastUndo
      if (saved?.id) showInPanel({ kind: 'changes', title: saved.label, undoActionId: saved.id })
      // Start a fresh receipt (keep the tax rates); one from the list
      // comes off it.
      const fromList = bankTransaction.value !== null
      clearForm()
      if (fromList) toReconcile.value?.refresh()
    },
    onError: (e) => { errors.value = e },
    onFinish: () => { saving.value = false },
  })
}

// (Last, so everything clearForm clears is there already when Reconcile
// Expense opens with a change asked for.)
watch(() => reconcileRequest.change, details => {
  if (!details) return
  reconcileRequest.change = null
  clearForm()
  shownChange.value = details
}, { immediate: true })
// (A Budget line's pen, the same way.)
watch(() => reconcileRequest.balance, details => {
  if (!details) return
  reconcileRequest.balance = null
  clearForm()
  shownBalance.value = { ...details }
}, { immediate: true })
</script>

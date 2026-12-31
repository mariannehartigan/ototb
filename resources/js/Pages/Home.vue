<template>
  <Head title="Home" />

  <div v-if="!user">
    <NotLoggedIn />
  </div>

  <div v-if="user">
    <div class="header">
      <Header
        :setup-done="setupDone"
        @open-accounts="openNewAccount"
        @go="goToTab"
      />
    </div>

    <AccountTabs
      :new-account-open="activeTab.id === 'newAccount'"
      @new-account="openPage(newAccountTab)"
      @back="closePage"
    />

    <!-- The tabs across, under the header (Plan, the one used most, stands
         out). -->
    <div class="tabs">
      <button v-if="user"
        v-for="tab in visibleTabs"
        :key="tab.id"
        @click="chooseTab(tab)"
        :class="{ active: activeTab.id === tab.id && !sidePanel.expanded, primaryTab: tab.id === 'current', setupStep: tab.id in tabSetupDone, setupTab: tab.id in tabSetupDone && !tabSetupDone[tab.id] }"
      ><span class="tabLabel">{{ tab.label }}</span>
      </button>
      <!-- At the right, always: the Change Log's tab. Clicked, the whole
           Change Log across the page, as the open tab; clicked again (or
           Esc), gone, and the tab that was open shows again. -->
      <div class="tabChangeLog" :class="{ active: sidePanel.expanded }">
        <button type="button" class="tabChangeLogName" :aria-pressed="sidePanel.expanded" @click="sidePanel.expanded = !sidePanel.expanded">Change Log</button>
      </div>
    </div>

    <!-- Enter in a box adds or saves it (enterKey.js). -->
    <div class="column2" @keydown="submitOnEnter">
      <!-- A disabled fieldset disables every input and button inside it,
           so a read-only account can be viewed but not changed. -->
      <!-- (Adding a new account works even while a read-only one is shown, and
           so do the tabs that are only for looking: Graphs and History, whose
           dropdowns pick what's shown.) -->
      <!-- While switching accounts (see accountSwitch.js) the page can't be
           changed for a moment, so nothing is saved to the account before. -->
      <fieldset
        class="account-fieldset"
        :disabled="readonly && !usableReadOnly.includes(activeTab.id)"
        :inert="accountSwitch.pending"
      >
        <!-- These tabs, once opened, stay on the page (just hidden) when you
             go to another tab, so anything half-typed in their forms is still
             there when you come back. (Switching accounts starts the page
             afresh.) Each is wrapped in a div, as some have more than one root. -->
        <template v-for="tab in visibleTabs" :key="tab.id">
          <div v-if="keptTabs.includes(tab.id) && openedTabs.has(tab.id)" v-show="activeTab.id === tab.id">
            <component :is="tab.component" :key="undoState.generation" @go="goToTab" />
          </div>
        </template>
        <!-- The other tabs are built afresh each time they're opened. -->
        <component v-if="!keptTabs.includes(activeTab.id)" :is="activeTab.component" :key="undoState.generation" @go="goToTab" />
      </fieldset>
    </div>

    <!-- The whole Change Log across the page, opened with its tab (see
         SidePanel.vue). Outside the fieldset, so it works on a read-only
         account too (Undo isn't offered there). -->
    <aside class="column3" :class="{ column3Expanded: sidePanel.expanded }" :inert="accountSwitch.pending">
      <SidePanel :key="undoState.generation" />
    </aside>

    <UndoNotice v-if="user" />

  </div>
</template>

<script setup>
import { submitOnEnter } from '../enterKey.js'
import { computed, h, markRaw, nextTick, reactive, ref, watch } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import Header from '../Pages/Header.vue'
import NotLoggedIn from '../Pages/NotLoggedIn.vue'
import DataTab from './DataTab.vue'
import Current from './Current/CurrentTab.vue'
import SpreadsheetTab from './Current/SpreadsheetTab.vue'
import History from './History.vue'
import Graphs from './Graphs.vue'
import SidePanel from './Components/SidePanel.vue'
import { sidePanel, panelForAccount, panelForTab, reconcileRequest, planRequest, dataRequest } from '../sidePanel.js'
import AccountTabs from './AccountTabs/AccountTabs.vue'
import UndoNotice from './Components/UndoNotice.vue'
import { undoState } from '../undo.js'
import NewAccount from './AccountTabs/NewAccount.vue'
import { accountSwitch } from '../accountSwitch.js'

const user = computed(() => usePage().props.user)

// Another account shown: the column at the right starts blank again.
watch(() => usePage().props.activeAccount?.id, account => panelForAccount(account ?? null), { immediate: true })
// Esc: the whole Change Log back to its column.
window.addEventListener('keydown', event => { if (event.key === 'Escape') sidePanel.expanded = false })
const readonly = computed(() => !!usePage().props.activeAccount?.readonly)

// One of the tabs DataTab.vue shows (its group).
function dataTab(group) {
  return markRaw({ name: 'DataTab-' + group, render: () => h(DataTab, { group }) })
}

// (Some ids are from older tab names — 'current' was Current — and are kept
// so the open tab and setup marks saved in browsers still apply.)
const tabs = [
  // What the plan is made from (DataTab.vue), on three tabs: Accounts
  // (Bank Accounts, Credit Cards etc. and Mortgage), Income & Expenses (Income and
  // Bills) and Budget. (They were one tab, Data; before that, a tab each:
  // those old ids are their sections now, see dataSections.)
  { id: 'accounts', label: 'Accounts', component: dataTab('accounts') },
  { id: 'cashflow', label: 'Income & Expenses', component: dataTab('cashflow') },
  { id: 'budget', label: 'Budget', component: dataTab('budget') },
  {
    id: 'current',
    label: 'Plan',
    component: markRaw(Current)
  },
  {
    // The account's own sheets (Spreadsheet.vue).
    id: 'spreadsheets',
    label: 'Spreadsheets',
    component: markRaw(SpreadsheetTab)
  },
  {
    id: 'graphs',
    label: 'Trending Graphs',
    component: markRaw(Graphs)
  },
  {
    id: 'history',
    label: 'History',
    component: markRaw(History)
  },
]

// The Accounts, Income & Expenses and Budget tabs' sections, by the ids they had as
// tabs of their own (the set-up steps and a tab saved in a browser still use
// them), and the tab each is on now. (A tab saved as Data: Accounts.)
const dataSections = {
  assets: 'accounts', debts: 'accounts', upcomingIncome: 'cashflow', upcomingFixedExpenses: 'cashflow', upcomingBudget: 'budget',
  data: 'accounts',
}

// Tabs kept on the page once opened (see Home's template): Current,
// Accounts, Income & Expenses, Budget and Spreadsheets. openedTabs is filled in below.
// Usable while a read-only account is shown (nothing on them changes it).
const usableReadOnly = ['newAccount', 'graphs', 'history']

const keptTabs = ['current', 'accounts', 'cashflow', 'budget', 'spreadsheets']
const openedTabs = reactive(new Set())

const visibleTabs = computed(() => tabs)

// A page that isn't a side tab: New account, opened with the + in the account
// tabs row or Manage Accounts in the header menu. Not remembered on refresh.
// (Settings are in the dropdown under the cog on the account's tab.)
const newAccountTab = { id: 'newAccount', label: 'New account', component: markRaw(NewAccount) }
const pages = [newAccountTab.id]
let tabBeforePage = null

function openPage(page) {
  if (!pages.includes(activeTab.value.id)) tabBeforePage = activeTab.value
  activeTab.value = page
}

function openNewAccount() {
  openPage(newAccountTab)
}

// Clicking the current account's tab goes back to the side tab you were on.
function closePage() {
  if (pages.includes(activeTab.value.id)) activeTab.value = tabBeforePage ?? tabById('current')
}

const hasNoIncome = (usePage().props.plannedIncomes ?? []).length === 0

// The open tab is remembered for this browser tab, so a refresh comes back
// to it. Otherwise: Income & Expenses if there's no income yet (e.g. a new user),
// else Current. (One of the old tabs: the tab it's on now.)
// It's remembered per user and account, so signing up or logging in as
// someone else (in the same browser tab) doesn't reopen the last tab.
const savedTabKey = `activeTabId:${user.value?.id ?? ''}:${usePage().props.activeAccount?.id ?? ''}`
const savedTabId = sessionStorage.getItem(savedTabKey)
const savedTab = visibleTabs.value
  .find(tab => tab.id === (dataSections[savedTabId] ?? savedTabId))

const tabById = id => tabs.find(tab => tab.id === id)
const activeTab = ref(savedTab ?? tabById(hasNoIncome ? 'cashflow' : 'current'))
// Investigate (a reconciled expense, in the column at the right): its
// Reconcile Expense is on the Current tab.
watch(() => reconcileRequest.n, () => { activeTab.value = tabById('current') })
function chooseTab(tab) {
  // (The Change Log across the page goes back to its column.)
  sidePanel.expanded = false
  if (tab.id === 'current' && activeTab.value.id === 'current') planRequest.n++
  if (tab.id in GROUP_DONE && activeTab.value.id === tab.id) dataRequest.n++
  activeTab.value = tab
}

watch(activeTab, tab => sessionStorage.setItem(savedTabKey, tab.id))
watch(activeTab, tab => openedTabs.add(tab.id), { immediate: true })
// (Accounts', Income & Expenses' and Budget's columns and the others' kept apart:
// see sidePanel.js.)
watch(activeTab, tab => panelForTab(tab.id), { immediate: true })

// ---- Setting up a new account ----
// Bank Accounts, Credit Cards etc, Income, Bills, Budget (the sections of
// Accounts, Income & Expenses and Budget) and Plan count as set up as below; each of
// those three tabs has a sun on it until its sections are, and Current
// until it is:
//  - Bank Accounts / Credit Cards etc / Income / Bills: as soon as there's at
//    least one entry on the tab (a bank account, a credit account, an income,
//    a bill).
//  - Credit Cards etc and Budget (optional): the same, or once setup is
//    finished.
//  - Plan: 3 seconds after it's opened while Income and Bills both have data.
// Setup is finished once Income and Bills both have data and Plan is opened.
// The header shows the steps (each ticked when done) until all but Budget
// are done.
// What's been done is remembered in this browser, per account.
const page = usePage()
const hasData = computed(() => ({
  upcomingIncome: (page.props.plannedIncomes ?? []).length > 0,
  upcomingFixedExpenses: (page.props.plannedFixedExpenses ?? []).length > 0,
  upcomingBudget: (page.props.plannedBudgets ?? []).length > 0,
  assets: (page.props.debitAccounts ?? []).length > 0,
  debts: (page.props.creditAccounts ?? []).length > 0,
}))

// Keyed by the account's id and when it was made: ids can be reused (e.g. a
// fresh database), and a new account mustn't pick up an old one's progress.
const setupKey = `setupDone:${page.props.activeAccount?.id ?? ''}:${page.props.activeAccount?.created ?? ''}`
const visited = ref(JSON.parse(localStorage.getItem(setupKey) ?? '{}'))

// Bank Accounts and Credit Cards etc only get a sun on a new account: one
// with no income and no bills the first time it's opened in this browser.
// Either way, that's recorded, so an existing account doesn't get it later.
const isNew = !hasData.value.upcomingIncome && !hasData.value.upcomingFixedExpenses
for (const id of ['assets', 'debts']) {
  if (!(id in visited.value)) {
    visited.value = { ...visited.value, [id]: !isNew }
    localStorage.setItem(setupKey, JSON.stringify(visited.value))
  }
}

function remember(marks) {
  if (JSON.stringify(marks) !== JSON.stringify(visited.value)) {
    visited.value = marks
    localStorage.setItem(setupKey, JSON.stringify(marks))
  }
}

watch([activeTab, hasData], () => {
  const marks = { ...visited.value }
  for (const id of ['upcomingIncome', 'upcomingFixedExpenses', 'upcomingBudget', 'assets', 'debts']) {
    if (hasData.value[id]) marks[id] = true
  }
  if (activeTab.value.id === 'current' && hasData.value.upcomingIncome && hasData.value.upcomingFixedExpenses) {
    marks.finished = true
  }
  remember(marks)

  // Plan keeps its sun for 3 seconds once it's open with Income and
  // Bills both filled in.
  if (marks.finished && activeTab.value.id === 'current' && !visited.value.currentDone) {
    setTimeout(() => remember({ ...visited.value, currentDone: true }), 3000)
  }

}, { immediate: true })

const sectionsDone = computed(() => ({
  assets: !!visited.value.assets,
  debts: !!visited.value.debts || !!visited.value.finished,
  upcomingIncome: !!visited.value.upcomingIncome,
  upcomingFixedExpenses: !!visited.value.upcomingFixedExpenses,
  upcomingBudget: !!visited.value.upcomingBudget || !!visited.value.finished,
}))
// Accounts, Income & Expenses and Budget: done once all their sections are.
const GROUP_DONE = {
  accounts: ['assets', 'debts'],
  cashflow: ['upcomingIncome', 'upcomingFixedExpenses'],
  budget: ['upcomingBudget'],
}
const setupDone = computed(() => ({
  ...sectionsDone.value,
  ...Object.fromEntries(Object.entries(GROUP_DONE).map(([tab, ids]) => [tab, ids.every(id => sectionsDone.value[id])])),
  current: !!visited.value.currentDone,
}))
// (The tabs row only has suns for its own tabs: Current, Accounts, Cash
// Flow and Budget.)
const tabSetupDone = computed(() => ({
  current: setupDone.value.current, accounts: setupDone.value.accounts, cashflow: setupDone.value.cashflow, budget: setupDone.value.budget,
}))

// A page can switch to another tab by id; one of the sections of Accounts,
// Income & Expenses or Budget (e.g. from the header's set-up steps) opens its tab at
// that box.
function goToTab(id) {
  if (dataSections[id]) {
    activeTab.value = tabById(dataSections[id])
    nextTick(() => document.getElementById(`data-${id}`)?.scrollIntoView({ block: 'start' }))
    return
  }
  activeTab.value = tabs.find(tab => tab.id === id) ?? activeTab.value
}
</script>
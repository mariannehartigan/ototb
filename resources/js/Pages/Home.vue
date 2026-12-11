<template>
  <Head title="Home" />

  <div v-if="!user">
    <NotLoggedIn />
  </div>

  <div v-if="user">
    <div class="header">
      <Header :show-welcome="!setupFinished" @open-accounts="activeTab = accountsTab" />
    </div>

    <div class="column1 tabs">
      <button v-if="user"
        v-for="tab in visibleTabs"
        :key="tab.id"
        @click="activeTab = tab"
        :class="{ active: activeTab.id === tab.id, setupStep: tab.id in setupDone, setupTab: tab.id in setupDone && !setupDone[tab.id] }"
      >{{ tab.label }}
      </button>
    </div>

    <div class="column2">
      <!-- A disabled fieldset disables every input and button inside it,
           so a read-only account can be viewed but not changed. -->
      <fieldset class="account-fieldset" :disabled="readonly">
        <component v-if="user" :is="activeTab.component" @go="goToTab" />
      </fieldset>
    </div>

    <div class="column3"></div>
    
    <div class="footer"></div>
  </div>
</template>

<script setup>
import { computed, markRaw, ref, watch } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import Header from '../Pages/Header.vue'
import NotLoggedIn from '../Pages/NotLoggedIn.vue'
import UpcomingIncome from './UpcomingIncome/UpcomingIncome.vue'
import UpcomingFixedExpenses from './UpcomingFixedExpenses/UpcomingFixedExpenses.vue'
import Budget from './UpcomingBudget/UpcomingBudgets.vue'
import Current from './Current/CurrentTab.vue'
import Mortgage from './Mortgage.vue'
import History from './History.vue'
import Trends from './Trends.vue'
import DebitCreditAccounts from './DebitCreditAccounts/DebitCreditAccounts.vue'
import Settings from './Settings.vue'
import Accounts from './Accounts.vue'

const user = computed(() => usePage().props.user)
const readonly = computed(() => !!usePage().props.activeAccount?.readonly)

// (Some ids are from older tab names — 'assets' was Assets, 'current' was
// Current — and are kept so the open tab and setup marks saved in browsers
// still apply.)
const tabs = [
  {
    id: 'upcomingIncome',
    label: 'Income',
    component: markRaw(UpcomingIncome)
  },
  {
    id: 'upcomingFixedExpenses',
    label: 'Bills',
    component: markRaw(UpcomingFixedExpenses)
  },
  {
    id: 'upcomingBudget',
    label: 'Budget',
    component: markRaw(Budget)
  },
  {
    // Debit and credit accounts.
    id: 'assets',
    label: 'Accounts',
    component: markRaw(DebitCreditAccounts)
  },
  {
    id: 'current',
    label: 'Plan',
    component: markRaw(Current)
  },
  {
    id: 'mortgage',
    label: 'Mortgage',
    component: markRaw(Mortgage)
  },
  {
    id: 'trends',
    label: 'Trends',
    component: markRaw(Trends)
  },
  {
    id: 'history',
    label: 'History',
    component: markRaw(History)
  },
  {
    id: 'settings',
    label: 'Settings',
    component: markRaw(Settings)
  },
]

// The Mortgage tab only shows if it's turned on in Settings.
const showMortgage = computed(() => !!usePage().props.settings?.[0]?.show_mortgage)
const visibleTabs = computed(() => tabs.filter(tab => tab.id !== 'mortgage' || showMortgage.value))

// Not in the side tabs either: opened from "Accounts" in the account menu.
const accountsTab = { id: 'accounts', label: 'Accounts', component: markRaw(Accounts) }

const hasNoIncome = (usePage().props.plannedIncomes ?? []).length === 0

// The open tab is remembered for this browser tab, so a refresh comes back
// to it. Otherwise: Income if there's no income yet (e.g. a new user),
// else Plan.
// It's remembered per user and account, so signing up or logging in as
// someone else (in the same browser tab) doesn't reopen the last tab.
const savedTabKey = `activeTabId:${user.value?.id ?? ''}:${usePage().props.activeAccount?.id ?? ''}`
const savedTab = [...visibleTabs.value, accountsTab]
  .find(tab => tab.id === sessionStorage.getItem(savedTabKey))

const tabById = id => tabs.find(tab => tab.id === id)
const activeTab = ref(savedTab ?? tabById(hasNoIncome ? 'upcomingIncome' : 'current'))

watch(activeTab, tab => sessionStorage.setItem(savedTabKey, tab.id))

// ---- Setting up a new account ----
// Income, Bills, Budget, Accounts and Plan are highlighted until they're set up:
//  - Income / Bills / Accounts: once it has data (for
//    accounts, a debit or a credit account) and the user has gone to
//    another tab.
//  - Budget (optional): the same, or once setup is finished.
//  - Plan: 3 seconds after it's opened while Income and Bills both
//    have data.
// Setup is finished (and the header's welcome goes away) once Income and
// Bills both have data and Plan is opened.
// What's been done is remembered in this browser, per account.
const page = usePage()
const hasData = computed(() => ({
  upcomingIncome: (page.props.plannedIncomes ?? []).length > 0,
  upcomingFixedExpenses: (page.props.plannedFixedExpenses ?? []).length > 0,
  upcomingBudget: (page.props.plannedBudgets ?? []).length > 0,
  // Accounts: a debit or a credit account counts.
  assets: (page.props.debitAccounts ?? []).length + (page.props.creditAccounts ?? []).length > 0,
}))

const setupKey = `setupDone:${page.props.activeAccount?.id ?? ''}`
const visited = ref(JSON.parse(localStorage.getItem(setupKey) ?? '{}'))

// Accounts only gets a sun on a new account: one with no income and
// no bills the first time it's opened in this browser. Either way, that's
// recorded, so an existing account doesn't get the sun later.
if (!('assets' in visited.value)) {
  const isNew = !hasData.value.upcomingIncome && !hasData.value.upcomingFixedExpenses
  visited.value = { ...visited.value, assets: !isNew }
  localStorage.setItem(setupKey, JSON.stringify(visited.value))
}

function remember(marks) {
  if (JSON.stringify(marks) !== JSON.stringify(visited.value)) {
    visited.value = marks
    localStorage.setItem(setupKey, JSON.stringify(marks))
  }
}

watch([activeTab, hasData], () => {
  const marks = { ...visited.value }
  for (const id of ['upcomingIncome', 'upcomingFixedExpenses', 'upcomingBudget', 'assets']) {
    if (hasData.value[id] && activeTab.value.id !== id) marks[id] = true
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

const setupDone = computed(() => ({
  upcomingIncome: !!visited.value.upcomingIncome,
  upcomingFixedExpenses: !!visited.value.upcomingFixedExpenses,
  upcomingBudget: !!visited.value.upcomingBudget || !!visited.value.finished,
  current: !!visited.value.currentDone,
  assets: !!visited.value.assets,
}))

const setupFinished = computed(() => !!visited.value.finished)

// A page can switch to another tab by id.
function goToTab(id) {
  activeTab.value = tabs.find(tab => tab.id === id) ?? activeTab.value
}
</script>
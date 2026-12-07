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
        v-for="tab in tabs"
        :key="tab.id"
        @click="activeTab = tab"
        :class="{ active: activeTab.id === tab.id, setupTab: tab.id in setupDone && !setupDone[tab.id] }"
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
import History from './History.vue'
import Assets from './Assets.vue'
import Debts from './Debts.vue'
import Settings from './Settings.vue'
import Accounts from './Accounts.vue'

const user = computed(() => usePage().props.user)
const readonly = computed(() => !!usePage().props.activeAccount?.readonly)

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
    id: 'current',
    label: 'Current',
    component: markRaw(Current)
  },
  {
    id: 'history',
    label: 'History',
    component: markRaw(History)
  },
  {
    id: 'assets',
    label: 'Assets',
    component: markRaw(Assets)
  },
  {
    id: 'debts',
    label: 'Debts',
    component: markRaw(Debts)
  },
  {
    id: 'settings',
    label: 'Settings',
    component: markRaw(Settings)
  },
]

// Not in the side tabs either: opened from "Accounts" in the account menu.
const accountsTab = { id: 'accounts', label: 'Accounts', component: markRaw(Accounts) }

const hasNoIncome = (usePage().props.plannedIncomes ?? []).length === 0

// The open tab is remembered for this browser tab, so a refresh comes back
// to it. Otherwise: Income if there's no income yet (e.g. a new user),
// else Current.
// It's remembered per user and account, so signing up or logging in as
// someone else (in the same browser tab) doesn't reopen the last tab.
const savedTabKey = `activeTabId:${user.value?.id ?? ''}:${usePage().props.activeAccount?.id ?? ''}`
const savedTab = [...tabs, accountsTab]
  .find(tab => tab.id === sessionStorage.getItem(savedTabKey))

const activeTab = ref(savedTab ?? (hasNoIncome ? tabs[0] : tabs[3]))

watch(activeTab, tab => sessionStorage.setItem(savedTabKey, tab.id))

// ---- Setting up a new account ----
// Income, Bills, Budget and Current are highlighted until they're set up:
//  - Income / Bills: once it has data and the user has gone to another tab.
//  - Budget (optional): the same, or once setup is finished.
//  - Current: 3 seconds after it's first opened.
// Setup is finished (and the header's welcome goes away) once Income and
// Bills both have data and Current is opened.
// What's been done is remembered in this browser, per account.
const page = usePage()
const hasData = computed(() => ({
  upcomingIncome: (page.props.plannedIncomes ?? []).length > 0,
  upcomingFixedExpenses: (page.props.plannedFixedExpenses ?? []).length > 0,
  upcomingBudget: ['Weekly', 'Monthly', 'Quarterly', 'Yearly', 'OneTime']
    .some(f => (page.props['plannedBudgets' + f] ?? []).length > 0),
}))

const setupKey = `setupDone:${page.props.activeAccount?.id ?? ''}`
const visited = ref(JSON.parse(localStorage.getItem(setupKey) ?? '{}'))

function remember(marks) {
  if (JSON.stringify(marks) !== JSON.stringify(visited.value)) {
    visited.value = marks
    localStorage.setItem(setupKey, JSON.stringify(marks))
  }
}

watch([activeTab, hasData], () => {
  const marks = { ...visited.value }
  for (const id of ['upcomingIncome', 'upcomingFixedExpenses', 'upcomingBudget']) {
    if (hasData.value[id] && activeTab.value.id !== id) marks[id] = true
  }
  if (activeTab.value.id === 'current' && hasData.value.upcomingIncome && hasData.value.upcomingFixedExpenses) {
    marks.finished = true
  }
  remember(marks)

  // Current keeps its highlight for 3 seconds after it's first opened.
  if (activeTab.value.id === 'current' && !visited.value.currentOpened) {
    setTimeout(() => remember({ ...visited.value, currentOpened: true }), 3000)
  }
}, { immediate: true })

const setupDone = computed(() => ({
  upcomingIncome: !!visited.value.upcomingIncome,
  upcomingFixedExpenses: !!visited.value.upcomingFixedExpenses,
  upcomingBudget: !!visited.value.upcomingBudget || !!visited.value.finished,
  current: !!visited.value.currentOpened,
}))

const setupFinished = computed(() => !!visited.value.finished)

// A page can switch to another tab by id.
function goToTab(id) {
  activeTab.value = tabs.find(tab => tab.id === id) ?? activeTab.value
}
</script>
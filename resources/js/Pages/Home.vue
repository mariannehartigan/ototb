<template>
  <Head title="Home" />

  <div v-if="!user">
    <NotLoggedIn />
  </div>

  <div v-if="user">
    <div class="header">
      <Header @open-accounts="activeTab = accountsTab" />
    </div>

    <div class="column1 tabs">
      <button v-if="user"
        v-for="tab in tabs"
        :key="tab.id"
        @click="activeTab = tab"
        :class="{ active: activeTab.id === tab.id }"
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
import Welcome from './Welcome.vue'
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

// Not in the side tabs: shown first when the account has no income yet
// (e.g. a new user's first login).
const welcomeTab = { id: 'welcome', label: 'Welcome', component: markRaw(Welcome) }

// Not in the side tabs either: opened from "Accounts" in the account menu.
const accountsTab = { id: 'accounts', label: 'Accounts', component: markRaw(Accounts) }

const hasNoIncome = (usePage().props.plannedIncomes ?? []).length === 0

// The open tab is remembered for this browser tab, so a refresh comes back
// to it. Otherwise: Welcome if there's no income yet, else Current.
const savedTabKey = 'activeTabId'
const savedTab = [...tabs, welcomeTab, accountsTab]
  .find(tab => tab.id === sessionStorage.getItem(savedTabKey))

const activeTab = ref(savedTab ?? (hasNoIncome ? welcomeTab : tabs[3]))

watch(activeTab, tab => sessionStorage.setItem(savedTabKey, tab.id))

// The Welcome page's buttons switch to a tab by id.
function goToTab(id) {
  activeTab.value = tabs.find(tab => tab.id === id) ?? activeTab.value
}
</script>
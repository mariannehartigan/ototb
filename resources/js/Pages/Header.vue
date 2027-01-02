<template>
  <div class="logo-container">
    <Link href="/">
      <!-- The logo: the happy stick man on top of the bills, and the name. -->
      <Logo class="logo" />
    </Link>
  </div>
  <!-- While a new account is being set up (see Home.vue), the steps show
       here. Each word opens its tab and gets a check once it's done (the
       same as the sun on the tab going away). Once every step but Budget is
       done, the line fades away. -->
  <!-- A one-time message, e.g. "You now have read/write access to the
       Brianna account." after accepting an invitation. Stays until closed,
       in place of the welcome line. -->
  <div v-if="notice" class="header-welcome header-notice" role="status">
    <span class="header-notice-text">{{ notice }}</span>
    <button type="button" class="header-notice-close" aria-label="Close" @click="notice = ''">&times;</button>
  </div>
  <Transition name="header-welcome-fade">
    <div v-if="user && guideVisible && !notice" class="header-welcome">
      <!-- (The {{ ' ' }} keep the spaces around the buttons.) -->
      <span class="header-guide">
        Welcome to On Top of the Bills!<br />
        To get started, start entering{{ ' ' }}
        <button v-bind="step('upcomingIncome')">income<GuideCheck /></button>,{{ ' ' }}
        <button v-bind="step('upcomingFixedExpenses')">bills<GuideCheck /></button>
        {{ ' ' }}and your{{ ' ' }}
        <button v-bind="step('assets')">accounts<GuideCheck /></button>,
        maybe add{{ ' ' }}
        <button v-bind="step('upcomingBudget')">budget<GuideCheck /></button>,
        then check out the{{ ' ' }}
        <button v-bind="step('current')">plan<GuideCheck /></button>!
      </span>
    </div>
  </Transition>
  <div class="links">
    <div v-if="user" class="links-user">
      <!-- "Saving..." while a change is on its way to the server, then
           "Saved" for a moment (see saveStatus below). -->
      <Transition name="save-status-fade">
        <span v-if="saveStatus" class="save-status" :class="'save-status-' + saveStatus" role="status">
          {{ { saving: 'Saving\u2026', saved: 'Saved', failed: 'Not saved' }[saveStatus] }}
        </span>
      </Transition>
      <div class="account-menu" ref="menu">
        <!-- My accounts: the account being viewed (checked), then the others
             this user can open, most recently viewed first; clicking one
             switches to it, like its tab under the header. Then Colours,
             then Account (their name, email address and accounts), Manage
             Accounts and Sign Out. -->
        <!-- A plain avatar (a person in a circle) opens the menu. -->
        <button class="account-menu-toggle" title="Account" aria-label="Account" :aria-expanded="open" @click="open = !open">
          <svg class="account-avatar" viewBox="0 0 32 32" aria-hidden="true">
            <circle cx="16" cy="16" r="16" class="account-avatar-back" />
            <circle cx="16" cy="12.5" r="5.5" class="account-avatar-person" />
            <path d="M6.5 26.5c1.8-4.6 5.4-7 9.5-7s7.7 2.4 9.5 7a14.5 14.5 0 0 1-19 0z" class="account-avatar-person" />
          </svg>
        </button>
        <div v-if="open" class="account-menu-dropdown">
          <button
            v-for="account in menuAccounts"
            :key="account.id"
            type="button"
            class="account-menu-item account-menu-account"
            :class="{ current: account.id === activeAccountId }"
            @click="pickAccount(account)"
          >
            <span class="account-menu-check" aria-hidden="true">{{ account.id === activeAccountId ? '\u2713' : '' }}</span>
            {{ account.description }}<span v-if="account.readonly" class="account-menu-readonly"> (read only)</span>
          </button>
          <div class="account-menu-divider" />
          <!-- Colours ("Colors" where they spell it that way, by
               their IP address's country: see ColorSpelling.php): a window
               to make the page's colours from one colour, and pick the
               pattern behind the boxes (ColorTheme.vue). -->
          <button type="button" class="account-menu-item" @click="open = false; themeOpen = true">{{ $page.props.colorSpelling ?? 'Colour' }}s / Background</button>
          <div class="account-menu-divider" />
          <button type="button" class="account-menu-item" @click="open = false; accountOpen = true">Account</button>
          <button type="button" class="account-menu-item" @click="openAccounts">Manage Accounts</button>
          <button type="button" class="account-menu-item" @click="logOut">Sign Out</button>
        </div>
      </div>
      <AccountWindow v-if="accountOpen" @close="accountOpen = false" @add="accountOpen = false; openAccounts()" />
      <ColorTheme v-if="themeOpen" :spelling="$page.props.colorSpelling ?? 'Colour'" @close="themeOpen = false" />
    </div>
    <div v-else>
      <Link href="/login">Sign in</Link>
      &nbsp;&nbsp;
      <Link href="/createaccount">Create account</Link>
    </div>
  </div>
</template>

<script setup>
import { computed, h, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import Logo from './Components/Logo.vue'
import { switchAccount } from '../accountSwitch.js'
import ColorTheme from './Components/ColorTheme.vue'
import AccountWindow from './Components/AccountWindow.vue'

const page = usePage()

// Saving / Saved / Not saved, for anything sent to the server that changes
// something (not page loads, signing in or out, or switching accounts).
const saveStatus = ref('')
let pendingSaves = 0
let saveFailed = false
let savedTimer = null
const notSaves = ['/activeaccount', '/logout', '/login', '/createaccount']

function isSave(visit) {
  return visit.method !== 'get' && !notSaves.includes(new URL(visit.url).pathname)
}

const stopListening = []
onMounted(() => {
  stopListening.push(
    router.on('start', event => {
      if (!isSave(event.detail.visit)) return
      if (!pendingSaves) saveFailed = false
      pendingSaves++
      clearTimeout(savedTimer)
      saveStatus.value = 'saving'
    }),
    // Validation errors, an error page from the server, or no connection.
    router.on('error', () => { saveFailed = true }),
    router.on('invalid', () => { saveFailed = true }),
    router.on('exception', () => { saveFailed = true }),
    router.on('finish', event => {
      if (!isSave(event.detail.visit)) return
      pendingSaves = Math.max(0, pendingSaves - 1)
      if (pendingSaves) return
      const failed = saveFailed || event.detail.visit.cancelled
      // Saves go one at a time (showNow.js): wait a moment in case the next
      // one starts, so it doesn't flash Saved in between.
      clearTimeout(savedTimer)
      savedTimer = setTimeout(() => {
        saveStatus.value = failed ? 'failed' : 'saved'
        saveFailed = false
        savedTimer = setTimeout(() => { saveStatus.value = '' }, failed ? 5000 : 2000)
      }, 150)
    }),
  )
})
onBeforeUnmount(() => {
  stopListening.forEach(stop => stop())
  clearTimeout(savedTimer)
})
const user = computed(() => page.props.user)
const activeAccountId = computed(() => page.props.activeAccount?.id ?? null)

// The header message, kept until closed (the server sends it only once).
const notice = ref(page.props.notice ?? '')
watch(() => page.props.notice, value => { if (value) notice.value = value })

// The account being viewed first, then the rest, most recently viewed first
// (ones never viewed last, in the tabs' order).
const menuAccounts = computed(() => {
  const accounts = page.props.accounts ?? []
  const current = accounts.filter(account => account.id === activeAccountId.value)
  const others = accounts
    .filter(account => account.id !== activeAccountId.value)
    .map((account, order) => ({ account, order }))
    .sort((a, b) => (b.account.lastViewed ?? 0) - (a.account.lastViewed ?? 0) || a.order - b.order)
    .map(({ account }) => account)
  return [...current, ...others]
})

function pickAccount(account) {
  open.value = false
  if (account.id !== activeAccountId.value) switchAccount(user.value.id, account.id)
}

const open = ref(false)
// The Colours window.
const themeOpen = ref(false)
const accountOpen = ref(false)
const menu = ref(null)

// Asks Home.vue to show the New Account page (Manage Accounts), or a tab by id.
const emit = defineEmits(['open-accounts', 'go'])
const props = defineProps({
  // Which setup steps are done, by tab id (see Home.vue).
  setupDone: { type: Object, default: () => ({}) },
})

// A step in the header's getting-started line: opens its tab, and is
// marked done once that step is finished.
const step = id => ({
  type: 'button',
  class: ['header-guide-step', { done: !!props.setupDone[id] }],
  onClick: () => emit('go', id),
})

// A small check under a finished step (shown by CSS once it's done).
const GuideCheck = () => h('svg', { class: 'header-guide-check', viewBox: '0 0 16 16', 'aria-hidden': 'true' }, [
  h('circle', { cx: 8, cy: 8, r: 8 }),
  h('path', { d: 'M4.5 8.3l2.2 2.2 4.8-4.8' }),
])

// The line shows until every step except Budget (which is optional) is
// done, then stays 2.5 seconds so the last check can be seen, and fades away.
const requiredDone = computed(() =>
  ['upcomingIncome', 'upcomingFixedExpenses', 'assets', 'current'].every(id => props.setupDone[id])
)
const guideVisible = ref(!requiredDone.value)
// (The getting-started line, or a notice: in a strip under the header, the
// page starting below it: layout.css, html.headerStrip.)
watch(() => !!user.value && (!!notice.value || guideVisible.value), on => {
  document.documentElement.classList.toggle('headerStrip', on)
}, { immediate: true })
onBeforeUnmount(() => document.documentElement.classList.remove('headerStrip'))
watch(requiredDone, done => {
  if (done) setTimeout(() => { guideVisible.value = false }, 2500)
})

function openAccounts() {
  open.value = false
  emit('open-accounts')
}

function logOut() {
  open.value = false
  router.delete('/logout')
}

// Close the dropdown when clicking anywhere else.
function closeOnOutsideClick(event) {
  if (menu.value && !menu.value.contains(event.target)) open.value = false
}
onMounted(() => document.addEventListener('click', closeOnOutsideClick))
onBeforeUnmount(() => document.removeEventListener('click', closeOnOutsideClick))
</script>

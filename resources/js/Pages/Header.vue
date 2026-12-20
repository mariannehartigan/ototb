<template>
  <div class="logo-container">
    <Link href="/">
      <!-- <div class="logo">ON TOP OF THE BILLS</div> -->
      <img class="logo" src="../../../public/logo.png" />
    </Link>
  </div>
  <!-- While a new account is being set up (see Home.vue), the steps show
       here. Each word opens its tab and gets a check once it's done (the
       same as the sun on the tab going away). Once every step but Budget is
       done, the line fades away. -->
  <Transition name="header-welcome-fade">
    <div v-if="user && guideVisible" class="header-welcome">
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
      <div class="account-menu" ref="menu">
        <!-- The logged-in user; click for Manage Accounts and Log Out. (Switching
             accounts is in the account tabs under the header.) -->
        <button class="account-menu-toggle" @click="open = !open">
          {{ user.name }} &#9662;
        </button>
        <div v-if="open" class="account-menu-dropdown">
          <button type="button" class="account-menu-item" @click="openAccounts">Manage Accounts</button>
          <button type="button" class="account-menu-item" @click="logOut">Log Out</button>
        </div>
      </div>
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

const user = computed(() => usePage().props.user)

const open = ref(false)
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

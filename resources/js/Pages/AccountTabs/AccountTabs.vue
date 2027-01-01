<template>
  <!-- The row under the header: a tab for each account of the people whose
       account is being viewed (see tabAccounts), and + to add a new one.
       Every account the user can see is in the Account dropdown (Header.vue). -->
  <div ref="strip" class="account-tabs">
    <div
      v-for="account in tabAccounts"
      :key="account.id"
      class="account-tab"
      :class="{ active: account.id === activeAccountId && !newAccountOpen }"
      :data-account="account.id"
      @click="selectAccount(account)"
    >
      <!-- Clicking anywhere on the tab (its padding too) picks the account, or
           for the account being shown opens (or closes) its settings. The
           name is the button for the keyboard: its click reaches the tab. -->
      <button
        type="button"
        class="account-tab-name"
        :title="hasSettings(account) ? 'Click for this account\'s settings' : undefined"
        :aria-expanded="hasSettings(account) ? settingsOpen : undefined"
      >
        {{ account.description }}<span v-if="account.readonly" class="account-tab-readonly"> (read only)</span>
      </button>

      <!-- A cog for the settings too, on the account being shown. The other
           read/write tabs keep a hidden one, so a tab is the same width
           selected or not. (Read-only accounts have none: their settings
           can't be changed.) -->
      <button
        v-if="!account.readonly"
        type="button"
        class="account-tab-cog"
        :class="{ active: settingsOpen && hasSettings(account), 'account-tab-cog-hidden': !hasSettings(account) }"
        :tabindex="hasSettings(account) ? 0 : -1"
        :aria-hidden="!hasSettings(account)"
        :disabled="!hasSettings(account)"
        title="Settings for this account"
        aria-label="Settings for this account"
        :aria-expanded="settingsOpen && hasSettings(account)"
        @click.stop="settingsOpen = !settingsOpen"
      >
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M19.14 12.94a7.07 7.07 0 0 0 .06-.94 7.07 7.07 0 0 0-.06-.94l2.03-1.58a.48.48 0 0 0 .12-.61l-1.92-3.32a.49.49 0 0 0-.59-.22l-2.39.96a7.03 7.03 0 0 0-1.62-.94l-.36-2.54a.48.48 0 0 0-.48-.41h-3.84a.48.48 0 0 0-.48.41l-.36 2.54a7.03 7.03 0 0 0-1.62.94l-2.39-.96a.49.49 0 0 0-.59.22L2.71 8.87a.48.48 0 0 0 .12.61l2.03 1.58a7.07 7.07 0 0 0-.06.94c0 .32.02.63.06.94l-2.03 1.58a.48.48 0 0 0-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.5.38 1.04.7 1.62.94l.36 2.54c.05.24.25.41.48.41h3.84c.24 0 .44-.17.48-.41l.36-2.54a7.03 7.03 0 0 0 1.62-.94l2.39.96c.22.08.47 0 .59-.22l1.92-3.32a.48.48 0 0 0-.12-.61l-2.03-1.58zM12 15.6A3.6 3.6 0 1 1 12 8.4a3.6 3.6 0 0 1 0 7.2z" />
        </svg>
      </button>

      <!-- The settings, in a dropdown under the tab. -->
      <div v-if="settingsOpen && hasSettings(account)" ref="settingsMenu" class="account-settings-menu" :style="settingsPlace" @click.stop>
        <Settings @close="settingsOpen = false" />
      </div>
    </div>

    <button
      type="button"
      class="account-tab account-tab-add"
      :class="{ active: newAccountOpen }"
      title="Add an account"
      aria-label="Add an account"
      @click="emit('new-account')"
    >+</button>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { preloadAccounts, rememberAccount, switchAccount } from '../../accountSwitch.js'
import Settings from '../Settings.vue'

const props = defineProps({
  // The new-account page is open (the + tab is highlighted).
  newAccountOpen: Boolean,
})

// Asks Home.vue to open the new-account page, or to go back to the side tab
// that was open before.
const emit = defineEmits(['new-account', 'back'])

// The settings dropdown under the account being shown. Clicking anywhere
// else, or Esc, closes it.
const settingsOpen = ref(false)
const settingsMenu = ref(null)

function closeOnOutsideClick(event) {
  if (!settingsOpen.value) return
  const menu = Array.isArray(settingsMenu.value) ? settingsMenu.value[0] : settingsMenu.value
  // (The tab and its cog toggle it themselves.)
  if (menu?.contains(event.target) || event.target.closest?.('.account-tab.active, .account-tab-cog')) return
  settingsOpen.value = false
}

function closeOnEscape(event) {
  if (event.key === 'Escape') settingsOpen.value = false
}

// The settings dropdown: under the account's tab (placed on the page, so
// the tabs scrolling sideways don't cut it off).
const settingsPlace = ref(null)
watch(settingsOpen, open => {
  const tab = strip.value?.querySelector('.account-tab.active')
  if (!open || !tab) return
  const place = tab.getBoundingClientRect()
  settingsPlace.value = { top: place.bottom + 'px', left: Math.min(place.left, window.innerWidth * 0.75) + 'px' }
})

// How wide the account tabs are, for the tabs after them in the header
// (tabs.css: --account-tabs-width); the account being shown scrolled into
// sight.
const strip = ref(null)
let sizer = null
const noteWidth = () => {
  if (strip.value) document.documentElement.style.setProperty('--account-tabs-width', strip.value.offsetWidth + 'px')
}
function showActive() {
  strip.value?.querySelector('.account-tab.active')?.scrollIntoView({ block: 'nearest', inline: 'nearest' })
}

onMounted(() => {
  document.addEventListener('mousedown', closeOnOutsideClick)
  document.addEventListener('keydown', closeOnEscape)
  sizer = new ResizeObserver(noteWidth)
  sizer.observe(strip.value)
  noteWidth()
  showActive()
})
onBeforeUnmount(() => {
  document.removeEventListener('mousedown', closeOnOutsideClick)
  document.removeEventListener('keydown', closeOnEscape)
  sizer?.disconnect()
})

const page = usePage()
const accounts = computed(() => page.props.accounts ?? [])
// The tabs are the accounts of the people whose account is being viewed:
// every account (the user's own, or shared with them, read only too) that
// one of the people who can change the viewed account can change. E.g.
// picking Brianna's account in the Account dropdown shows Brianna's
// accounts; picking your own shows yours. The viewed one always has a tab.
const tabAccounts = computed(() => {
  const viewed = accounts.value.find(account => account.id === activeAccountId.value)
  const people = new Set(viewed?.editorIds ?? [])
  return accounts.value.filter(account =>
    account.id === activeAccountId.value
    || (account.editorIds ?? []).some(id => people.has(id)))
})
const activeAccountId = computed(() => page.props.activeAccount?.id ?? null)
watch(activeAccountId, () => nextTick(showActive))
const userId = computed(() => page.props.user?.id ?? null)

// Keep each account's data as it's shown, and load the others' ahead, so
// switching accounts is instant (see accountSwitch.js).
watch(() => page.props, props => rememberAccount(userId.value, activeAccountId.value, props), { immediate: true })
onMounted(() => {
  preloadAccounts(userId.value, accounts.value.map(account => account.id).filter(id => id !== activeAccountId.value))
})

// The account being viewed has settings to open (not while adding a new
// account, and not a read-only one: its settings can't be changed).
function hasSettings(account) {
  return account.id === activeAccountId.value && !props.newAccountOpen && !account.readonly
}

function selectAccount(account) {
  if (account.id !== activeAccountId.value) {
    settingsOpen.value = false
    switchAccount(userId.value, account.id)
  } else if (props.newAccountOpen) {
    emit('back') // back to the side tab that was open
  } else if (hasSettings(account)) {
    settingsOpen.value = !settingsOpen.value
  }
}
</script>

<template>
  <!-- The row under the header: a tab for each account the user can see
       (their own and ones shared with them), and + to add a new one. -->
  <div class="account-tabs">
    <div
      v-for="account in accounts"
      :key="account.id"
      class="account-tab"
      :class="{ active: account.id === activeAccountId && !newAccountOpen }"
    >
      <!-- Clicking the account being shown opens (or closes) its settings. -->
      <button
        type="button"
        class="account-tab-name"
        :title="hasSettings(account) ? 'Click for this account\'s settings' : undefined"
        :aria-expanded="hasSettings(account) ? settingsOpen : undefined"
        @click="selectAccount(account)"
      >
        {{ account.description }}<span v-if="account.readonly" class="account-tab-readonly"> (read only)</span>
      </button>

      <!-- The settings, in a dropdown under the tab. -->
      <div v-if="settingsOpen && hasSettings(account)" ref="settingsMenu" class="account-settings-menu">
        <Settings />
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
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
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
  // (The tab itself toggles it, in selectAccount.)
  if (menu?.contains(event.target) || event.target.closest?.('.account-tab.active')) return
  settingsOpen.value = false
}

function closeOnEscape(event) {
  if (event.key === 'Escape') settingsOpen.value = false
}

onMounted(() => {
  document.addEventListener('mousedown', closeOnOutsideClick)
  document.addEventListener('keydown', closeOnEscape)
})
onBeforeUnmount(() => {
  document.removeEventListener('mousedown', closeOnOutsideClick)
  document.removeEventListener('keydown', closeOnEscape)
})

const page = usePage()
const accounts = computed(() => page.props.accounts ?? [])
const activeAccountId = computed(() => page.props.activeAccount?.id ?? null)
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

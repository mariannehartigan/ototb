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
      <button type="button" class="account-tab-name" @click="selectAccount(account)">
        {{ account.description }}<span v-if="account.readonly" class="account-tab-readonly"> (read only)</span>
      </button>

      <!-- This account's settings (only on the account being shown). -->
      <button
        v-if="account.id === activeAccountId && !newAccountOpen"
        type="button"
        class="account-tab-cog"
        :class="{ active: settingsOpen }"
        title="Settings for this account"
        aria-label="Settings for this account"
        @click="settingsOpen ? emit('back') : emit('open-settings')"
      >
        <svg viewBox="0 0 24 24" aria-hidden="true">
          <path d="M19.14 12.94a7.07 7.07 0 0 0 .06-.94 7.07 7.07 0 0 0-.06-.94l2.03-1.58a.48.48 0 0 0 .12-.61l-1.92-3.32a.49.49 0 0 0-.59-.22l-2.39.96a7.03 7.03 0 0 0-1.62-.94l-.36-2.54a.48.48 0 0 0-.48-.41h-3.84a.48.48 0 0 0-.48.41l-.36 2.54a7.03 7.03 0 0 0-1.62.94l-2.39-.96a.49.49 0 0 0-.59.22L2.71 8.87a.48.48 0 0 0 .12.61l2.03 1.58a7.07 7.07 0 0 0-.06.94c0 .32.02.63.06.94l-2.03 1.58a.48.48 0 0 0-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.5.38 1.04.7 1.62.94l.36 2.54c.05.24.25.41.48.41h3.84c.24 0 .44-.17.48-.41l.36-2.54a7.03 7.03 0 0 0 1.62-.94l2.39.96c.22.08.47 0 .59-.22l1.92-3.32a.48.48 0 0 0-.12-.61l-2.03-1.58zM12 15.6A3.6 3.6 0 1 1 12 8.4a3.6 3.6 0 0 1 0 7.2z" />
        </svg>
      </button>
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
import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'

defineProps({
  // The new-account page is open (the + tab is highlighted).
  newAccountOpen: Boolean,
  // The Settings page is open (the cog is highlighted).
  settingsOpen: Boolean,
})

// Asks Home.vue to open the new-account or Settings page, or to go back
// to the side tab that was open before.
const emit = defineEmits(['new-account', 'open-settings', 'back'])

const accounts = computed(() => usePage().props.accounts ?? [])
const activeAccountId = computed(() => usePage().props.activeAccount?.id ?? null)

function selectAccount(account) {
  if (account.id === activeAccountId.value) {
    emit('back')
    return
  }
  // A fresh page for the other account (not the state of this one).
  router.post('/activeaccount', { account_id: account.id }, { preserveState: false })
}
</script>

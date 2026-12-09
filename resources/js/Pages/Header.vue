<template>
  <div class="logo-container">
    <Link href="/">
      <!-- <div class="logo">ON TOP OF THE BILLS</div> -->
      <img class="logo" src="../../../public/logo.png" />
    </Link>
  </div>
  <!-- A new account gets a welcome until it's set up (see Home.vue).
       It shows for 2 seconds each time the page opens, then fades away. -->
  <Transition name="header-welcome-fade">
    <div v-if="user && showWelcome && welcomeVisible" class="header-welcome">
      Welcome to On Top of the Bills!
    </div>
  </Transition>
  <div class="links">
    <div v-if="user" class="links-user">
      <div class="account-menu" ref="menu">
        <!-- The account being shown; click it to switch accounts or log out. -->
        <button class="account-menu-toggle" @click="open = !open">
          {{ activeAccountName }}<span v-if="activeAccountReadonly"> (Read Only)</span> &#9662;
        </button>
        <div v-if="open" class="account-menu-dropdown">
          <button
            v-for="account in accounts"
            :key="account.id"
            class="account-menu-item"
            :class="{ active: activeAccountId === account.id }"
            @click="selectAccount(account)"
          >
            {{ account.description }}<span v-if="account.readonly"> (read only)</span>
          </button>
          <button type="button" class="account-menu-item account-menu-divider" @click="openAccounts">Accounts</button>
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
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'

const user = computed(() => usePage().props.user)

// Accounts the logged-in user has access to, and the one whose data is shown.
const accounts = computed(() => usePage().props.accounts ?? [])
const activeAccountId = computed(() => usePage().props.activeAccount?.id ?? null)
// Falls back to the user's name if they have no accounts.
const activeAccountName = computed(() => usePage().props.activeAccount?.description ?? user.value?.name)
const activeAccountReadonly = computed(() => !!usePage().props.activeAccount?.readonly)

const open = ref(false)
const menu = ref(null)

function selectAccount(account) {
  open.value = false
  if (account.id === activeAccountId.value) return
  router.post('/activeaccount', { account_id: account.id })
}

// Asks Home.vue to show the Accounts page.
const emit = defineEmits(['open-accounts'])
defineProps({ showWelcome: Boolean })

const welcomeVisible = ref(true)
onMounted(() => setTimeout(() => { welcomeVisible.value = false }, 2000))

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

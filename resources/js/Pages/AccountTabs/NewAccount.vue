<template>
  <!-- Opened with the + in the account tabs. Makes a new account for this
       user and switches to it. -->
  <div class="incomePage">
    <h2 class="addIncomeTitle">Create new account for {{ page.props.user?.name }}</h2>

    <form class="newAccountCard addIncomeCard" @submit.prevent="create">
      <div class="newAccountField">
        <label class="addIncomeLabel" for="newAccountDescription">Description</label>
        <input
          id="newAccountDescription"
          ref="descriptionBox"
          v-model="form.description"
          type="text"
          placeholder="e.g. Household, Business"
        >
      </div>

      <!-- Or start with a copy of all the data of any account this user can
           see (read only ones too); n/a starts it empty. -->
      <div class="newAccountField">
        <label class="addIncomeLabel" for="newAccountCopyFrom">Copy all data from</label>
        <select id="newAccountCopyFrom" v-model="copyFrom">
          <option :value="null">n/a</option>
          <option v-for="account in allAccounts" :key="account.id" :value="account.id">
            {{ account.description }}{{ account.readonly ? ' (read only)' : '' }}
          </option>
        </select>
      </div>

      <button type="submit" class="addIncomeButton" :disabled="form.processing">
        {{ form.processing && copying ? 'Copying…' : 'Create account' }}
      </button>

      <div v-if="form.errors.description" class="addIncomeError newAccountError">{{ form.errors.description }}</div>
    </form>

    <p class="newAccountHint">
      <template v-if="copying && copyFromName">
        It starts with a copy of everything in {{ copyFromName }}: income, bills, budget, accounts, the plan and settings.
        After that, the two are separate: changes to one don't change the other.
      </template>
      <template v-else>It starts empty, with its own income, bills, budget and settings.</template>
    </p>

    <!-- Letting another person into an account, by email: they're sent a
         link to accept (see AccountInvitationController). -->
    <h2 class="addIncomeTitle requestAccessTitle">Permit another user to share a read/write account</h2>

    <p class="newAccountHint permitWarning">
      If you allow another person to access an account of yours that has read/write privileges, they will have EQUAL ACCESS.
      Once accepted, access can only be revoked with the agreement of both parties. (Alternatively, to revoke access you can create another account and copy your data into it.)
    </p>

    <form class="newAccountCard addIncomeCard" @submit.prevent="sendInvitation">
      <div class="newAccountField">
        <label class="addIncomeLabel" for="permitEmail">Email address</label>
        <input
          id="permitEmail"
          v-model="permit.email"
          type="email"
          placeholder="enter email"
        >
      </div>

      <!-- Only accounts this user can edit: a read-only user can't let others in. -->
      <div class="newAccountField">
        <label class="addIncomeLabel" for="permitAccount">Account</label>
        <select id="permitAccount" v-model="permit.accountId">
          <option v-for="account in editableAccounts" :key="account.id" :value="account.id">
            {{ account.description }}
          </option>
        </select>
      </div>

      <div class="accessRadios">
        <label><input v-model="permit.readonly" type="radio" name="permitAccess" :value="false"> Read/write</label>
        <label><input v-model="permit.readonly" type="radio" name="permitAccess" :value="true"> Read only</label>
      </div>

      <button type="submit" class="addIncomeButton" :disabled="permit.processing || !permit.accountId">
        {{ permit.processing ? 'Sending…' : 'Permit' }}
      </button>

      <div v-if="permitError" class="addIncomeError newAccountError">{{ permitError }}</div>
      <div v-else-if="permitSent" class="newAccountHint newAccountError">{{ permitSent }}</div>
    </form>

    <!-- Asking for access to someone else's account, by its owner's email.
         Not sent anywhere yet: the request and approval still need building. -->
    <h2 class="addIncomeTitle requestAccessTitle">Request access to an account</h2>

    <form class="newAccountCard addIncomeCard" @submit.prevent>
      <div class="newAccountField">
        <label class="addIncomeLabel" for="requestAccessEmail">Email address</label>
        <input
          id="requestAccessEmail"
          v-model="request.email"
          type="email"
          placeholder="enter email"
        >
      </div>

      <div class="accessRadios">
        <label><input v-model="request.readonly" type="radio" name="requestAccess" :value="false"> Read/write</label>
        <label><input v-model="request.readonly" type="radio" name="requestAccess" :value="true"> Read only</label>
      </div>

      <button type="submit" class="addIncomeButton" disabled title="Coming soon">Send request</button>
    </form>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'

const page = usePage()
const form = useForm({ description: '', copy_from: null })
const descriptionBox = ref(null)

// Copying: from any account this user can see, or none (n/a, the start).
const allAccounts = computed(() => page.props.accounts ?? [])
const copyFrom = ref(null)
const copying = computed(() => copyFrom.value !== null)
const copyFromName = computed(() => allAccounts.value.find(account => account.id === copyFrom.value)?.description ?? '')

// The accounts this user has read/write access to.
const editableAccounts = computed(() => (page.props.accounts ?? []).filter(account => !account.readonly))
// Starts on the account being viewed, if it's one of them, else the first.
const activeId = page.props.activeAccount?.id
const startAccount = editableAccounts.value.find(account => account.id === activeId) ?? editableAccounts.value[0]

// Both start on read only (the safer choice).
const permit = useForm({ email: '', accountId: startAccount?.id ?? null, readonly: true })
const permitError = computed(() => permit.errors.email || permit.errors.account_id || permit.errors.readonly || '')
const permitSent = ref('')

function sendInvitation() {
  permitSent.value = ''
  const email = permit.email.trim()
  const accountName = editableAccounts.value.find(account => account.id === permit.accountId)?.description ?? ''
  permit
    .transform(data => ({ email, account_id: data.accountId, readonly: data.readonly }))
    .post('/accountinvitations', {
      preserveScroll: true,
      preserveState: true,
      onSuccess: () => {
        permitSent.value = `Invitation to ${accountName} sent to ${email}. They'll get an email with a link to accept.`
        permit.reset('email')
      },
    })
}
const request = ref({ email: '', readonly: true })

onMounted(() => descriptionBox.value?.focus())

function create() {
  // A fresh page for the new account (not the state of the one before).
  form.copy_from = copying.value ? copyFrom.value : null
  form.post('/newaccount', { preserveState: false })
}
</script>

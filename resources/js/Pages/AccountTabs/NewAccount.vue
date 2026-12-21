<template>
  <!-- Opened with the + in the account tabs. Makes a new account for this
       user and switches to it. -->
  <div class="incomePage">
    <h2 class="addIncomeTitle">Create new account under this username</h2>

    <form class="newAccountCard addIncomeCard" @submit.prevent="create">
      <div class="newAccountField">
        <label class="addIncomeLabel" for="newAccountDescription">Description</label>
        <input
          id="newAccountDescription"
          ref="descriptionBox"
          v-model="form.description"
          type="text"
          placeholder="e.g. Household, Cottage, Business"
        >
      </div>

      <button type="submit" class="addIncomeButton" :disabled="form.processing">Create account</button>

      <div v-if="form.errors.description" class="addIncomeError newAccountError">{{ form.errors.description }}</div>
    </form>

    <p class="newAccountHint">
      It starts empty, with its own income, bills, budget and settings.
    </p>

    <!-- Letting another user into the account being viewed, by their email.
         Not sent anywhere yet: still needs building. -->
    <h2 class="addIncomeTitle requestAccessTitle">Permit another user to access this account</h2>

    <form class="newAccountCard addIncomeCard" @submit.prevent>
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

      <button type="submit" class="addIncomeButton" disabled title="Coming soon">Permit</button>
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
const form = useForm({ description: '' })
const descriptionBox = ref(null)

// The accounts this user has read/write access to.
const editableAccounts = computed(() => (page.props.accounts ?? []).filter(account => !account.readonly))
// Starts on the account being viewed, if it's one of them, else the first.
const activeId = page.props.activeAccount?.id
const startAccount = editableAccounts.value.find(account => account.id === activeId) ?? editableAccounts.value[0]

// Both start on read only (the safer choice).
const permit = ref({ email: '', accountId: startAccount?.id ?? null, readonly: true })
const request = ref({ email: '', readonly: true })

onMounted(() => descriptionBox.value?.focus())

function create() {
  // A fresh page for the new account (not the state of the one before).
  form.post('/newaccount', { preserveState: false })
}
</script>

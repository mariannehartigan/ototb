<template>
  <!-- Opened with the + in the account tabs. Makes a new account for this
       user and switches to it. -->
  <div class="incomePage">
    <h2 class="addIncomeTitle">New account</h2>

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
    <h2 class="addIncomeTitle requestAccessTitle">Permit another user</h2>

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
import { onMounted, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'

const form = useForm({ description: '' })
const descriptionBox = ref(null)
// Both start on read only (the safer choice).
const permit = ref({ email: '', readonly: true })
const request = ref({ email: '', readonly: true })

onMounted(() => descriptionBox.value?.focus())

function create() {
  // A fresh page for the new account (not the state of the one before).
  form.post('/newaccount', { preserveState: false })
}
</script>

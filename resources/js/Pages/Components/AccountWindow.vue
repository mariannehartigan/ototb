<template>
  <!-- Account, from the avatar menu: the person's name and the email
       address they sign in with (which they can change, typing their
       password), and the accounts they're on (e.g. Sample family; "view
       only" by one they can look at but not change), with + to add another
       (e.g. a business, or someone whose finances they look after: the New
       account page). Esc, a click outside or Close shuts it. -->
  <Teleport to="body">
    <div class="themeOverlay" @mousedown.self="emit('close')">
      <div class="themeWindow accountWindow" role="dialog" aria-modal="true" aria-label="Account">
        <h2 class="themeTitle">Account</h2>

        <dl class="accountFacts">
          <dt>Name</dt>
          <dd>{{ user?.name }}</dd>
          <dt>Email address</dt>
          <dd>
            <template v-if="!changing">
              {{ user?.email }}
              <button type="button" class="accountChange" @click="startChanging">Change</button>
            </template>
            <form v-else class="accountEmailForm" @submit.prevent="save">
              <label>
                New email address
                <input ref="emailBox" v-model="form.email" type="email" autocomplete="email" required />
              </label>
              <div v-if="form.errors.email" class="error">{{ form.errors.email }}</div>
              <label>
                Your password
                <input v-model="form.current_password" type="password" autocomplete="current-password" required />
              </label>
              <div v-if="form.errors.current_password" class="error">{{ form.errors.current_password }}</div>
              <div class="accountEmailButtons">
                <button type="submit" class="themeApply" :disabled="form.processing">Save</button>
                <button type="button" class="themeCancel" @click="changing = false">Cancel</button>
              </div>
            </form>
            <div v-if="saved" class="accountSaved">Your email address is changed. Sign in with it from now on.</div>
          </dd>
        </dl>

        <h3 class="themeSubtitle">Your account(s)</h3>
        <ul v-if="accounts.length" class="accountList">
          <li v-for="account in accounts" :key="account.id">
            {{ account.description }}
            <span v-if="account.readonly" class="accountAccess">view only</span>
          </li>
        </ul>
        <p v-else class="accountNone">None yet.</p>
        <!-- Under them: what adding another is for, and + at the end to add it. -->
        <div class="accountAddRow">
          <p class="accountAddHint">Add account, e.g. for a business separate from personal finances, or for someone whose finances you look after.</p>
          <button type="button" class="accountAdd" title="Add an account" aria-label="Add an account" @click="emit('add')">
            <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 2.5v11M2.5 8h11" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" /></svg>
          </button>
        </div>

        <div class="accountClose">
          <button type="button" class="themeCancel" @click="emit('close')">Close</button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'

const emit = defineEmits(['close', 'add'])
const page = usePage()
const user = computed(() => page.props.user)
const accounts = computed(() => page.props.accounts ?? [])

// Changing the email address: the new one and their password.
const changing = ref(false)
const saved = ref(false)
const emailBox = ref(null)
const form = useForm({ email: '', current_password: '' })
async function startChanging() {
  form.reset()
  form.clearErrors()
  form.email = user.value?.email ?? ''
  saved.value = false
  changing.value = true
  await nextTick()
  emailBox.value?.select()
}
function save() {
  form.put('/user/email', {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => {
      changing.value = false
      saved.value = true
      form.reset()
    },
    onFinish: () => { form.current_password = '' },
  })
}

// Esc: closed.
const onKey = event => { if (event.key === 'Escape') { event.stopPropagation(); emit('close') } }
onMounted(() => window.addEventListener('keydown', onKey, true))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey, true))
</script>

<style>
.accountWindow {
  width: min(32rem, 94vw);
}

.accountFacts {
  display: grid;
  grid-template-columns: max-content 1fr;
  column-gap: 1.2rem;
  row-gap: 0.7rem;
  margin: 0;
}

.accountFacts dt {
  color: var(--theme-800);
  font-weight: bold;
}

.accountFacts dd {
  margin: 0;
  min-width: 0;
  overflow-wrap: anywhere;
}

.accountChange {
  margin-left: 0.6rem;
  padding: 0.1rem 0.6rem;
  color: var(--theme-800);
  border: 1px solid var(--theme-200);
  border-radius: 0.3rem;
}

.accountChange:hover {
  background-color: var(--theme-50);
}

.accountEmailForm {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.accountEmailForm label {
  display: flex;
  flex-direction: column;
  gap: 0.2rem;
  font-size: 0.9em;
  color: var(--theme-800);
}

.accountEmailForm input {
  padding: 0.3rem 0.4rem;
  font: inherit;
  font-size: 1.1em;
  color: var(--theme-900);
  border: 1px solid var(--theme-dce8d2);
  border-radius: 0.2rem;
}

.accountEmailButtons {
  display: flex;
  gap: 0.6rem;
}

.accountSaved {
  margin-top: 0.4rem;
  color: var(--theme-800);
  font-style: italic;
}

/* Under the accounts: what adding one is for, a round + at the end to add it. */
.accountAddRow {
  display: flex;
  align-items: center;
  gap: 0.7rem;
  margin-top: 0.8rem;
}

.accountAdd {
  flex: none;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 1.8rem;
  height: 1.8rem;
  color: #ffffff;
  background-color: var(--theme-800);
  border-radius: 50%;
}

.accountAdd:hover {
  background-color: var(--theme-900);
}

.accountAdd svg {
  width: 1rem;
  height: 1rem;
}

.accountAddHint {
  margin: 0;
  font-size: 0.9em;
  color: #757575;
}

.accountList {
  margin: 0;
  padding: 0;
  list-style: none;
}

.accountList li {
  display: flex;
  justify-content: space-between;
  padding: 0.3rem 0;
}

.accountAccess,
.accountNone {
  color: var(--theme-8baa6e);
  font-style: italic;
}

.accountClose {
  display: flex;
  justify-content: flex-end;
  margin-top: 1.2rem;
}
</style>

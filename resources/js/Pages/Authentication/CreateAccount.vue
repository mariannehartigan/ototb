<template>
  <Head title="Create Account" />
  <AuthLayout title="Create an account">
    <form novalidate @submit.prevent="createAccount">
      <InvitationNote />
      <div class="authField">
        <label for="create-name">Your name</label>
        <input
          id="create-name"
          v-model="form.name"
          type="text"
          autocomplete="name"
          class="authInput"
          :class="{ authInvalid: errors.name || form.errors.name }"
          @focus="clearError('name')"
          @blur="validateField('name', form)"
        />
        <div class="error">{{ errors.name }}{{ form.errors.name }}</div>
      </div>

      <div class="authField">
        <label for="create-email">Email address</label>
        <input
          id="create-email"
          v-model="form.email"
          type="email"
          autocomplete="email"
          class="authInput"
          :class="{ authInvalid: errors.email || form.errors.email }"
          @focus="clearError('email')"
          @blur="validateField('email', form)"
        />
        <div class="error">{{ errors.email }}{{ form.errors.email }}</div>
      </div>

      <div class="authField">
        <div class="authFieldHead">
          <label for="create-password">Password</label>
          <span class="authHint authSmall">At least 8 characters</span>
        </div>
        <div class="authInputWrap">
          <input
            id="create-password"
            v-model="form.password"
            :type="showPassword ? 'text' : 'password'"
            autocomplete="new-password"
            class="authInput"
            data-eye
            :class="{ authInvalid: errors.password || form.errors.password }"
            @focus="clearError('password')"
            @blur="validateField('password', form)"
          />
          <PasswordEye :show="showPassword" @toggle="showPassword = !showPassword" />
        </div>
        <div class="error">{{ errors.password }}{{ form.errors.password }}</div>
      </div>

      <button type="submit" class="authButton" :disabled="form.processing">Create account</button>

      <p class="authAside">Already have an account? <Link href="/login" class="authLink">Sign in</Link></p>
    </form>
  </AuthLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import PasswordEye from './PasswordEye.vue'
import InvitationNote from './InvitationNote.vue'
import AuthLayout from './AuthLayout.vue'
import { useFormValidation } from '../../composables/validation';

const { errors, validateField, validateForm, clearError } = useFormValidation()

const showPassword = ref(false)

// The invited email, when they came from an invitation link.
const form = useForm({
  name: '',
  email: usePage().props.pendingInvitation?.email ?? '',
  password: '',
})

function createAccount() {
  if (!validateForm(form, ['name', 'email', 'password'])) return
  form.post('/createaccount')
}

</script>
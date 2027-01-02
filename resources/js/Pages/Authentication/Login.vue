<template>
  <Head title="Sign In" />
  <AuthLayout title="Sign in">
    <form novalidate @submit.prevent="login">
      <InvitationNote />
      <div class="authField">
        <label for="login-email">Email address</label>
        <input
          id="login-email"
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
          <label for="login-password">Password</label>
          <Link href="/forgotpassword" class="authLink authSmall">Forgot your password?</Link>
        </div>
        <div class="authInputWrap">
          <input
            id="login-password"
            v-model="form.password"
            :type="showPassword ? 'text' : 'password'"
            autocomplete="current-password"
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

      <button type="submit" class="authButton" :disabled="form.processing">Sign in</button>

      <p class="authAside">New here? <Link href="/createaccount" class="authLink">Create an account</Link></p>
    </form>
  </AuthLayout>
</template>

<script setup>
import { ref, watch } from 'vue'
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import PasswordEye from './PasswordEye.vue';
import InvitationNote from './InvitationNote.vue'
import AuthLayout from './AuthLayout.vue'
import { useFormValidation } from '../../composables/validation'
import { useAuthStore } from '../../stores/authentication'

const { errors, validateField, validateForm, clearError } = useFormValidation()

const showPassword = ref(false)

// The invited email, when they came from an invitation link.
const form = useForm({
  email: usePage().props.pendingInvitation?.email ?? '',
  password: '',
})

const auth = useAuthStore()
watch(() => form.email, (value) => {
  auth.setEmail(value)
})

function login() {
  if (!validateForm(form, ['email', 'password'])) return
  form.post('/login')
}
</script>
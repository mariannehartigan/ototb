<template>
  <Head title="Forgot Password" />
  <AuthLayout title="Reset your password">
    <p class="authLead">Type the email address you sign in with. We'll send you a link to choose a new password.</p>
    <form novalidate @submit.prevent="submit">
      <div class="authField">
        <label for="forgot-email">Email address</label>
        <input
          id="forgot-email"
          v-model="form.email"
          type="email"
          autocomplete="email"
          class="authInput"
          :class="{ authInvalid: errors.email || form.errors.email }"
          @focus="clearError('email')"
        />
        <div class="error">{{ errors.email }}{{ form.errors.email }}</div>
      </div>

      <button type="submit" class="authButton" :disabled="form.processing">Send reset link</button>

      <p class="authAside"><Link href="/login" class="authLink">Back to sign in</Link></p>
    </form>
  </AuthLayout>
</template>

<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3'
import AuthLayout from './AuthLayout.vue'
import { useFormValidation } from '../../composables/validation'
import { useAuthStore } from '../../stores/authentication'

const { errors, validateField, validateForm, clearError } = useFormValidation()

const form = useForm({
  email: useAuthStore().email ?? '',
})

function submit() {
  if (!validateForm(form, ['email'])) return
  form.post('/forgotpassword')
}
</script>
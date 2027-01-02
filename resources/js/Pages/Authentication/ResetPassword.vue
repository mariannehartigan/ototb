<template>
  <Head title="Reset Password" />
  <AuthLayout title="Choose a new password">
    <p class="authLead">For <strong>{{ props.email }}</strong></p>
    <form novalidate @submit.prevent="submit">
      <div class="authField">
        <div class="authFieldHead">
          <label for="reset-password">New password</label>
          <span class="authHint authSmall">At least 8 characters</span>
        </div>
        <div class="authInputWrap">
          <input
            id="reset-password"
            v-model="form.password"
            :type="showPassword ? 'text' : 'password'"
            autocomplete="new-password"
            class="authInput"
            data-eye
            :class="{ authInvalid: errors.password || form.errors.password }"
            @focus="clearError('password')"
          />
          <PasswordEye :show="showPassword" @toggle="showPassword = !showPassword" />
        </div>
        <div class="error">{{ errors.password }}{{ form.errors.password }}{{ form.errors.email }}</div>
      </div>

      <button type="submit" class="authButton" :disabled="form.processing">Save new password</button>
    </form>
  </AuthLayout>
</template>

<script setup>
import { ref } from 'vue'
import { Head, useForm } from '@inertiajs/vue3'
import PasswordEye from './PasswordEye.vue'
import AuthLayout from './AuthLayout.vue'
import { useFormValidation } from '../../composables/validation'

const props = defineProps({
  token: String,
  email: String,
})

const showPassword = ref(false)

const { errors, validateField, validateForm, clearError } = useFormValidation()

const form = useForm({
  token: props.token,
  email: props.email,
  password: '',
})

function submit() {
  if (!validateForm(form, ['password'])) return
  form.post('/resetpassword')
}
</script>


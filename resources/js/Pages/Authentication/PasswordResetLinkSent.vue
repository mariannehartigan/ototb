<template>
  <Head title="Check Your Email" />
  <AuthLayout title="Check your email">
    <p class="authLead">If there's an account for <strong>{{ props.email }}</strong>, we've sent it a link to choose a new password.</p>
    <p class="authLead">The link works for 10 minutes. Nothing there? Check your junk folder, or send another.</p>
    <p class="authAside"><Link href="/forgotpassword" class="authLink">Send another link</Link> &nbsp;or&nbsp; <Link href="/login" class="authLink">back to sign in</Link></p>
  </AuthLayout>
</template>

<script setup>
import { Head, Link } from '@inertiajs/vue3'
import AuthLayout from './AuthLayout.vue'
const props = defineProps({
  email: String,
})
</script>
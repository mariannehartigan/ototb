<template>
  <!-- The first page, for someone not signed in: the logo on its sage
       field, and under it the two ways in (the sign-in screens keep the
       logo where it is, so the form seems to arrive under it). -->
  <AuthLayout>
    <p class="authWelcome">Plan every pay, see every bill coming, and know what's left to budget.</p>
    <Link href="/login" class="authButton">Sign in</Link>
    <Link href="/createaccount" class="authButton authButtonQuiet">Create an account</Link>
  </AuthLayout>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'
import AuthLayout from './Authentication/AuthLayout.vue'
</script>

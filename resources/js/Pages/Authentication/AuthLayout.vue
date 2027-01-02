<template>
  <!-- The sign-in screens (and the first page, NotLoggedIn.vue): the logo
       on its sage field, as on the first page, and under it the form (or
       the first page's buttons), straight on the field, rising into place
       once when the page opens. -->
  <main class="authPage">
    <Link href="/" class="authLogo" aria-label="On Top of the Bills">
      <img src="../../../../public/homescreen-logo.jpg" alt="" />
    </Link>
    <div class="authBody">
      <h1 v-if="title" class="authTitle">{{ title }}</h1>
      <slot />
    </div>
  </main>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'

defineProps({
  // The screen's heading, e.g. "Sign in" (none on the first page).
  title: { type: String, default: '' },
})
</script>

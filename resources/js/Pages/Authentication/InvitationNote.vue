<template>
  <!-- On the sign-in and create-account pages: who's inviting them while an
       invitation link waits for them to sign in, or a message (e.g. the link
       has expired). -->
  <div v-if="invitation" class="auth-invitation-note">
    Sign in or create an account to accept {{ invitation.from }}'s invitation.
  </div>
  <div v-else-if="notice" class="auth-invitation-note">{{ notice }}</div>
</template>

<script setup>
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

const page = usePage()
const invitation = computed(() => page.props.pendingInvitation)
const notice = computed(() => page.props.notice)
</script>

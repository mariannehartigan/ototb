<template>
  <!-- On the sign-in and create-account pages, after opening an invitation
       link: what to do next. Or a message (e.g. the link has expired). -->
  <div v-if="invitation?.message" class="auth-invitation-note">
    {{ invitation.message }} Sign in as {{ invitation.email }} to see it.
  </div>
  <div v-else-if="invitation" class="auth-invitation-note">
    Create a login with {{ invitation.email }} to accept {{ invitation.from }}'s invitation.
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

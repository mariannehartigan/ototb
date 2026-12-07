<template>
  <!-- Shown when an account has no income yet (e.g. a new user's first login). -->
  <div class="welcome">
    <h1 class="welcomeTitle">Welcome to On Top Of The Bills!</h1>
    <p class="welcomeText">Get started by entering your income and your bills.</p>

    <div class="welcomeButtons">
      <button type="button" @click="emit('go', 'upcomingIncome')">Enter your income</button>
      <button type="button" @click="emit('go', 'upcomingFixedExpenses')">Enter your bills</button>
    </div>
  </div>
</template>

<script setup>
// "go" asks Home.vue to switch to the tab with that id.
const emit = defineEmits(['go'])
</script>

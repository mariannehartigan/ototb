<template>
  <!-- Today's changes: a column at the far right of the Plan tab, always
       there ("No changes yet today." when there are none), listing what
       Budget or Credit has had added or changed (e.g. "Weekly budget
       applied", −$25.00, was $910.61), in the
       order their lines are in Budget, then Credit. Each stays until the
       end of the day it was made, or for an hour if made at 11 pm or
       later (showUntil.js), then fades away. (Called "Recent changes" in
       that hour after midnight, while one from yesterday still shows.) -->
  <Transition name="recentColumn">
    <aside class="recentChanges" aria-label="Recent changes">
      <h3 class="balancesSectionTitle">{{ title }}</h3>
      <p v-if="!shown.length" class="recentChangesNone">No changes yet today.</p>
      <TransitionGroup v-more-below tag="div" name="recentChange" class="recentChangesList">
        <!-- Each: a tile, its edge green for up, red for down (the theme's
             for one just added): the line and how much it changed; what
             the app did or was typed with it (not just "Changed"); the
             amount before and after; who and when. -->
        <div v-for="change in shown" :key="change.key" class="recentChange" :class="change.change === null ? 'added' : change.change < 0 ? 'down' : 'up'">
          <div class="recentChangeLine">
            <span class="recentChangeName">{{ change.line }}</span>
            <span v-if="change.change !== null" class="recentChangeBy">{{ signed(change.change) }}</span>
            <span v-else class="recentChangeBy">Added</span>
          </div>
          <div v-if="described(change)" class="recentChangeWhat">{{ described(change) }}</div>
          <div class="recentChangeAmounts">
            <template v-if="change.change !== null">
              <span class="recentChangeWas">{{ dollarsWithCommas(change.previous) }}</span>
              <span class="recentChangeArrow" aria-label="to">→</span>
            </template>
            <span class="recentChangeNow">{{ dollarsWithCommas(change.amount) }}</span>
          </div>
          <div class="recentChangeWho">{{ change.user }} · {{ when(change.at) }}</div>
        </div>
      </TransitionGroup>
    </aside>
  </Transition>
</template>

<script setup>
import { computed, onBeforeUnmount, ref } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { dollarsWithCommas } from '../../money.js'
import { showUntil } from '../../showUntil.js'

const page = usePage()

// Checked again every half minute, so each goes when its time's up.
const now = ref(Date.now())
const timer = setInterval(() => { now.value = Date.now() }, 30 * 1000)
onBeforeUnmount(() => clearInterval(timer))

// In the order their lines are in: Budget's first, as Budget lists them,
// then Credit's, as Credit does; a line's own, newest first.
const placeOf = computed(() => {
  const places = {}
  ;(page.props.budgetBalances ?? []).forEach((line, i) => { places['Budget|' + line.description] ??= i })
  ;(page.props.creditAccounts ?? []).forEach((account, i) => { places['Credit|' + account.description] ??= 10000 + i })
  return places
})
const place = change => placeOf.value[change.section + '|' + change.line] ?? (change.section === 'Credit' ? 19999 : 9999)
const shown = computed(() => (page.props.recentChanges ?? [])
  .filter(change => now.value < showUntil(change.at))
  .slice()
  .sort((a, b) => place(a) - place(b) || (a.at < b.at ? 1 : a.at > b.at ? -1 : 0)))

// "Today's changes"; "Recent changes" while one made before today still
// shows (one made at 11 pm or later, for its hour).
const title = computed(() => {
  const today = new Date(now.value).toDateString()
  return shown.value.some(change => new Date(change.at).toDateString() !== today) ? 'Recent changes' : "Today's changes"
})

// What to say about it: what the app did or was typed with it (a plain
// "Changed" or "Added" left out: the amounts and the tile say so).
const described = change => [['Changed', 'Added'].includes(change.what) ? '' : change.what, change.note ?? ''].filter(Boolean).join(': ')

const signed = amount => (amount > 0 ? '+' : '') + dollarsWithCommas(amount)

// "9:15 am" (made today), else "Thu 11:40 pm".
function when(at) {
  const date = new Date(at)
  const time = date.toLocaleTimeString('en-CA', { hour: 'numeric', minute: '2-digit' }).replace(/\./g, '')
  return date.toDateString() === new Date(now.value).toDateString()
    ? time
    : `${date.toLocaleDateString('en-CA', { weekday: 'short' })} ${time}`
}
</script>

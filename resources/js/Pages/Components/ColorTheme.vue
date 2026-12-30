<template>
  <!-- Colour theme ("Color theme" where they spell it that way), from the
       avatar menu: colours to pick from (or any colour), each making a whole
       theme from that one colour (theme.js). The page shows the picked one
       straight away; Apply keeps it, Cancel (or Esc, or a click outside)
       puts back the one there was. -->
  <Teleport to="body">
    <div class="themeOverlay" @mousedown.self="cancel">
      <div class="themeWindow" role="dialog" aria-modal="true" :aria-label="spelling + ' theme'">
        <h2 class="themeTitle">{{ spelling }} theme</h2>
        <p class="themeHint">Pick a {{ spelling.toLowerCase() }} and the whole page takes on a theme made from it.</p>

        <div class="themeSwatches">
          <button
            v-for="suggestion in suggestions"
            :key="suggestion.color"
            type="button"
            class="themeSwatch"
            :class="{ picked: same(picked, suggestion.color) }"
            :aria-pressed="same(picked, suggestion.color)"
            @click="pick(suggestion.color)"
          >
            <!-- Its theme's light, middle and dark. -->
            <span class="themeSwatchColors" aria-hidden="true">
              <span :style="{ backgroundColor: suggestion.theme['100'] }" />
              <span :style="{ backgroundColor: suggestion.theme['500'] }" />
              <span :style="{ backgroundColor: suggestion.theme['800'] }" />
            </span>
            <span class="themeSwatchName">{{ suggestion.name }}</span>
          </button>

          <!-- Any other colour. -->
          <label class="themeSwatch themeOwn" :class="{ picked: ownPicked }">
            <span class="themeSwatchColors themeOwnColors" aria-hidden="true">
              <span :style="{ backgroundColor: ownTheme['100'] }" />
              <span :style="{ backgroundColor: ownTheme['500'] }" />
              <span :style="{ backgroundColor: ownTheme['800'] }" />
            </span>
            <span class="themeSwatchName">Your own</span>
            <input type="color" class="themeOwnInput" :value="own" @input="pick($event.target.value, true)" />
          </label>
        </div>

        <div class="themeButtons">
          <button type="button" class="themeApply" @click="apply">Apply</button>
          <button type="button" class="themeCancel" @click="cancel">Cancel</button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { BASE, SUGGESTIONS, applyTheme, makeTheme, themePreview } from '../../theme.js'

const props = defineProps({ spelling: { type: String, default: 'Colour' } })
const emit = defineEmits(['close'])

const page = usePage()
const saved = page.props.user?.theme_color ?? null
const same = (a, b) => (a ?? BASE).toUpperCase() === (b ?? BASE).toUpperCase()

const suggestions = SUGGESTIONS.map(s => ({ ...s, theme: makeTheme(s.color) }))
const picked = ref(saved ?? BASE)
// "Your own": the saved colour if it isn't one of the suggestions.
const own = ref(saved && !SUGGESTIONS.some(s => same(s.color, saved)) ? saved : '#4DB6AC')
const ownTheme = computed(() => makeTheme(own.value))
const ownPicked = computed(() => same(picked.value, own.value) && !SUGGESTIONS.some(s => same(s.color, picked.value)))

// Shown on the page straight away (not yet kept).
function pick(color, isOwn = false) {
  if (isOwn) own.value = color
  picked.value = color
  themePreview.on = true
  applyTheme(color)
}

// Kept: the window closes straight away (the page already shows it), and
// only the person's details come back (not the whole page).
function apply() {
  if (same(picked.value, saved)) return close()
  const color = picked.value
  emit('close')
  router.put('/theme', { theme_color: same(color, BASE) ? null : color }, {
    only: ['user'],
    preserveScroll: true,
    preserveState: true,
    onFinish: () => {
      themePreview.on = false
      applyTheme(page.props.user?.theme_color ?? null)
    },
  })
}

function cancel() {
  close()
}

function close() {
  themePreview.on = false
  applyTheme(page.props.user?.theme_color ?? null)
  emit('close')
}

const onKey = event => { if (event.key === 'Escape') { event.stopPropagation(); cancel() } }
onMounted(() => window.addEventListener('keydown', onKey, true))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey, true))
</script>

<style>
.themeOverlay {
  position: fixed;
  inset: 0;
  z-index: 100;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: rgba(0, 0, 0, 0.25);
}

.themeWindow {
  width: min(34rem, 92vw);
  padding: 1.6rem 1.8rem 1.4rem;
  background-color: #ffffff;
  border-radius: 0.6rem;
  box-shadow: 0 1rem 2.5rem rgba(0, 0, 0, 0.25);
  color: var(--theme-900);
}

.themeTitle {
  font-size: 1.25em;
  font-weight: bold;
}

.themeHint {
  margin: 0.3rem 0 1.1rem;
  color: var(--theme-800);
}

.themeSwatches {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 0.6rem;
}

.themeSwatch {
  position: relative;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.35rem;
  padding: 0.55rem 0.3rem 0.45rem;
  border: 2px solid transparent;
  border-radius: 0.5rem;
  color: #424242;
  cursor: pointer;
}

.themeSwatch:hover {
  background-color: #F5F5F5;
}

.themeSwatch.picked {
  border-color: var(--theme-800);
  background-color: var(--theme-50);
}

/* Light, middle and dark, side by side in a rounded bar. */
.themeSwatchColors {
  display: flex;
  width: 4.2rem;
  height: 1.7rem;
  border-radius: 0.4rem;
  overflow: hidden;
  box-shadow: inset 0 0 0 1px rgba(0, 0, 0, 0.12);
}

.themeSwatchColors > span {
  display: block;
  flex: 1;
}

.themeSwatchName {
  font-size: 0.85em;
}

/* "Your own": the browser's colour picker, over the whole swatch. */
.themeOwnInput {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  cursor: pointer;
}

.themeButtons {
  display: flex;
  gap: 0.6rem;
  margin-top: 1.3rem;
}

.themeApply {
  padding: 0.45rem 1.4rem;
  color: #ffffff;
  background-color: var(--theme-800);
  border-radius: 0.3rem;
}

.themeApply:hover {
  background-color: var(--theme-900);
}

.themeCancel {
  padding: 0.45rem 1.1rem;
  color: var(--theme-800);
  border: 1px solid var(--theme-200);
  border-radius: 0.3rem;
}

.themeCancel:hover {
  background-color: var(--theme-50);
}
</style>

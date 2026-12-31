<template>
  <!-- Colours ("Colors" where they spell it that way), from the
       avatar menu: colours to pick from (or any colour), each making a whole
       theme from that one colour (theme.js). The page shows the picked one
       straight away; Apply keeps it, Cancel (or Esc, or a click outside)
       puts back the one there was. "Your own" opens a big colour picker to
       the right of the window. Background: the pattern behind the boxes, in
       the theme's colours (patterns.css), shown straight away the same way. -->
  <Teleport to="body">
    <div class="themeOverlay" @mousedown.self="cancel">
      <div class="themeWindow" role="dialog" aria-modal="true" :aria-label="spelling + 's'">
        <h2 class="themeTitle">{{ spelling }}s</h2>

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

          <!-- Any other colour: clicked, a big picker opens to the right of
               the window (OwnColorPicker.vue). -->
          <button
            type="button"
            class="themeSwatch themeOwn"
            :class="{ picked: ownPicked }"
            :aria-expanded="ownOpen"
            @click="openOwn"
          >
            <span class="themeSwatchColors themeOwnColors" aria-hidden="true">
              <span :style="{ backgroundColor: ownTheme['100'] }" />
              <span :style="{ backgroundColor: ownTheme['500'] }" />
              <span :style="{ backgroundColor: ownTheme['800'] }" />
            </span>
            <span class="themeSwatchName">Your own</span>
          </button>
        </div>

        <h3 class="themeSubtitle">Background</h3>
        <div class="themePatterns">
          <button
            v-for="pattern in PATTERNS"
            :key="pattern.name"
            type="button"
            class="themePattern"
            :class="{ picked: pickedPattern === pattern.name }"
            :aria-pressed="pickedPattern === pattern.name"
            @click="pickPattern(pattern.name)"
          >
            <!-- The pattern itself, in the picked colours, with a white box
                 on it like the page's. -->
            <span class="patternTile" :class="pattern.name" :style="tileStyle(pattern)" aria-hidden="true"><span class="patternTileBox" /></span>
            <span class="themeSwatchName">{{ pattern.label }}</span>
          </button>
        </div>

        <!-- Apply and Cancel: at the bottom, always in sight however far
             the window is scrolled. -->
        <div class="themeButtons">
          <button type="button" class="themeApply" @click="apply">Apply</button>
          <button type="button" class="themeCancel" @click="cancel">Cancel</button>
        </div>
      </div>

      <!-- "Your own", big, to the right of the window. -->
      <div v-if="ownOpen" class="themeOwnPanel" role="group" aria-label="Your own">
        <div class="themeOwnPanelHead">
          <h3 class="themeOwnPanelTitle">Your own</h3>
          <button type="button" class="themeOwnPanelClose" title="Close" aria-label="Close" @click="ownOpen = false">&times;</button>
        </div>
        <OwnColorPicker :model-value="own" @update:model-value="pick($event, true)" />
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { BASE, DEFAULT_PATTERN, PATTERNS, SUGGESTIONS, applyPattern, applyTheme, drawnSize, makeTheme, themePreview } from '../../theme.js'
import OwnColorPicker from './OwnColorPicker.vue'

const props = defineProps({ spelling: { type: String, default: 'Colour' } })
const emit = defineEmits(['close'])

const page = usePage()
const saved = page.props.user?.theme_color ?? null
const savedPattern = page.props.user?.background_pattern ?? DEFAULT_PATTERN
const same = (a, b) => (a ?? BASE).toUpperCase() === (b ?? BASE).toUpperCase()

const suggestions = SUGGESTIONS.map(s => ({ ...s, theme: makeTheme(s.color) }))
const picked = ref(saved ?? BASE)
// "Your own": the saved colour if it isn't one of the suggestions.
const own = ref(saved && !SUGGESTIONS.some(s => same(s.color, saved)) ? saved : '#4DB6AC')
const ownTheme = computed(() => makeTheme(own.value))
const ownPicked = computed(() => same(picked.value, own.value) && !SUGGESTIONS.some(s => same(s.color, picked.value)))

// "Your own" clicked: its colour picked, and the big picker open beside the
// window (a suggestion clicked closes it).
const ownOpen = ref(false)
function openOwn() {
  ownOpen.value = true
  pick(own.value, true)
}

// Shown on the page straight away (not yet kept).
function pick(color, isOwn = false) {
  if (isOwn) own.value = color
  else ownOpen.value = false
  picked.value = color
  themePreview.on = true
  applyTheme(color)
}

// A little picture's tile (theme.js draws them; the others are in
// patterns.css).
const tileStyle = pattern => pattern.drawn
  ? { backgroundColor: 'var(--theme-fafdf6)', backgroundImage: `var(--pattern-${pattern.name})`, backgroundSize: drawnSize(pattern.name) }
  : null

// A pattern: shown behind the boxes straight away (not yet kept).
const pickedPattern = ref(savedPattern)
function pickPattern(name) {
  pickedPattern.value = name
  themePreview.on = true
  applyPattern(name)
}

// What's kept, put back on the page.
function showKept() {
  applyTheme(page.props.user?.theme_color ?? null)
  applyPattern(page.props.user?.background_pattern ?? null)
}

// Kept: the window closes straight away (the page already shows it), and
// only the person's details come back (not the whole page).
function apply() {
  if (same(picked.value, saved) && pickedPattern.value === savedPattern) return close()
  const color = picked.value
  emit('close')
  router.put('/theme', {
    theme_color: same(color, BASE) ? null : color,
    background_pattern: pickedPattern.value === DEFAULT_PATTERN ? null : pickedPattern.value,
  }, {
    only: ['user'],
    preserveScroll: true,
    preserveState: true,
    onFinish: () => {
      themePreview.on = false
      showKept()
    },
  })
}

function cancel() {
  close()
}

function close() {
  themePreview.on = false
  showKept()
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
  gap: 1rem;
  background-color: rgba(0, 0, 0, 0.25);
}

.themeWindow {
  width: min(40rem, 94vw);
  max-height: 94vh;
  overflow-y: auto;
  box-sizing: border-box;
  padding: 1.6rem 1.8rem 1.4rem;
  background-color: #ffffff;
  border-radius: 0.6rem;
  box-shadow: 0 1rem 2.5rem rgba(0, 0, 0, 0.25);
  color: var(--theme-900);
}

.themeTitle {
  margin-bottom: 1.1rem;
  font-size: 1.25em;
  font-weight: bold;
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

.themePattern .themeSwatchName {
  font-size: 0.78em;
  line-height: 1.15;
  text-align: center;
}

/* "Your own" stands out from the suggestions: a dashed outline, its
   colours ringed with a rainbow, and its name bold in the theme's colour. */
.themeOwn {
  border: 2px dashed var(--theme-400);
}
.themeOwn.picked {
  border-style: solid;
}
.themeOwnColors {
  box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px transparent;
  outline: 2px solid transparent;
  background: conic-gradient(#e53935, #fb8c00, #fdd835, #43a047, #1e88e5, #8e24aa, #e53935);
  padding: 2px;
  box-sizing: content-box;
}
.themeOwnColors > span:first-child {
  border-radius: 0.3rem 0 0 0.3rem;
}
.themeOwnColors > span:last-child {
  border-radius: 0 0.3rem 0.3rem 0;
}
.themeOwn .themeSwatchName {
  font-weight: bold;
  color: var(--theme-800);
}

/* The big "Your own" picker: a box of its own to the right of the window. */
.themeOwnPanel {
  padding: 1.2rem 1.4rem 1.4rem;
  background-color: #ffffff;
  border-radius: 0.6rem;
  box-shadow: 0 1rem 2.5rem rgba(0, 0, 0, 0.25);
  color: var(--theme-900);
}

.themeOwnPanelHead {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 0.9rem;
}

.themeOwnPanelTitle {
  font-size: 1.1em;
  font-weight: bold;
}

.themeOwnPanelClose {
  width: 1.8rem;
  height: 1.8rem;
  font-size: 1.4em;
  line-height: 1;
  color: var(--theme-800);
  border-radius: 0.3rem;
}

.themeOwnPanelClose:hover {
  background-color: var(--theme-50);
}

.themeSubtitle {
  margin: 1.3rem 0 0.7rem;
  font-size: 1.05em;
  font-weight: bold;
}

.themePatterns {
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  gap: 0.35rem;
}

.themePattern {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.25rem;
  padding: 0.35rem 0.2rem;
  border: 2px solid transparent;
  border-radius: 0.5rem;
  color: #424242;
  cursor: pointer;
}

.themePattern:hover {
  background-color: #F5F5F5;
}

.themePattern.picked {
  border-color: var(--theme-800);
  background-color: var(--theme-50);
}

/* The pattern (patterns.css, which sizes it for the page: here smaller, so
   a few of its shapes show), with a white box on it. */
.patternTile {
  display: flex;
  align-items: center;
  justify-content: center;
  /* (4.5rem by 2.7rem, zoomed.) */
  width: 6.9rem;
  height: 4.15rem;
  border-radius: 0.6rem;
  box-shadow: inset 0 0 0 2px rgba(0, 0, 0, 0.12);
  zoom: 0.65;
}

.patternTileBox {
  display: block;
  width: 36%;
  height: 40%;
  background-color: #ffffff;
  border: 2px solid var(--theme-200);
  border-radius: 0.25rem;
}

/* Kept at the window's bottom edge as it scrolls (over its bottom padding). */
.themeButtons {
  position: sticky;
  bottom: -1.4rem;
  z-index: 2;
  display: flex;
  gap: 0.6rem;
  margin: 1.3rem 0 -1.4rem;
  padding: 0.8rem 0 1.4rem;
  background-color: #ffffff;
  border-top: 1px solid #EEEEEE;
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

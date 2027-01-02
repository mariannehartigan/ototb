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

        <div class="themeBackgroundHead">
          <h3 class="themeSubtitle">Background</h3>
          <!-- How big it's drawn: Small (as it always was), Medium, Large. -->
          <div class="themeSizes" role="group" aria-label="Background size">
            <button
              v-for="size in PATTERN_SIZES"
              :key="size.name"
              type="button"
              class="themeSize"
              :class="{ picked: pickedSize === size.name }"
              :aria-pressed="pickedSize === size.name"
              @click="pickSize(size.name)"
            >{{ size.label }}</button>
          </div>
          <!-- How strong its colours are: Light, Medium (as they always
               were), Strong, each showing its colours. -->
          <div class="themeSizes" role="group" aria-label="Background colour intensity">
            <button
              v-for="intensity in PATTERN_INTENSITIES"
              :key="intensity.name"
              type="button"
              class="themeSize themeIntensity"
              :class="{ picked: pickedIntensity === intensity.name }"
              :aria-pressed="pickedIntensity === intensity.name"
              @click="pickIntensity(intensity.name)"
            ><span class="themeIntensitySwatch" aria-hidden="true"><span v-for="step in ['100', '200', '400']" :key="step" :style="{ backgroundColor: swatch(step, intensity.name) }"></span></span>{{ intensity.label }}</button>
          </div>
        </div>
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
          <!-- Their own (Make your own, below), each with an × to delete it. -->
          <div v-for="own in ownBackgrounds" :key="own.id" class="themePatternOwn">
            <button
              type="button"
              class="themePattern"
              :class="{ picked: pickedPattern === `custom-${own.id}` }"
              :aria-pressed="pickedPattern === `custom-${own.id}`"
              @click="pickPattern(`custom-${own.id}`)"
            >
              <span class="patternTile" :style="tileStyle({ name: `custom-${own.id}`, drawn: true })" aria-hidden="true"><span class="patternTileBox" /></span>
              <span class="themeSwatchName">{{ own.label }}</span>
            </button>
            <button type="button" class="themeOwnDelete" :title="`Delete ${own.label}`" :aria-label="`Delete ${own.label}`" @click="deleteOwn(own)">&times;</button>
          </div>
        </div>

        <!-- Make your own: a word typed (e.g. cats), then pictures for it to
             pick from: emoji first, then simple drawings from the icon
             search (when no emoji matches, or More pictures). The one
             clicked shows behind the window; Apply keeps it, as one of
             theirs. -->
        <h3 ref="ownTitle" class="themeSubtitle">Make your own</h3>
        <form class="ownBgSearch" @submit.prevent="findPictures">
          <input v-model="word" type="text" maxlength="40" placeholder="Type a word, e.g. cats" aria-label="A word for your own background" />
          <button type="submit" class="ownBgFind" :disabled="!word.trim() || searching">Find</button>
        </form>
        <p v-if="message" class="ownBgMessage">{{ message }}</p>
        <div v-if="emojiFound.length" class="ownBgGroup">
          <div class="ownBgGroupTitle">Emoji</div>
          <div class="ownBgResults">
            <button
              v-for="emoji in emojiFound"
              :key="emoji"
              type="button"
              class="themePattern"
              :class="{ picked: pickedPattern === 'custom-preview' && preview?.emoji === emoji }"
              :title="emoji"
              @click="tryOwn({ label: label, emoji })"
            >
              <span class="patternTile" :style="ownTile({ label, emoji }, picked)" aria-hidden="true"><span class="patternTileBox" /></span>
              <span class="themeSwatchName ownBgEmoji">{{ emoji }}</span>
            </button>
          </div>
        </div>
        <button v-if="searchedWord && !iconsSearched" type="button" class="ownBgMore" :disabled="searching" @click="searchIcons">More pictures</button>
        <div v-if="iconsFound.length" ref="drawingsGroup" class="ownBgGroup">
          <div class="ownBgGroupTitle">Drawings</div>
          <div class="ownBgResults">
            <button
              v-for="icon in iconsFound"
              :key="icon.id"
              type="button"
              class="themePattern"
              :class="{ picked: pickedPattern === 'custom-preview' && preview?.icon === icon }"
              @click="tryOwn({ label, icon })"
            >
              <span class="patternTile" :style="ownTile({ label, icon }, picked)" aria-hidden="true"><span class="patternTileBox" /></span>
            </button>
          </div>
        </div>
        <p v-if="searching" class="ownBgMessage">Looking...</p>

        <!-- Apply and Cancel (and Restore default, at the right): at the bottom, always in sight however far
             the window is scrolled. -->
        <div class="themeButtons">
          <button type="button" class="themeApply" @click="apply">Apply</button>
          <button type="button" class="themeCancel" @click="cancel">Cancel</button>
          <button type="button" class="themeRestore" title="Olive, with Solid behind the boxes" @click="restoreDefault">Restore default</button>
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
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { DEFAULT_COLOR, DEFAULT_PATTERN, DEFAULT_PATTERN_SIZE, PATTERN_SIZES, PATTERNS, applyPatternSize, DEFAULT_PATTERN_INTENSITY, PATTERN_INTENSITIES, applyPatternIntensity, patternColour, scaleOf, SUGGESTIONS, applyPattern, applyTheme, customTileStyle, drawnSize, makeTheme, setCustomBackgrounds, setPreviewBackground, themePreview } from '../../theme.js'
import { findEmoji } from '../../emojiSearch.js'
import OwnColorPicker from './OwnColorPicker.vue'

const props = defineProps({ spelling: { type: String, default: 'Colour' } })
const emit = defineEmits(['close'])

const page = usePage()
const saved = page.props.user?.theme_color ?? null
const savedPattern = page.props.user?.background_pattern ?? DEFAULT_PATTERN
const same = (a, b) => (a ?? DEFAULT_COLOR).toUpperCase() === (b ?? DEFAULT_COLOR).toUpperCase()

const suggestions = SUGGESTIONS.map(s => ({ ...s, theme: makeTheme(s.color) }))
const picked = ref(saved ?? DEFAULT_COLOR)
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
// patterns.css), at the size picked.
const tileStyle = pattern => pattern.drawn
  ? { backgroundColor: 'var(--theme-fafdf6)', backgroundImage: `var(--pattern-${pattern.name})`, backgroundSize: drawnSize(pattern.name, scaleOf(pickedSize.value)) }
  : null

// A pattern: shown behind the boxes straight away (not yet kept).
const pickedPattern = ref(savedPattern)
function pickPattern(name) {
  pickedPattern.value = name
  themePreview.on = true
  applyPattern(name)
}

// How big: shown straight away (not yet kept).
const savedSize = page.props.user?.background_size ?? DEFAULT_PATTERN_SIZE
const pickedSize = ref(savedSize)
function pickSize(name) {
  pickedSize.value = name
  themePreview.on = true
  applyPatternSize(name)
}

// How strong its colours are: shown straight away (not yet kept).
const savedIntensity = page.props.user?.background_intensity ?? DEFAULT_PATTERN_INTENSITY
const pickedIntensity = ref(savedIntensity)
function pickIntensity(name) {
  pickedIntensity.value = name
  themePreview.on = true
  applyPatternIntensity(name)
}
// (A button's colours: the theme picked, at that intensity.)
const swatch = (step, intensity) => {
  const theme = makeTheme(picked.value ?? DEFAULT_COLOR)
  return patternColour(theme[step], theme, intensity)
}

// What's kept, put back on the page.
function showKept() {
  applyTheme(page.props.user?.theme_color ?? null)
  applyPatternSize(page.props.user?.background_size ?? null)
  applyPatternIntensity(page.props.user?.background_intensity ?? null)
  applyPattern(page.props.user?.background_pattern ?? null)
}

// Kept: the window closes straight away (the page already shows it), and
// only the person's details come back (not the whole page).
async function apply() {
  if (same(picked.value, saved) && pickedPattern.value === savedPattern && pickedSize.value === savedSize && pickedIntensity.value === savedIntensity) return close()
  const color = picked.value
  let pattern = pickedPattern.value
  // (One of their own being tried: kept as one of theirs first.)
  if (pattern === 'custom-preview') {
    try {
      const { data } = await window.axios.post('/backgrounds', preview.value)
      setCustomBackgrounds([...ownBackgrounds.value, data])
      pattern = `custom-${data.id}`
    } catch (error) {
      message.value = error.response?.data?.message ?? 'It could not be saved. Try again?'
      return
    }
  }
  emit('close')
  router.put('/theme', {
    theme_color: same(color, DEFAULT_COLOR) ? null : color,
    background_pattern: pattern === DEFAULT_PATTERN ? null : pattern,
    background_size: pickedSize.value === DEFAULT_PATTERN_SIZE ? null : pickedSize.value,
    background_intensity: pickedIntensity.value === DEFAULT_PATTERN_INTENSITY ? null : pickedIntensity.value,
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

// ---- Make your own ----
const ownBackgrounds = computed(() => page.props.user?.custom_backgrounds ?? [])
const word = ref('')
// The word searched (its pictures showing), and its label (Cats).
const searchedWord = ref('')
const label = computed(() => searchedWord.value.charAt(0).toUpperCase() + searchedWord.value.slice(1))
const emojiFound = ref([])
const iconsFound = ref([])
const iconsSearched = ref(false)
const searching = ref(false)
const message = ref('')
// The one being tried ({ label, emoji } or { label, icon }), or null.
const preview = ref(null)

async function findPictures() {
  const text = word.value.trim()
  if (!text) return
  searchedWord.value = text
  emojiFound.value = []
  iconsFound.value = []
  iconsSearched.value = false
  message.value = ''
  searching.value = true
  try {
    emojiFound.value = await findEmoji(text)
  } finally {
    searching.value = false
  }
  // (No emoji for it: straight on to the drawings.)
  if (!emojiFound.value.length) await searchIcons()
  else showResults(ownTitle)
}

// Found: the window scrolled so they're in sight (from "Make your own"
// down; More pictures: from the drawings down), not left out of sight
// below.
const ownTitle = ref(null)
const drawingsGroup = ref(null)
async function showResults(from) {
  await nextTick()
  from.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

async function searchIcons() {
  iconsSearched.value = true
  searching.value = true
  message.value = ''
  try {
    const { data } = await window.axios.get('/backgrounds/icons', { params: { query: searchedWord.value } })
    iconsFound.value = data.icons ?? []
    if (data.failed) message.value = 'The drawings couldn\'t be searched just now. Try again later?'
    else if (!iconsFound.value.length && !emojiFound.value.length) message.value = `No pictures found for "${searchedWord.value}". Try another word, e.g. dogs, flowers, coffee or books.`
    else if (!iconsFound.value.length) message.value = 'No more pictures for that word.'
  } catch {
    message.value = 'The drawings couldn\'t be searched just now. Try again later?'
  } finally {
    searching.value = false
  }
  showResults(emojiFound.value.length && iconsFound.value.length ? drawingsGroup : ownTitle)
}

// A picture clicked: shown behind the window straight away (kept with Apply).
function tryOwn(spec) {
  preview.value = spec
  setPreviewBackground(spec)
  pickPattern('custom-preview')
}

// A found picture's tile, in the colours picked (picked: so it's drawn
// again when they change).
const ownTile = (spec, colour) => customTileStyle(spec, colour, scaleOf(pickedSize.value))

async function deleteOwn(own) {
  if (!window.confirm(`Delete your background "${own.label}"?`)) return
  try {
    await window.axios.delete(`/backgrounds/${own.id}`)
  } catch {
    message.value = 'It could not be deleted. Try again?'
    return
  }
  const name = `custom-${own.id}`
  if (pickedPattern.value === name) pickPattern(DEFAULT_PATTERN)
  router.reload({ only: ['user'] })
}

// Restore default: the default colour and background (Olive, Solid),
// kept straight away.
function restoreDefault() {
  pick(DEFAULT_COLOR)
  pickPattern(DEFAULT_PATTERN)
  pickSize(DEFAULT_PATTERN_SIZE)
  pickIntensity(DEFAULT_PATTERN_INTENSITY)
  apply()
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

/* Background's title, with Small / Medium / Large at its right. */
.themeBackgroundHead {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 1rem;
}

.themeSizes {
  display: flex;
}

.themeSize {
  padding: 0.25rem 0.8rem;
  color: var(--theme-800);
  background-color: #ffffff;
  border: 1px solid var(--theme-200);
}

.themeSize + .themeSize {
  margin-left: -1px;
}

.themeSize:first-child {
  border-radius: 0.3rem 0 0 0.3rem;
}

.themeSize:last-child {
  border-radius: 0 0.3rem 0.3rem 0;
}

.themeSize:hover {
  background-color: var(--theme-50);
}

/* Light / Medium / Strong: each with its three colours before its name. */
.themeBackgroundHead {
  flex-wrap: wrap;
}

.themeIntensity {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
}

.themeIntensitySwatch {
  display: inline-flex;
  border: 1px solid rgba(0, 0, 0, 0.12);
  border-radius: 0.2rem;
  overflow: hidden;
}

.themeIntensitySwatch > span {
  display: block;
  width: 0.55rem;
  height: 0.9rem;
}

.themeSize.picked {
  color: #ffffff;
  background-color: var(--theme-800);
  border-color: var(--theme-800);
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

.themeRestore {
  margin-left: auto;
  padding: 0.45rem 1.1rem;
  color: var(--theme-800);
  border: 1px solid var(--theme-200);
  border-radius: 0.3rem;
}

.themeRestore:hover {
  background-color: var(--theme-50);
}
/* Their own backgrounds, in with the others: an × at the top right of each
   to delete it. */
.themePatternOwn {
  position: relative;
  display: flex;
}

.themePatternOwn > .themePattern {
  flex: 1 1 auto;
}

.themeOwnDelete {
  position: absolute;
  top: 0.1rem;
  right: 0.1rem;
  width: 1.3rem;
  height: 1.3rem;
  display: none;
  align-items: center;
  justify-content: center;
  padding: 0;
  border-radius: 50%;
  font-size: 1rem;
  line-height: 1;
  color: #616161;
  background-color: #ffffff;
  box-shadow: 0 0 0 1px rgba(0, 0, 0, 0.15);
}

.themePatternOwn:hover .themeOwnDelete,
.themePatternOwn:focus-within .themeOwnDelete {
  display: flex;
}

.themeOwnDelete:hover {
  color: #ffffff;
  background-color: #A0362B;
}

/* Make your own: the word, Find, and what's found for it. */
.ownBgSearch {
  display: flex;
  gap: 0.5rem;
}

.ownBgSearch input {
  flex: 1 1 auto;
  padding: 0.4rem 0.6rem;
  border: 1px solid var(--theme-200);
  border-radius: 0.3rem;
}

.ownBgFind,
.ownBgMore {
  padding: 0.4rem 1.1rem;
  color: #ffffff;
  background-color: var(--theme-800);
  border-radius: 0.3rem;
}

.ownBgFind:disabled,
.ownBgMore:disabled {
  opacity: 0.5;
  cursor: default;
}

.ownBgMore {
  margin-top: 0.8rem;
  color: var(--theme-900);
  background-color: var(--theme-50);
  border: 1px solid var(--theme-400);
}

.ownBgMessage {
  margin-top: 0.6rem;
  color: #616161;
}

.ownBgGroup {
  margin-top: 0.9rem;
}

.ownBgGroupTitle {
  margin-bottom: 0.3rem;
  font-weight: bold;
  color: var(--theme-800);
}

.ownBgResults {
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  gap: 0.35rem;
}

.ownBgEmoji {
  font-size: 1.2em;
}
</style>

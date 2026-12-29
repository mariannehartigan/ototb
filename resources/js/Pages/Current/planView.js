// The Plan tab's Expanded or Condensed view, kept in this browser.
//
// Ticking an income received while in Condensed switches to Expanded (so the
// income stays in sight), and it switches back to Condensed by itself: the
// next day, or, when ticked in the last hour before midnight, after an hour
// with no activity on the site. Choosing a view with the buttons cancels
// switching back.
//
// All this is also kept on the server for each person and account, with the
// row at the top, so a refresh or another computer opens the Plan where it
// was left (see Current.vue and PlanViewController).
import { ref, watch } from 'vue'

const VIEW = 'planCondensed'
const AUTO = 'planAutoExpanded' // { at, lastActive } (ms), while switched by itself
const HOUR = 60 * 60 * 1000

export const condensed = ref(localStorage.getItem(VIEW) === '1')
watch(condensed, value => localStorage.setItem(VIEW, value ? '1' : '0'))

const readAuto = () => {
  try { return JSON.parse(localStorage.getItem(AUTO)) } catch { return null }
}
const writeAuto = auto => localStorage.setItem(AUTO, JSON.stringify(auto))

// (For saving on the server.)
export const autoState = () => readAuto()

// What the server kept (the latest, from whichever computer). Returns false
// if it's already time to switch back to Condensed (done now).
export function useSaved(saved) {
  if (saved.auto) writeAuto(saved.auto)
  else localStorage.removeItem(AUTO)
  condensed.value = !!saved.condensed
  return checkBack() !== 'back'
}

// Called when it switches back to Condensed by itself.
let whenBack = null
export function onSwitchBack(callback) {
  whenBack = callback
}

// The view buttons.
export function chooseView(value) {
  localStorage.removeItem(AUTO)
  condensed.value = value
}

// An income was just ticked received.
export function expandForReceived() {
  if (!condensed.value) return
  const now = Date.now()
  writeAuto({ at: now, lastActive: now })
  condensed.value = false
}

// Time to switch back?
function dueBack(auto, now) {
  const midnight = new Date(auto.at)
  midnight.setHours(24, 0, 0, 0)
  if (midnight - auto.at > HOUR) return now >= midnight.getTime()
  return now - auto.lastActive >= HOUR
}

function checkBack() {
  const auto = readAuto()
  if (!auto) return null
  if (dueBack(auto, Date.now())) {
    localStorage.removeItem(AUTO)
    condensed.value = true
    whenBack?.()
    return 'back'
  }
  return auto
}

// Activity (at most one note a minute): first, coming back after an hour
// away switches back; otherwise it's noted as the last activity.
let lastNoted = 0
function noteActivity() {
  const now = Date.now()
  if (now - lastNoted < 60 * 1000) return
  lastNoted = now
  const auto = checkBack()
  if (auto && auto !== 'back') writeAuto({ ...auto, lastActive: now })
}

checkBack()
setInterval(checkBack, 60 * 1000)
for (const type of ['pointerdown', 'pointermove', 'keydown', 'scroll', 'wheel']) {
  window.addEventListener(type, noteActivity, { passive: true, capture: true })
}

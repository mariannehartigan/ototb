import { router, usePage } from '@inertiajs/vue3'

// ---- Saving one at a time ----
//
// Every save (anything but a page load) waits for the one before it to finish.
// Otherwise a second save would cancel the first one on the page, and the
// server would re-work the plan for both at the same time.
let saving = Promise.resolve()
const visit = router.visit.bind(router)

// ---- Greyed until saved ----
//
// A box or tick box changed (its change event) that sends a save straight
// away is greyed (data-saving; see upcoming-income.css) from then until the
// save is done, waiting its turn included. Typing in it can go on meanwhile.
let justChanged = null
document.addEventListener('change', event => {
  justChanged = event.target
  // (The save, if any, is sent from this same change event.)
  setTimeout(() => { justChanged = null }, 0)
}, true)

const savingCounts = new WeakMap()
function markSaving(element) {
  savingCounts.set(element, (savingCounts.get(element) ?? 0) + 1)
  element.dataset.saving = ''
}
function unmarkSaving(element) {
  const left = (savingCounts.get(element) ?? 1) - 1
  savingCounts.set(element, left)
  if (left <= 0) delete element.dataset.saving
}

router.visit = (href, options = {}) => {
  if ((options.method ?? 'get').toLowerCase() === 'get') {
    return visit(href, options)
  }

  const changed = justChanged
  if (changed) markSaving(changed)

  saving = saving.then(() => new Promise(done => {
    visit(href, {
      ...options,
      onFinish: (...args) => {
        try {
          if (changed) unmarkSaving(changed)
          options.onFinish?.(...args)
        } finally {
          done()
        }
      },
    })
  }))
}

// ---- Showing a change before it's saved ----
//
// showNow(keys, change, options) shows a change on the page straight away:
// change(props) changes the page's data (e.g. adds a new bill to
// props.plannedFixedExpenses), and keys names the props it changes.
//
// Until the save is done, the change is put back on top of whatever the
// server sends (so a reply to an earlier save doesn't hide it). Once it's
// saved, the server's data has it for real. If it isn't saved, the page goes
// back to what the server last sent, and options.onNotSaved runs (e.g. to put
// what was typed back in the form).
//
// Returns the options for the save (router.post etc.), with options merged in.

// Changes not saved yet, in the order they were made.
const pending = []
// What the server last sent for each prop a pending change touches.
const fromServer = {}

const copy = value => JSON.parse(JSON.stringify(value ?? null))

// The server's data, with the pending changes on top.
function redraw() {
  const props = usePage().props
  for (const key of Object.keys(fromServer)) {
    props[key] = copy(fromServer[key])
  }
  pending.forEach(item => item.change(props))
}

// A reply from the server: that's now its data (then the pending changes go
// back on top).
router.on('success', () => {
  if (!pending.length) return
  const props = usePage().props
  for (const key of Object.keys(fromServer)) {
    fromServer[key] = copy(props[key])
  }
  redraw()
})

// A change is saved, or won't be: take it off the pending list and show the
// server's data, with any other pending changes on top.
function finished(item) {
  const props = usePage().props
  pending.splice(pending.indexOf(item), 1)

  for (const key of Object.keys(fromServer)) {
    if (!pending.some(other => other.keys.includes(key))) {
      // No other change pending on it: just the server's data.
      props[key] = copy(fromServer[key])
      delete fromServer[key]
    }
  }

  redraw()
}

export function showNow(keys, change, options = {}) {
  const props = usePage().props
  for (const key of keys) {
    if (!(key in fromServer)) fromServer[key] = copy(props[key])
  }

  const item = { keys, change }
  pending.push(item)
  change(props)

  let saved = false

  return {
    ...options,
    onSuccess: (...args) => {
      saved = true
      // The server's data has it now.
      finished(item)
      options.onSuccess?.(...args)
    },
    onFinish: (...args) => {
      if (!saved && pending.includes(item)) {
        finished(item)
        options.onNotSaved?.()
      }
      options.onFinish?.(...args)
    },
  }
}

// An id for something shown before it's saved (the server gives the real one).
let lastPendingId = 0
export function pendingId() {
  lastPendingId++
  return 'pending-' + lastPendingId
}

export function isPending(item) {
  return typeof item?.id === 'string' && item.id.startsWith('pending-')
}

// The first of this month, as yyyy-MM-dd (when a new item starts).
export function monthStart() {
  const now = new Date()
  return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-01`
}

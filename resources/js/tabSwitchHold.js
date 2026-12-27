// Clicking another tab while typing in a box (one of the page's, or going to
// another browser tab or window): what was typed isn't saved (nor, for a new
// line, added to the list) just because the box was left. It stays as it
// was, and when you come back the box has the cursor again; it's saved when
// you leave it then (as usual).
//
// How: pressing on a tab (the side tabs, or Current / Reconcile Expense) holds
// back the change, focusout and blur events that leaving the box sends (they
// come before the tab's click). The box is remembered; back on its tab it gets
// the focus again, and when it's next left, the held change is sent then.

const TAB_BUTTONS = '.tabs button, .current-subtabs button'

let switching = false
let held = null // { element, changed }

document.addEventListener('pointerdown', event => {
  if (!event.target.closest?.(TAB_BUTTONS)) return
  switching = true
  // (Leaving the box happens straight after the press.)
  setTimeout(() => { switching = false }, 0)
}, true)

function typedIn(element) {
  return element?.matches?.('input:not([type=checkbox]):not([type=radio]):not([type=button]):not([type=submit]), textarea')
}

for (const type of ['change', 'focusout', 'blur']) {
  document.addEventListener(type, event => {
    const element = event.target
    // (The whole page losing focus: another browser tab or window. The
    // browser puts the cursor back in the box on coming back.)
    const leavingPage = !document.hasFocus() || document.visibilityState === 'hidden'
    if ((switching || leavingPage) && typedIn(element)) {
      event.stopImmediatePropagation()
      if (!held || held.element !== element) held = { element, changed: false }
      if (type === 'change') held.changed = true
      return
    }

    // Left for real (back on its tab): send the change held back.
    if (type === 'focusout' && held?.element === element) {
      const { changed } = held
      held = null
      if (changed) element.dispatchEvent(new Event('change', { bubbles: true }))
    }
  }, true)
}

// Back on the box's tab: the cursor goes back in it.
document.addEventListener('click', event => {
  if (!held || !event.target.closest?.(TAB_BUTTONS)) return
  setTimeout(() => {
    const element = held?.element
    if (!element?.isConnected) {
      held = null
      return
    }
    if (element.offsetParent !== null) element.focus()
  }, 0)
})

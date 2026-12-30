// The browser's own calendar on a date (or month) box: its calendar icon
// toggles it. Clicked while that box's calendar is showing, the calendar
// goes, instead of closing and opening again. (A box shown only as words,
// e.g. a date in a balance's changes, opens it wherever it's clicked.)
// The date picker add-on's icons already work this way.
const BOXES = 'input[type="date"], input[type="month"]'
// (The icon's room at the right of a box.)
const ICON_WIDTH = 28

let showing = null

const boxOf = event => event.target.closest?.(BOXES) ?? null
// The icon (or anywhere, on a box that can't be seen).
const onIcon = (box, event) => getComputedStyle(box).opacity === '0'
  || event.clientX > box.getBoundingClientRect().right - ICON_WIDTH

// (Before the box's own handling: its calendar would open again.)
document.addEventListener('mousedown', event => {
  const box = boxOf(event)
  if (box && box === showing && onIcon(box, event)) event.preventDefault()
}, true)

document.addEventListener('click', event => {
  const box = boxOf(event)
  if (!box || box.disabled || box.readOnly || !onIcon(box, event)) {
    showing = null
    return
  }
  event.preventDefault()
  if (box === showing) {
    showing = null
    box.blur()
    return
  }
  try {
    box.showPicker()
    showing = box
  } catch {
    showing = null
  }
}, true)

// A date chosen, Esc, or the cursor gone elsewhere: it isn't showing.
const forget = () => { showing = null }
document.addEventListener('change', forget, true)
document.addEventListener('keydown', event => { if (event.key === 'Escape') forget() }, true)
document.addEventListener('focusout', event => { if (event.target === showing) forget() }, true)

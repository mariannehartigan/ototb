// A Plan tab Budget or Credit line clicked anywhere but in one of its boxes
// or buttons (or in its changes, open under it): its changes shown or
// hidden, as its arrow does. (Not when text was being selected.)

// Where the click was pressed down: clicking into an amount opens the
// explanation box beside it, which can move things before the button is let
// go, so the click lands on the line itself.
let pressedOn = null
document.addEventListener('pointerdown', event => { pressedOn = event.target }, true)

const NOT_THE_LINE = 'input, select, textarea, button, a, label, .moneyBox, .balanceHistory, .dp__main, .dp__menu'

export function clickedOnLine(event) {
  if (event.target.closest(NOT_THE_LINE)) return false
  if (pressedOn instanceof Element && pressedOn.closest(NOT_THE_LINE)) return false
  if (window.getSelection()?.toString()) return false
  return true
}

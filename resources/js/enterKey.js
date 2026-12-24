// Pressing Enter while typing in a box (Home.vue listens on the page):
//  - in an add box (marked data-enter-form): presses its Add button
//    (marked data-enter-button), so it's added, or says what's missing;
//  - in a line that saves as it's changed (Income, Bills, Budget, ...):
//    saves what's typed, as if the box had been left.
// Real <form>s (Settings, reconcile, balances, ...) already submit on Enter,
// so they're left alone, and so are date boxes (Enter opens the calendar)
// and text areas (Enter is a new line).
export function submitOnEnter(event) {
  if (event.key !== 'Enter' || event.isComposing || event.defaultPrevented) return

  const box = event.target
  if (!(box instanceof HTMLInputElement || box instanceof HTMLSelectElement)) return
  if (box.closest('form') || box.closest('.dp__main, .dp__menu')) return

  const addBox = box.closest('[data-enter-form]')
  if (addBox) {
    event.preventDefault()
    addBox.querySelector('[data-enter-button]')?.click()
    return
  }

  // An existing line: leaving the box saves it (its change handler).
  if (box instanceof HTMLInputElement && box.type !== 'checkbox' && box.type !== 'radio') {
    event.preventDefault()
    box.blur()
  }
}

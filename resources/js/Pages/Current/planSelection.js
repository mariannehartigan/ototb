import { ref } from 'vue'

// The row selected on the Plan tab with the square at its left (a box goes
// around it): an expense on the left, or a balance on the right. One at a
// time. The Delete or Backspace key then deletes it (not while typing in a
// box).
// e.g. { kind: 'expense', id: 12, remove: () => ... }.
export const selectedRow = ref(null)

export const isSelected = (kind, id) =>
  selectedRow.value?.kind === kind && selectedRow.value?.id === id

// The square: selects its row, or unselects it if it's selected.
export function toggleRow(kind, id, remove) {
  selectedRow.value = isSelected(kind, id) ? null : { kind, id, remove }
}

export function clearSelection() {
  selectedRow.value = null
}

const typingIn = target => target?.closest?.('input, textarea, select, [contenteditable="true"]')

if (typeof document !== 'undefined') {
  // A click outside every selectable row clears it; so does Esc.
  document.addEventListener('mousedown', event => {
    if (!event.target.closest?.('.planSelectable')) clearSelection()
  })
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') clearSelection()
    if ((event.key === 'Delete' || event.key === 'Backspace') && selectedRow.value && !typingIn(event.target)) {
      event.preventDefault()
      const { remove } = selectedRow.value
      clearSelection()
      remove()
    }
  })
}


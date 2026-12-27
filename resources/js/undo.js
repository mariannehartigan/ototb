import { reactive } from 'vue'
import { router } from '@inertiajs/vue3'

// Undo (the pop-up's button, or Ctrl+Z): puts back the latest change.
// `generation` goes up after each one, so the open tabs are drawn afresh
// with the values put back (their boxes otherwise keep what was typed).
export const undoState = reactive({ generation: 0 })

export function undoLatest() {
  post('/undo')
}

// A Change Log entry's Undo: that change (and all the same save did).
export function undoChange(undoActionId) {
  post(`/undo/${undoActionId}`)
}

function post(url) {
  router.post(url, {}, {
    preserveScroll: true,
    preserveState: true,
    onSuccess: () => { undoState.generation++ },
  })
}

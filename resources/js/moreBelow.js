// v-more-below, on a box that scrolls: while there's more of it below what's
// in sight, it has the class moreBelow, and the line cut off at its bottom
// shows a little faded (app.css: a pale band over it that clicks go
// through; only a look, the line works as ever). Scrolled down, moreAbove
// too: the same at its top.
const watched = new WeakMap()

function check(box) {
  box.classList.toggle('moreBelow', box.scrollTop + box.clientHeight < box.scrollHeight - 2)
  // (And scrolled down, with more above: the line cut off at its top faded too.)
  box.classList.toggle('moreAbove', box.scrollTop > 2)
}

export const moreBelowDirective = {
  mounted(box) {
    box.classList.add('fadesAtBottom')
    const update = () => check(box)
    const resized = new ResizeObserver(update)
    const observeAll = () => {
      resized.disconnect()
      resized.observe(box)
      for (const child of box.children) resized.observe(child)
    }
    // (Lines added or taken away, opened or closed.)
    const changed = new MutationObserver(() => { observeAll(); update() })
    changed.observe(box, { childList: true, subtree: true })
    box.addEventListener('scroll', update, { passive: true })
    observeAll()
    update()
    watched.set(box, { resized, changed, update })
  },
  updated(box) {
    check(box)
  },
  unmounted(box) {
    const watching = watched.get(box)
    if (!watching) return
    watching.resized.disconnect()
    watching.changed.disconnect()
    box.removeEventListener('scroll', watching.update)
    watched.delete(box)
  },
}

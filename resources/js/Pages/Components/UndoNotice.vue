<template>
  <!-- After a change: e.g. "Ticked Pay (Dec 15) received · Undo", for 10
       seconds of the page being looked at. After an undo: what was undone
       (or why it couldn't be). Ctrl+Z (outside a box being typed in) undoes
       the latest change too, again and again to go further back. -->
  <div v-if="shown" class="undoNotice" role="status">
    <span class="undoNoticeText">{{ shown.text }}</span>
    <button
      v-if="shown.canUndo"
      type="button"
      class="undoNoticeButton"
      title="Undo (Ctrl+Z)"
      @click="undo"
    >Undo</button>
    <button type="button" class="undoNoticeClose" aria-label="Close" @click="shown = null">&times;</button>
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { undoLatest } from '../../undo.js'

const SHOW_SECONDS = 10

const page = usePage()
const shown = ref(null)
let secondsLeft = 0

function show(text, canUndo) {
  shown.value = { text, canUndo }
  secondsLeft = SHOW_SECONDS
}

// A change newer than any seen on this page (not the one there when the page
// opened, and not an older one that's latest again after an undo).
let newestSeen = page.props.lastUndo?.id ?? 0
watch(() => page.props.lastUndo, last => {
  if (!last || last.id <= newestSeen) return
  newestSeen = last.id
  if (last.undoable) show(last.label, true)
})

watch(() => page.props.undoMessage, message => {
  if (message) show(message, false)
})

function undo() {
  shown.value = null
  undoLatest()
}

// Ctrl+Z (Cmd+Z on a Mac), except while typing in a box (that undoes the
// typing). A tick box just ticked still counts as the page.
const NOT_TYPING = ['checkbox', 'radio', 'button', 'submit', 'reset']
function typingIn(target) {
  if (!target?.closest) return false
  if (target.closest('textarea, select, [contenteditable="true"]')) return true
  return target.tagName === 'INPUT' && !NOT_TYPING.includes(target.type)
}

function onKey(event) {
  if (!(event.ctrlKey || event.metaKey) || event.shiftKey || event.altKey || event.key.toLowerCase() !== 'z') return
  if (typingIn(event.target)) return
  if (!page.props.lastUndo) return
  event.preventDefault()
  undo()
}

// Counts down only while the page is being looked at.
let timer
onMounted(() => {
  document.addEventListener('keydown', onKey)
  timer = setInterval(() => {
    if (!shown.value || document.visibilityState !== 'visible' || !document.hasFocus()) return
    if (--secondsLeft <= 0) shown.value = null
  }, 1000)
})
onBeforeUnmount(() => {
  document.removeEventListener('keydown', onKey)
  clearInterval(timer)
})
</script>

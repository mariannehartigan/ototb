<template>
  <!-- The Spreadsheets tab (see SpreadsheetTab.vue): tabs across
       the top (sheets, each with the name it's given: double-click one to
       rename it), and a grid below. A number or a sum typed in a cell is
       worked out, no = needed (see spreadsheetCalc.js). Saved as it's typed
       in; not part of Undo or the Change Log (Ctrl+Z here undoes the last
       cell changed in the sheet). -->
  <div class="spreadsheetPage">
    <div class="spreadsheetTop">
      <div class="spreadsheetTabs">
        <div
          v-for="sheet in sheets"
          :key="sheet.id"
          class="spreadsheetTab"
          :class="{ active: sheet.id === activeId }"
          :title="readonly ? sheet.name : 'Double-click to rename'"
          @click="choose(sheet)"
          @dblclick="startRename(sheet)"
        >
          <input
            v-if="renamingId === sheet.id"
            ref="renameBox"
            v-model="renameText"
            class="spreadsheetTabName"
            maxlength="60"
            @click.stop
            @keydown.enter.prevent="finishRename"
            @keydown.esc.prevent="renamingId = null"
            @blur="finishRename"
          />
          <span v-else class="spreadsheetTabLabel">{{ sheet.name }}</span>
          <button
            v-if="sheet.id === activeId && !readonly && renamingId !== sheet.id"
            type="button"
            class="spreadsheetTabRemove"
            title="Remove this sheet"
            @click.stop="remove(sheet)"
          >×</button>
        </div>
        <button v-if="!readonly" type="button" class="spreadsheetAddTab" title="Add a sheet" @click="addSheet">+</button>
      </div>
      <span class="spreadsheetStatus" :class="{ problem: status.problem }">{{ status.text }}</span>
      <!-- The sheet being shown, as an Excel file (what each cell shows: a
           sum's answer, not the sum). -->
      <button v-if="activeSheet" type="button" class="spreadsheetDownload" title="Download this sheet as an Excel file" @click="download">Download</button>
      <!-- Zoom: the grid bigger or smaller (also Ctrl and the mouse wheel
           over it); the % puts it back to 100%. Kept for next time. -->
      <div class="spreadsheetZoom">
        <button type="button" title="Zoom out" :disabled="zoom <= ZOOM_MIN" @click="zoomBy(-10)">−</button>
        <button type="button" class="spreadsheetZoomLevel" title="Back to 100%" @click="setZoom(100)">{{ zoom }}%</button>
        <button type="button" title="Zoom in" :disabled="zoom >= ZOOM_MAX" @click="zoomBy(10)">+</button>
      </div>
    </div>

    <template v-if="activeSheet">
      <!-- The selected cell, and what's typed in it (it can be typed here too). -->
      <div class="spreadsheetBar">
        <span class="spreadsheetCellName">{{ rangeName }}</span>
        <input
          ref="barInput"
          class="spreadsheetBarInput"
          :value="editing ? editText : rawOf(selectedName)"
          :readonly="readonly"
          @focus="startEdit(true, true)"
          @input="event => { editText = event.target.value; pointed = null }"
          @keydown="onEditKey"
          @blur="onEditorBlur"
          @paste="onEditorPaste"
        />
        <!-- More than one cell selected: their total, average and count. -->
        <span v-if="rangeStats" class="spreadsheetStats">
          Sum {{ rangeStats.sum }} · Average {{ rangeStats.average }} · Count {{ rangeStats.count }}
        </span>
      </div>

      <div
        ref="gridWrap"
        class="spreadsheetGridWrap"
        tabindex="0"
        @keydown="onGridKey"
        @copy="onCopy"
        @cut="onCut"
        @paste="onPaste"
        @wheel="onWheel"
      >
        <table class="spreadsheetGrid" :style="{ zoom: zoom / 100 }">
          <thead>
            <tr>
              <th class="spreadsheetCorner"></th>
              <th v-for="column in columnCount" :key="column">{{ columnName(column - 1) }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in rowCount" :key="row">
              <th>{{ row }}</th>
              <td
                v-for="column in columnCount"
                :key="column"
                :data-cell="columnName(column - 1) + row"
                :class="cellClass(columnName(column - 1) + row)"
                @mousedown="event => onCellDown(event, column - 1, row)"
                @mouseenter="onCellEnter(column - 1, row)"
                @dblclick="startEdit(true)"
              >
                <input
                  v-if="editing && !editingInBar && selected.column === column - 1 && selected.row === row"
                  ref="cellEditor"
                  v-model="editText"
                  class="spreadsheetEditor"
                  @input="pointed = null"
                  @keydown="onEditKey"
                  @blur="onEditorBlur"
                  @paste="onEditorPaste"
                />
                <template v-else>{{ shown(columnName(column - 1) + row) }}</template>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

    <div v-else-if="!loading" class="spreadsheetEmpty">
      <p>No sheets yet.</p>
      <button v-if="!readonly" type="button" class="spreadsheetFirst" @click="addSheet">Add a sheet</button>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { usePage } from '@inertiajs/vue3'
import axios from 'axios'
import { columnName, cellParts, workOut, shownNumber } from './spreadsheetCalc.js'
import { downloadWorkbook } from '../../xlsx.js'

const page = usePage()
const readonly = computed(() => !!page.props.activeAccount?.readonly)
const accountId = computed(() => page.props.activeAccount?.id)

const sheets = ref([])
const activeId = ref(null)
const loading = ref(true)
const status = reactive({ text: '', problem: false })

const activeSheet = computed(() => sheets.value.find(sheet => sheet.id === activeId.value) ?? null)
const cells = computed(() => activeSheet.value?.cells ?? {})
const results = computed(() => workOut(cells.value))

// A–Z across; rows to 100, or 20 past the last one used.
const columnCount = 26
const rowCount = computed(() => {
  let last = 0
  for (const name of Object.keys(cells.value)) last = Math.max(last, cellParts(name)?.row ?? 0)
  return Math.max(100, last + 20)
})

const selected = reactive({ column: 0, row: 1 })
const selectedName = computed(() => columnName(selected.column) + selected.row)

// A block of cells (dragged across, or Shift with a click or the arrows):
// from the selected cell to this one.
const rangeEnd = reactive({ column: 0, row: 1 })
const range = computed(() => ({
  left: Math.min(selected.column, rangeEnd.column),
  right: Math.max(selected.column, rangeEnd.column),
  top: Math.min(selected.row, rangeEnd.row),
  bottom: Math.max(selected.row, rangeEnd.row),
}))
const isBlock = computed(() => range.value.left !== range.value.right || range.value.top !== range.value.bottom)
const rangeName = computed(() => isBlock.value
  ? columnName(range.value.left) + range.value.top + ':' + columnName(range.value.right) + range.value.bottom
  : selectedName.value)
function namesIn({ left, right, top, bottom }) {
  const names = []
  for (let row = top; row <= bottom; row++) {
    for (let column = left; column <= right; column++) names.push(columnName(column) + row)
  }
  return names
}
const rangeStats = computed(() => {
  if (!isBlock.value) return null
  const numbers = namesIn(range.value).map(name => results.value[name]).filter(r => r?.kind === 'number').map(r => r.value)
  if (!numbers.length) return null
  const sum = numbers.reduce((total, n) => total + n, 0)
  return {
    sum: shownNumber(Math.round(sum * 1e10) / 1e10, ''),
    average: shownNumber(Math.round((sum / numbers.length) * 1e10) / 1e10, ''),
    count: numbers.length,
  }
})

function selectCell(column, row, extend = false) {
  rangeEnd.column = column
  rangeEnd.row = row
  if (!extend) {
    selected.column = column
    selected.row = row
  }
}

const rawOf = name => cells.value[name] ?? ''
function shown(name) {
  const result = results.value[name]
  if (!result) return ''
  if (result.kind === 'number') return shownNumber(result.value, cells.value[name])
  return result.text
}
const inside = (box, { column, row }) => box && column >= box.left && column <= box.right && row >= box.top && row <= box.bottom
function cellClass(name) {
  const result = results.value[name]
  const parts = cellParts(name)
  return {
    selected: parts.column === selected.column && parts.row === selected.row,
    inRange: isBlock.value && inside(range.value, parts),
    pointedAt: editing.value && inside(pointedBox.value, parts),
    number: result?.kind === 'number',
    negative: result?.kind === 'number' && result.value < 0,
    error: result?.kind === 'error',
  }
}

// ── Loading, and saving as it's typed in ────────────────────────────────

async function load() {
  loading.value = true
  try {
    const { data } = await axios.get('/spreadsheets')
    sheets.value = data.map(sheet => ({ ...sheet, cells: { ...sheet.cells } }))
    activeId.value = sheets.value[0]?.id ?? null
    undoStack.length = 0
    if (!sheets.value.length && !readonly.value) await addSheet()
  } catch {
    problem("Couldn't load the spreadsheet")
  } finally {
    loading.value = false
  }
}
onMounted(load)
// Another account's tabs: its own sheets.
watch(accountId, () => { editing.value = false; load() })

const saving = new Map()   // sheet id → a save going (another wanted after it?)
function save(sheet) {
  if (readonly.value) return
  if (saving.has(sheet.id)) { saving.set(sheet.id, true); return }
  saving.set(sheet.id, false)
  status.text = 'Saving…'
  status.problem = false
  axios.put(`/spreadsheets/${sheet.id}`, { cells: sheet.cells })
    .then(() => { if (!status.problem) status.text = 'Saved' })
    .catch(() => problem("Couldn't save — check the connection and type it again"))
    .finally(() => {
      const again = saving.get(sheet.id)
      saving.delete(sheet.id)
      if (again) save(sheet)
    })
}
function problem(text) {
  status.text = text
  status.problem = true
}

// ── Tabs ────────────────────────────────────────────────────────────────

function choose(sheet) {
  if (sheet.id === activeId.value) return
  commit()
  activeId.value = sheet.id
  selectCell(0, 1)
}

async function addSheet() {
  const names = new Set(sheets.value.map(sheet => sheet.name))
  let n = sheets.value.length + 1
  while (names.has(`Sheet ${n}`)) n++
  try {
    const { data } = await axios.post('/spreadsheets', { name: `Sheet ${n}` })
    sheets.value.push({ ...data, cells: { ...data.cells } })
    commit()
    activeId.value = data.id
    selectCell(0, 1)
    if (sheets.value.length > 1) startRename(sheets.value[sheets.value.length - 1])
  } catch {
    problem("Couldn't add a sheet")
  }
}

const renamingId = ref(null)
const renameText = ref('')
const renameBox = ref(null)
function startRename(sheet) {
  if (readonly.value) return
  commit()
  renamingId.value = sheet.id
  renameText.value = sheet.name
  nextTick(() => {
    const box = Array.isArray(renameBox.value) ? renameBox.value[0] : renameBox.value
    box?.focus()
    box?.select()
  })
}
function finishRename() {
  const sheet = sheets.value.find(s => s.id === renamingId.value)
  renamingId.value = null
  if (!sheet) return
  const name = renameText.value.trim()
  if (name === '' || name === sheet.name) return
  sheet.name = name
  axios.put(`/spreadsheets/${sheet.id}`, { name })
    .catch(() => problem("Couldn't rename the sheet"))
}

async function remove(sheet) {
  const used = Object.keys(sheet.cells).length > 0
  if (used && !window.confirm(`Remove the sheet "${sheet.name}" and everything in it?`)) return
  try {
    await axios.delete(`/spreadsheets/${sheet.id}`)
    const index = sheets.value.indexOf(sheet)
    sheets.value.splice(index, 1)
    editing.value = false
    activeId.value = (sheets.value[index] ?? sheets.value[index - 1])?.id ?? null
    for (let i = undoStack.length - 1; i >= 0; i--) if (undoStack[i].sheetId === sheet.id) undoStack.splice(i, 1)
  } catch {
    problem("Couldn't remove the sheet")
  }
}

// ── Typing in cells ─────────────────────────────────────────────────────

const editing = ref(false)
const editingInBar = ref(false)
const editText = ref('')
const gridWrap = ref(null)
const cellEditor = ref(null)

// keep: start from what's in the cell (Enter, F2, a double-click); else
// from what's typed (a key pressed on a cell starts it over).
function startEdit(keep, inBar = false, typed = '') {
  if (readonly.value || !activeSheet.value) return
  if (editing.value) { editingInBar.value = editingInBar.value || inBar; return }
  editing.value = true
  pointed.value = null
  editingInBar.value = inBar
  editText.value = keep ? rawOf(selectedName.value) : typed
  if (!inBar) {
    nextTick(() => {
      const box = Array.isArray(cellEditor.value) ? cellEditor.value[0] : cellEditor.value
      box?.focus()
      const end = box?.value.length ?? 0
      box?.setSelectionRange(end, end)
    })
  }
}

// What's typed goes in the cell (and is saved).
function commit() {
  if (!editing.value) return
  pointed.value = null
  editing.value = false
  editingInBar.value = false
  setCells([[selectedName.value, editText.value]])
}

function cancel() {
  pointed.value = null
  editing.value = false
  editingInBar.value = false
  gridWrap.value?.focus()
}

// [[cell, text], …] put in, as one change (for Ctrl+Z).
const undoStack = []
function setCells(changes) {
  const sheet = activeSheet.value
  if (!sheet || readonly.value) return
  const before = []
  for (const [name, text] of changes) {
    const old = sheet.cells[name] ?? ''
    const now = String(text ?? '')
    if (old === now || (old === '' && now.trim() === '')) continue
    before.push([name, old])
    if (now.trim() === '') delete sheet.cells[name]
    else sheet.cells[name] = now
  }
  if (!before.length) return
  undoStack.push({ sheetId: sheet.id, before })
  if (undoStack.length > 200) undoStack.shift()
  save(sheet)
}

function undoLast() {
  const last = undoStack.pop()
  const sheet = sheets.value.find(s => s.id === last?.sheetId)
  if (!sheet) return
  for (const [name, text] of last.before) {
    if (text === '') delete sheet.cells[name]
    else sheet.cells[name] = text
  }
  if (sheet.id !== activeId.value) activeId.value = sheet.id
  const [name] = last.before[0]
  const parts = cellParts(name)
  selectCell(parts.column, parts.row)
  save(sheet)
  scrollToSelected()
}

// (extend: Shift held, so the block grows from the selected cell.)
function move(columns, rows, extend = false) {
  const from = extend ? rangeEnd : selected
  selectCell(
    Math.min(columnCount - 1, Math.max(0, from.column + columns)),
    Math.max(1, from.row + rows),
    extend,
  )
  scrollToSelected(extend ? columnName(rangeEnd.column) + rangeEnd.row : null)
}
function scrollToSelected(name = null) {
  nextTick(() => {
    gridWrap.value?.querySelector(`[data-cell="${name ?? selectedName.value}"]`)
      ?.scrollIntoView({ block: 'nearest', inline: 'nearest' })
  })
}

// ── Clicking and dragging ───────────────────────────────────────────────

// Typing a sum (after an operator or a bracket, e.g. "sum("): clicking a
// cell puts it in, and dragging puts in the block ("A1:A5"). Clicking
// again, before typing anything else, changes the one just put in.
const pointed = ref(null)        // { at, length, from: {column, row}, to }
const pointedBox = computed(() => pointed.value && {
  left: Math.min(pointed.value.from.column, pointed.value.to.column),
  right: Math.max(pointed.value.from.column, pointed.value.to.column),
  top: Math.min(pointed.value.from.row, pointed.value.to.row),
  bottom: Math.max(pointed.value.from.row, pointed.value.to.row),
})
const barInput = ref(null)
let dragging = null              // 'select' or 'point', while the button is held

function editorBox() {
  if (editingInBar.value) return barInput.value
  return Array.isArray(cellEditor.value) ? cellEditor.value[0] : cellEditor.value
}
function canPoint() {
  if (!editing.value) return false
  const box = editorBox()
  const caret = box?.selectionStart ?? editText.value.length
  if (pointed.value && caret === pointed.value.at + pointed.value.length) return true
  return /[-+*/(,^×÷=:]\s*$/.test(editText.value.slice(0, caret))
}
function pointAt(column, row, extend) {
  const box = editorBox()
  const caret = box?.selectionStart ?? editText.value.length
  const start = pointed.value && extend ? pointed.value.from : { column, row }
  const at = pointed.value && (extend || caret === pointed.value.at + pointed.value.length) ? pointed.value.at : caret
  const length = pointed.value && at === pointed.value.at ? pointed.value.length : 0
  const to = { column, row }
  const same = start.column === to.column && start.row === to.row
  const ref = same
    ? columnName(column) + row
    : columnName(Math.min(start.column, to.column)) + Math.min(start.row, to.row) + ':'
      + columnName(Math.max(start.column, to.column)) + Math.max(start.row, to.row)
  editText.value = editText.value.slice(0, at) + ref + editText.value.slice(at + length)
  pointed.value = { at, length: ref.length, from: start, to }
  nextTick(() => {
    const now = editorBox()
    if (!now) return
    if (document.activeElement !== now) now.focus()
    now.setSelectionRange(at + ref.length, at + ref.length)
  })
}

function onCellDown(event, column, row) {
  if (event.button !== 0) return
  const own = selected.column === column && selected.row === row
  if (editing.value && own && !editingInBar.value) return
  if (!own && canPoint()) {
    // (Keeps the typing where it is.)
    event.preventDefault()
    pointAt(column, row, false)
    dragging = 'point'
    return
  }
  commit()
  selectCell(column, row, event.shiftKey)
  dragging = 'select'
  event.preventDefault()
  gridWrap.value?.focus()
}

function onCellEnter(column, row) {
  if (dragging === 'select') selectCell(column, row, true)
  else if (dragging === 'point' && pointed.value) pointAt(column, row, true)
}

const stopDragging = () => { dragging = null }
onMounted(() => document.addEventListener('mouseup', stopDragging))
onBeforeUnmount(() => document.removeEventListener('mouseup', stopDragging))

function onEditorBlur() {
  // (Leaving for another cell or the bar: that saves it first.)
  setTimeout(() => {
    const focused = document.activeElement
    if (focused?.classList?.contains('spreadsheetEditor') || focused?.classList?.contains('spreadsheetBarInput')) return
    commit()
  }, 0)
}

function onEditKey(event) {
  event.stopPropagation()
  if (event.key === 'Enter') {
    event.preventDefault()
    commit()
    move(0, event.shiftKey ? -1 : 1)
    gridWrap.value?.focus()
  } else if (event.key === 'Tab') {
    event.preventDefault()
    commit()
    move(event.shiftKey ? -1 : 1, 0)
    gridWrap.value?.focus()
  } else if (event.key === 'Escape') {
    event.preventDefault()
    cancel()
  } else if ((event.key === 'ArrowUp' || event.key === 'ArrowDown') && !editingInBar.value) {
    event.preventDefault()
    commit()
    move(0, event.key === 'ArrowUp' ? -1 : 1)
    gridWrap.value?.focus()
  }
}

function onGridKey(event) {
  if (editing.value || event.target !== gridWrap.value) return
  const ctrl = event.ctrlKey || event.metaKey
  if (ctrl && event.key.toLowerCase() === 'z' && !event.shiftKey) {
    // Undoes a cell here, not the plan's last change.
    event.preventDefault()
    event.stopPropagation()
    undoLast()
    return
  }
  if (ctrl || event.altKey) return
  const moves = { ArrowUp: [0, -1], ArrowDown: [0, 1], ArrowLeft: [-1, 0], ArrowRight: [1, 0] }
  if (moves[event.key]) {
    event.preventDefault()
    move(...moves[event.key], event.shiftKey)
  } else if (event.key === 'Tab') {
    event.preventDefault()
    move(event.shiftKey ? -1 : 1, 0)
  } else if (event.key === 'Enter' || event.key === 'F2') {
    event.preventDefault()
    startEdit(true)
  } else if (event.key === 'Delete' || event.key === 'Backspace') {
    event.preventDefault()
    setCells(namesIn(range.value).map(name => [name, '']))
  } else if (event.key.length === 1) {
    event.preventDefault()
    startEdit(false, false, event.key)
  }
}

// Copy, cut and paste: the selected cells' text (rows and columns, as other
// spreadsheets copy them); pasted ones fill the cells from the selected one.
function onCopy(event) {
  if (editing.value) return
  const { left, right, top, bottom } = range.value
  const lines = []
  for (let row = top; row <= bottom; row++) {
    const line = []
    for (let column = left; column <= right; column++) line.push(rawOf(columnName(column) + row))
    lines.push(line.join('\t'))
  }
  event.clipboardData.setData('text/plain', lines.join('\n'))
  event.preventDefault()
}
function onCut(event) {
  if (editing.value) return
  onCopy(event)
  setCells(namesIn(range.value).map(name => [name, '']))
}
function onPaste(event) {
  if (editing.value || readonly.value) return
  const text = event.clipboardData.getData('text/plain')
  if (!text) return
  event.preventDefault()
  pasteCells(text)
}
// Typing in a cell: several cells pasted (from another spreadsheet) fill the
// cells from this one, the same as on the grid (what was being typed is left
// out); just some text goes in where the typing is.
function onEditorPaste(event) {
  const text = event.clipboardData.getData('text/plain')
  if (!/[\t\n]/.test(text.replace(/\r?\n$/, ''))) return
  event.preventDefault()
  cancel()
  pasteCells(text)
}
function pasteCells(text) {
  const { left, top } = range.value
  const changes = []
  rowsOf(text).forEach((line, r) => line.forEach((value, c) => {
    const column = left + c
    if (column < columnCount) changes.push([columnName(column) + (top + r), value])
  }))
  setCells(changes)
  scrollToSelected()
}
// Copied cells as rows of values: tabs between cells, a new line between
// rows. (A cell copied with a line break or tab in it comes in quotes, with
// any quotes in it doubled.)
function rowsOf(text) {
  text = text.replace(/\r\n?/g, '\n').replace(/\n$/, '')
  const rows = [[]]
  let at = 0
  while (at <= text.length) {
    let value = null
    if (text[at] === '"') {
      // Quoted: up to the quote that ends it (followed by a tab, a new line
      // or the end). Otherwise (e.g. "5" inches) it's not quoted after all.
      let end = at + 1
      let inside = ''
      while (end < text.length) {
        if (text[end] === '"' && text[end + 1] === '"') { inside += '"'; end += 2 }
        else if (text[end] === '"') break
        else inside += text[end++]
      }
      if (end < text.length && (end + 1 === text.length || text[end + 1] === '\t' || text[end + 1] === '\n')) {
        value = inside
        at = end + 1
      }
    }
    if (value === null) {
      const stop = text.slice(at).search(/[\t\n]/)
      const end = stop < 0 ? text.length : at + stop
      value = text.slice(at, end)
      at = end
    }
    rows[rows.length - 1].push(value)
    if (text[at] === '\n') rows.push([])
    at++
  }
  return rows
}

// ── Download ────────────────────────────────────────────────────────

function download() {
  const sheet = activeSheet.value
  if (!sheet) return
  let right = -1
  let bottom = 0
  for (const name of Object.keys(sheet.cells)) {
    const parts = cellParts(name)
    if (!parts) continue
    right = Math.max(right, parts.column)
    bottom = Math.max(bottom, parts.row)
  }
  const grid = []
  for (let row = 1; row <= bottom; row++) {
    const line = []
    for (let column = 0; column <= right; column++) {
      const result = results.value[columnName(column) + row]
      line.push(!result || result.kind === 'empty' ? '' : result.kind === 'number' ? result.value : result.text)
    }
    grid.push(line)
  }
  downloadWorkbook(`${sheet.name}.xlsx`, [{ name: sheet.name, grid }])
}

// ── Zoom ────────────────────────────────────────────────────────────────

const ZOOM_MIN = 50
const ZOOM_MAX = 200
const ZOOM_KEY = 'spreadsheetZoom'
const zoom = ref(Number(localStorage.getItem(ZOOM_KEY)) || 100)
function setZoom(value) {
  zoom.value = Math.min(ZOOM_MAX, Math.max(ZOOM_MIN, Math.round(value / 10) * 10))
  localStorage.setItem(ZOOM_KEY, String(zoom.value))
}
const zoomBy = step => setZoom(zoom.value + step)
// Ctrl (or ⌘) and the wheel over the grid: zooms the grid, not the page.
function onWheel(event) {
  if (!(event.ctrlKey || event.metaKey)) return
  event.preventDefault()
  zoomBy(event.deltaY < 0 ? 10 : -10)
}

// Opened again: back on the grid.
defineExpose({ focus: () => nextTick(() => gridWrap.value?.focus()) })
</script>

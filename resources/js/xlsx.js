// Makes Excel (.xlsx) files in the browser and downloads them, with no
// library: an .xlsx is a zip of XML files, written here uncompressed.
//
// downloadWorkbook('History.xlsx', [
//   { name: 'Hydro', columns: [{ header: 'Date', type: 'date', width: 14 }, ...],
//     rows: [['2026-12-15', ...], ...], total: 'Amount' },
// ])
//
// Column types: 'text' (default), 'date' (a 'YYYY-MM-DD...' string),
// 'money' (a number), 'yesno' (true/false, shown as yes or blank).
// total: the header of a money column to add a Total row under.
//
// Or a sheet as it is, cell by cell, with no heading row (the Spreadsheets
// tab): { name: 'Sheet 1', grid: [['Rent', 1200], ['', 'Total']] } (numbers
// stay numbers).

const STYLE = { plain: 0, date: 1, money: 2, header: 3, totalLabel: 3, totalMoney: 4 }

export function downloadWorkbook(fileName, sheets) {
  const blob = new Blob([workbookBytes(sheets)], {
    type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
  })
  const link = document.createElement('a')
  link.href = URL.createObjectURL(blob)
  link.download = safeFileName(fileName)
  document.body.appendChild(link)
  link.click()
  link.remove()
  setTimeout(() => URL.revokeObjectURL(link.href), 1000)
}

export function workbookBytes(sheets) {
  const names = uniqueSheetNames(sheets.map(sheet => sheet.name))

  const files = [
    ['[Content_Types].xml', contentTypes(sheets.length)],
    ['_rels/.rels', ROOT_RELS],
    ['xl/workbook.xml', workbook(names)],
    ['xl/_rels/workbook.xml.rels', workbookRels(sheets.length)],
    ['xl/styles.xml', STYLES],
    ...sheets.map((sheet, i) => [`xl/worksheets/sheet${i + 1}.xml`, worksheet(sheet)]),
  ]

  return zip(files)
}

// ---- The worksheet ----

function worksheet({ columns, rows, total, grid }) {
  if (grid) return gridSheet(grid)
  const lines = [columns.map(column => textCell(column.header, STYLE.header))]

  for (const row of rows) {
    lines.push(columns.map((column, i) => valueCell(row[i], column.type)))
  }

  const totalIndex = total ? columns.findIndex(column => column.header === total) : -1
  if (totalIndex >= 0 && rows.length) {
    const letter = columnLetter(totalIndex)
    const formula = `SUM(${letter}2:${letter}${rows.length + 1})`
    const sum = rows.reduce((amount, row) => amount + (Number(row[totalIndex]) || 0), 0)
    lines.push([]) // a blank row between the entries and the total
    lines.push(columns.map((column, i) => {
      if (i === totalIndex) return { formula, value: round(sum), style: STYLE.totalMoney }
      if (i === 0) return textCell('Total', STYLE.totalLabel)
      return null
    }))
  }

  const sheetData = lines.map((cells, r) => {
    const xml = cells.map((cell, c) => cellXml(cell, `${columnLetter(c)}${r + 1}`)).join('')
    return `<row r="${r + 1}">${xml}</row>`
  }).join('')

  const cols = columns.map((column, i) =>
    `<col min="${i + 1}" max="${i + 1}" width="${column.width ?? 14}" customWidth="1"/>`
  ).join('')

  return XML_HEAD +
    `<worksheet xmlns="${MAIN_NS}">` +
    // The heading row stays put when scrolling down.
    '<sheetViews><sheetView workbookViewId="0">' +
    '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>' +
    '</sheetView></sheetViews>' +
    `<cols>${cols}</cols>` +
    `<sheetData>${sheetData}</sheetData>` +
    '</worksheet>'
}

function gridSheet(grid) {
  const sheetData = grid.map((cells, r) => {
    const xml = cells.map((value, c) => cellXml(
      typeof value === 'number' ? { number: value } : value === '' || value == null ? null : textCell(String(value)),
      `${columnLetter(c)}${r + 1}`,
    )).join('')
    return `<row r="${r + 1}">${xml}</row>`
  }).join('')

  return XML_HEAD + `<worksheet xmlns="${MAIN_NS}"><sheetData>${sheetData}</sheetData></worksheet>`
}

function valueCell(value, type) {
  if (value === null || value === undefined || value === '') return null

  if (type === 'date') {
    const serial = excelDate(value)
    return serial === null ? textCell(String(value)) : { number: serial, style: STYLE.date }
  }
  if (type === 'money') {
    const number = Number(value)
    return Number.isFinite(number) ? { number: round(number), style: STYLE.money } : textCell(String(value))
  }
  if (type === 'yesno') return value ? textCell('yes') : null

  return textCell(String(value))
}

const textCell = (text, style = STYLE.plain) => ({ text, style })

function cellXml(cell, ref) {
  if (!cell) return ''
  const style = cell.style ? ` s="${cell.style}"` : ''
  if (cell.formula) return `<c r="${ref}"${style}><f>${cell.formula}</f><v>${cell.value}</v></c>`
  if (cell.number !== undefined) return `<c r="${ref}"${style}><v>${cell.number}</v></c>`
  return `<c r="${ref}"${style} t="inlineStr"><is><t xml:space="preserve">${escapeXml(cell.text)}</t></is></c>`
}

// Days since Dec 30, 1899, which is how Excel stores dates.
function excelDate(value) {
  const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/)
  if (!match) return null
  const [, year, month, day] = match.map(Number)
  return (Date.UTC(year, month - 1, day) - Date.UTC(1899, 11, 30)) / 86400000
}

function columnLetter(index) {
  let letters = ''
  for (let n = index + 1; n > 0; n = Math.floor((n - 1) / 26)) {
    letters = String.fromCharCode(65 + ((n - 1) % 26)) + letters
  }
  return letters
}

const round = number => Math.round(number * 100) / 100

// ---- Sheet and file names ----

// Excel's rules: at most 31 characters, none of : \ / ? * [ ], not blank,
// no apostrophe at either end, and no two the same (ignoring case).
function uniqueSheetNames(names) {
  const used = new Set()

  return names.map(name => {
    const base = (String(name ?? '').replace(/[:\\/?*[\]]/g, ' ').replace(/\s+/g, ' ')
      .trim().replace(/^'+|'+$/g, '') || 'Sheet').slice(0, 31).trim()

    let candidate = base
    for (let n = 2; used.has(candidate.toLowerCase()); n++) {
      const suffix = ` (${n})`
      candidate = base.slice(0, 31 - suffix.length).trim() + suffix
    }
    used.add(candidate.toLowerCase())
    return candidate
  })
}

const safeFileName = name => String(name).replace(/[\\/:*?"<>|]+/g, ' ').replace(/\s+/g, ' ').trim()

// Characters XML can't hold are dropped; the rest escaped.
const escapeXml = text => String(text)
  .replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F￾￿]/g, '')
  .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;')

// ---- The fixed parts of the workbook ----

const XML_HEAD = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>\n'
const MAIN_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main'
const REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships'
const PKG_REL_NS = 'http://schemas.openxmlformats.org/package/2006/relationships'

function contentTypes(sheetCount) {
  const sheets = Array.from({ length: sheetCount }, (_, i) =>
    `<Override PartName="/xl/worksheets/sheet${i + 1}.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>`
  ).join('')

  return XML_HEAD +
    '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' +
    '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' +
    '<Default Extension="xml" ContentType="application/xml"/>' +
    '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' +
    '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' +
    sheets +
    '</Types>'
}

const ROOT_RELS = XML_HEAD +
  `<Relationships xmlns="${PKG_REL_NS}">` +
  '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' +
  '</Relationships>'

function workbook(names) {
  const sheets = names.map((name, i) =>
    `<sheet name="${escapeXml(name)}" sheetId="${i + 1}" r:id="rId${i + 1}"/>`
  ).join('')

  return XML_HEAD + `<workbook xmlns="${MAIN_NS}" xmlns:r="${REL_NS}"><sheets>${sheets}</sheets></workbook>`
}

function workbookRels(sheetCount) {
  const sheets = Array.from({ length: sheetCount }, (_, i) =>
    `<Relationship Id="rId${i + 1}" Type="${REL_NS}/worksheet" Target="worksheets/sheet${i + 1}.xml"/>`
  ).join('')

  return XML_HEAD +
    `<Relationships xmlns="${PKG_REL_NS}">${sheets}` +
    `<Relationship Id="rId${sheetCount + 1}" Type="${REL_NS}/styles" Target="styles.xml"/>` +
    '</Relationships>'
}

// Cell styles, by position: plain, date, money, bold, bold money.
const STYLES = XML_HEAD +
  `<styleSheet xmlns="${MAIN_NS}">` +
  '<numFmts count="2">' +
  '<numFmt numFmtId="164" formatCode="mmm d, yyyy"/>' +
  '<numFmt numFmtId="165" formatCode="&quot;$&quot;#,##0.00"/>' +
  '</numFmts>' +
  '<fonts count="2">' +
  '<font><sz val="11"/><name val="Calibri"/><family val="2"/></font>' +
  '<font><b/><sz val="11"/><name val="Calibri"/><family val="2"/></font>' +
  '</fonts>' +
  '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>' +
  '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>' +
  '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' +
  '<cellXfs count="5">' +
  '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' +
  '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>' +
  '<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>' +
  '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>' +
  '<xf numFmtId="165" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyNumberFormat="1"/>' +
  '</cellXfs>' +
  '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>' +
  '</styleSheet>'

// ---- A plain (uncompressed) zip ----

function zip(files) {
  const encoder = new TextEncoder()
  const parts = []
  const central = []
  let offset = 0

  for (const [name, text] of files) {
    const nameBytes = encoder.encode(name)
    const data = encoder.encode(text)
    const crc = crc32(data)

    // Version 2.0, UTF-8 names, stored (no compression), date Jan 1, 2020.
    const common = [20, 0x0800, 0, 0, (40 << 9) | (1 << 5) | 1, crc, data.length, data.length, nameBytes.length, 0]

    const local = new DataView(new ArrayBuffer(30))
    local.setUint32(0, 0x04034b50, true)
    writeFields(local, 4, common)
    parts.push(new Uint8Array(local.buffer), nameBytes, data)

    const entry = new DataView(new ArrayBuffer(46))
    entry.setUint32(0, 0x02014b50, true)
    entry.setUint16(4, 20, true) // made by
    writeFields(entry, 6, common)
    // comment length, disk, internal attributes, external attributes: all 0
    entry.setUint32(42, offset, true)
    central.push(new Uint8Array(entry.buffer), nameBytes)

    offset += 30 + nameBytes.length + data.length
  }

  const centralSize = central.reduce((size, part) => size + part.length, 0)
  const end = new DataView(new ArrayBuffer(22))
  end.setUint32(0, 0x06054b50, true)
  end.setUint16(8, files.length, true)
  end.setUint16(10, files.length, true)
  end.setUint32(12, centralSize, true)
  end.setUint32(16, offset, true)

  return concat([...parts, ...central, new Uint8Array(end.buffer)])
}

// The fields a zip's local header and central entry share, from "version needed".
function writeFields(view, at, [version, flags, method, time, date, crc, compressed, size, nameLength, extraLength]) {
  view.setUint16(at, version, true)
  view.setUint16(at + 2, flags, true)
  view.setUint16(at + 4, method, true)
  view.setUint16(at + 6, time, true)
  view.setUint16(at + 8, date, true)
  view.setUint32(at + 10, crc, true)
  view.setUint32(at + 14, compressed, true)
  view.setUint32(at + 18, size, true)
  view.setUint16(at + 22, nameLength, true)
  view.setUint16(at + 24, extraLength, true)
}

function concat(parts) {
  const bytes = new Uint8Array(parts.reduce((size, part) => size + part.length, 0))
  let at = 0
  for (const part of parts) {
    bytes.set(part, at)
    at += part.length
  }
  return bytes
}

let crcTable
function crc32(bytes) {
  if (!crcTable) {
    crcTable = new Uint32Array(256)
    for (let n = 0; n < 256; n++) {
      let c = n
      for (let k = 0; k < 8; k++) c = c & 1 ? 0xEDB88320 ^ (c >>> 1) : c >>> 1
      crcTable[n] = c >>> 0
    }
  }
  let crc = 0xFFFFFFFF
  for (const byte of bytes) crc = crcTable[(crc ^ byte) & 0xFF] ^ (crc >>> 8)
  return (crc ^ 0xFFFFFFFF) >>> 0
}

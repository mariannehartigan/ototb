// Working out the Plan tab's Spreadsheet. No = is needed: whatever reads as a
// calculation is one, e.g. "180+4", "25*12", "1,200 - 15%", "A1+B2",
// "sum(A1:A5)", "3x5" (x or × for times, ÷ for divided by, ^ for to the
// power of). Anything else is text, and so is anything started with ' (a
// date like '12/25). $ signs are fine anywhere ("$A$1" is A1).

const FUNCTIONS = ['SUM', 'AVERAGE', 'AVG', 'MIN', 'MAX', 'COUNT', 'ROUND', 'ABS']

// Column letters: 0 is A, 25 is Z, 26 is AA.
export function columnName(index) {
  let name = ''
  for (let n = index + 1; n > 0; n = Math.floor((n - 1) / 26)) {
    name = String.fromCharCode(65 + ((n - 1) % 26)) + name
  }
  return name
}

export function columnIndex(letters) {
  let n = 0
  for (const letter of letters.toUpperCase()) n = n * 26 + (letter.charCodeAt(0) - 64)
  return n - 1
}

// "B12" → { column: 1, row: 12 }
export function cellParts(name) {
  const match = /^([A-Z]+)(\d+)$/.exec(name)
  return match ? { column: columnIndex(match[1]), row: Number(match[2]) } : null
}

const NUMBER = /(?:\d{1,3}(?:,\d{3})+(?!\d)|\d+)(?:\.\d*)?|\.\d+/y
const WORD = /[A-Za-z]+\d*/y
const RANGE_END = /\s*:\s*([A-Za-z]{1,2}\d+)/y

function tokenize(source) {
  const text = source.replace(/\$/g, '')
  const tokens = []
  const isValue = () => {
    const last = tokens[tokens.length - 1]
    return last && (last.type === 'number' || last.type === 'ref' || last.type === 'range' || last.value === ')' || last.value === '%')
  }
  let at = 0
  while (at < text.length) {
    const ch = text[at]
    if (/\s/.test(ch)) { at++; continue }

    NUMBER.lastIndex = at
    const number = NUMBER.exec(text)
    if (number && /\d/.test(number[0])) {
      tokens.push({ type: 'number', value: Number(number[0].replace(/,/g, '')) })
      at = NUMBER.lastIndex
      continue
    }

    if (/[A-Za-z]/.test(ch)) {
      // x after an amount is times: "3x5", "A1 x 2".
      if ((ch === 'x' || ch === 'X') && isValue()) {
        tokens.push({ type: 'op', value: '*' })
        at++
        continue
      }
      WORD.lastIndex = at
      const word = WORD.exec(text)[0]
      at = WORD.lastIndex
      if (/^[A-Za-z]{1,2}\d+$/.test(word)) {
        const name = word.toUpperCase()
        RANGE_END.lastIndex = at
        const end = RANGE_END.exec(text)
        if (end) {
          tokens.push({ type: 'range', from: name, to: end[1].toUpperCase() })
          at = RANGE_END.lastIndex
        } else {
          tokens.push({ type: 'ref', name })
        }
        continue
      }
      const name = word.toUpperCase()
      if (FUNCTIONS.includes(name) && /^\s*\(/.test(text.slice(at))) {
        tokens.push({ type: 'fn', name })
        continue
      }
      return null
    }

    const op = { '×': '*', '÷': '/', ';': ',' }[ch] ?? ch
    if ('+-*/%^(),'.includes(op)) {
      tokens.push({ type: 'op', value: op })
      at++
      continue
    }
    return null
  }
  return tokens
}

// The calculation in what's typed, or null if it's text.
export function parse(source) {
  let text = String(source ?? '').trim()
  if (text === '' || text.startsWith("'")) return null
  if (text.startsWith('=')) text = text.slice(1)
  const tokens = tokenize(text)
  if (!tokens || tokens.length === 0) return null

  let at = 0
  const peek = () => tokens[at]
  const isOp = value => peek()?.type === 'op' && peek().value === value
  const fail = () => { throw new Error('not a calculation') }

  const sum = () => {
    let node = product()
    while (isOp('+') || isOp('-')) {
      const op = tokens[at++].value
      node = { t: 'bin', op, a: node, b: product() }
    }
    return node
  }
  const product = () => {
    let node = power()
    while (isOp('*') || isOp('/')) {
      const op = tokens[at++].value
      node = { t: 'bin', op, a: node, b: power() }
    }
    return node
  }
  const power = () => {
    const node = unary()
    if (isOp('^')) {
      at++
      return { t: 'bin', op: '^', a: node, b: power() }
    }
    return node
  }
  const unary = () => {
    if (isOp('-')) { at++; return { t: 'neg', a: unary() } }
    if (isOp('+')) { at++; return unary() }
    let node = primary()
    while (isOp('%')) { at++; node = { t: 'pct', a: node } }
    return node
  }
  const primary = () => {
    const token = peek()
    if (!token) fail()
    at++
    if (token.type === 'number') return { t: 'num', v: token.value }
    if (token.type === 'ref') return { t: 'ref', name: token.name }
    if (token.type === 'range') return { t: 'range', from: token.from, to: token.to }
    if (token.type === 'fn') {
      if (!isOp('(')) fail()
      at++
      const args = []
      if (!isOp(')')) {
        args.push(sum())
        while (isOp(',')) { at++; args.push(sum()) }
      }
      if (!isOp(')')) fail()
      at++
      return { t: 'fn', name: token.name, args }
    }
    if (token.type === 'op' && token.value === '(') {
      const node = sum()
      if (!isOp(')')) fail()
      at++
      return node
    }
    fail()
  }

  try {
    const node = sum()
    return at === tokens.length ? node : null
  } catch {
    return null
  }
}

class CellError extends Error {}

// Every cell's answer: { kind: 'number', value } / { kind: 'text', text } /
// { kind: 'error', text } (e.g. #DIV/0!), by cell name. Empty cells aren't
// in it.
export function workOut(cells) {
  const results = {}
  const working = new Set()
  const parsed = {}

  const resultOf = name => {
    if (name in results) return results[name]
    const raw = cells[name]
    if (raw === undefined || String(raw).trim() === '') return { kind: 'empty' }
    if (!(name in parsed)) parsed[name] = parse(raw)
    const node = parsed[name]
    if (!node) {
      const text = String(raw)
      return (results[name] = { kind: 'text', text: text.startsWith("'") ? text.slice(1) : text })
    }
    if (working.has(name)) return { kind: 'error', text: '#CIRCULAR' }
    working.add(name)
    let result
    try {
      const value = evaluate(node)
      if (Array.isArray(value)) throw new CellError('#ERROR')
      if (!Number.isFinite(value)) throw new CellError('#ERROR')
      result = { kind: 'number', value: Math.round(value * 1e10) / 1e10 }
    } catch (error) {
      result = { kind: 'error', text: error instanceof CellError ? error.message : '#ERROR' }
    }
    working.delete(name)
    return (results[name] = result)
  }

  // A cell used in a sum: empty is 0; text can't be added.
  const numberIn = name => {
    const result = resultOf(name)
    if (result.kind === 'empty') return 0
    if (result.kind === 'number') return result.value
    if (result.kind === 'error') throw new CellError(result.text)
    throw new CellError('#VALUE!')
  }

  const cellsIn = (from, to) => {
    const a = cellParts(from)
    const b = cellParts(to)
    const names = []
    for (let row = Math.min(a.row, b.row); row <= Math.max(a.row, b.row); row++) {
      for (let column = Math.min(a.column, b.column); column <= Math.max(a.column, b.column); column++) {
        names.push(columnName(column) + row)
      }
    }
    return names
  }

  // What a function is given: each number (ranges spread out; text and
  // empty cells in a range left out, as in other spreadsheets).
  const numbersFor = args => {
    const numbers = []
    for (const arg of args) {
      if (arg.t === 'range') {
        for (const name of cellsIn(arg.from, arg.to)) {
          const result = resultOf(name)
          if (result.kind === 'error') throw new CellError(result.text)
          if (result.kind === 'number') numbers.push(result.value)
        }
      } else {
        numbers.push(evaluate(arg))
      }
    }
    return numbers
  }

  const evaluate = node => {
    switch (node.t) {
      case 'num': return node.v
      case 'ref': return numberIn(node.name)
      case 'range': throw new CellError('#ERROR')
      case 'neg': return -evaluate(node.a)
      case 'pct': return evaluate(node.a) / 100
      case 'bin': {
        const a = evaluate(node.a)
        const b = evaluate(node.b)
        if (node.op === '+') return a + b
        if (node.op === '-') return a - b
        if (node.op === '*') return a * b
        if (node.op === '^') return a ** b
        if (b === 0) throw new CellError('#DIV/0!')
        return a / b
      }
      case 'fn': {
        if (node.name === 'ROUND') {
          const [value, places = 0] = node.args.map(evaluate)
          const factor = 10 ** Math.round(places)
          return Math.round(value * factor) / factor
        }
        if (node.name === 'ABS') return Math.abs(evaluate(node.args[0] ?? { t: 'num', v: 0 }))
        const numbers = numbersFor(node.args)
        if (node.name === 'SUM') return numbers.reduce((total, n) => total + n, 0)
        if (node.name === 'COUNT') return numbers.length
        if (numbers.length === 0) return 0
        if (node.name === 'MIN') return Math.min(...numbers)
        if (node.name === 'MAX') return Math.max(...numbers)
        return numbers.reduce((total, n) => total + n, 0) / numbers.length
      }
    }
    throw new CellError('#ERROR')
  }

  for (const name of Object.keys(cells)) resultOf(name)
  return results
}

// How a number shows: with commas, and two decimal places when it has
// cents (or the cell was typed with a decimal point): "1,234.50", "184".
// A number typed on its own, like a year (2027), shows as typed.
export function shownNumber(value, raw) {
  const text = String(raw ?? '').trim().replace(/^=/, '')
  if (/^-?\d+$/.test(text)) return text
  const cents = Math.abs(value * 100 - Math.round(value * 100)) < 1e-6
  const typedDecimals = /\d\.\d/.test(text) || /\d\.$/.test(text)
  let places = 0
  if (!Number.isInteger(value) || typedDecimals) places = cents ? 2 : 6
  const shown = value.toLocaleString('en-CA', {
    minimumFractionDigits: Math.min(places, 2),
    maximumFractionDigits: places,
  })
  return shown === '-0' || shown === '-0.00' ? shown.slice(1) : shown
}

// Dollar amounts: two decimal places ("45" → "45.00"), except nothing, which
// is just "0". Text that isn't a number is left as it is.
export function money(value) {
  if (value === null || value === undefined || value === '') return ''
  const text = String(value).trim()
  if (!/^-?\$?[\d,]*\.?\d*$/.test(text) || !/\d/.test(text)) return text
  const number = Number(text.replace(/[$,]/g, ''))
  if (Number.isNaN(number)) return text
  if (Math.round(number * 100) === 0) return '0'
  return number.toFixed(2)
}

// The same with commas, e.g. "1,234.50" (and "0").
export function moneyWithCommas(value) {
  const number = Number(value ?? 0)
  if (Math.round(number * 100) === 0) return '0'
  return number.toLocaleString('en-CA', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

// Shown with a $: "$45.00", "-$12.50", "$0" (a plain 0 stays "$0"). Text
// that isn't a number is left as it is.
function withDollar(shown) {
  if (!/^-?[\d,]*\.?\d*$/.test(shown) || !/\d/.test(shown)) return shown
  return shown.startsWith('-') ? '-$' + shown.slice(1) : '$' + shown
}
export const dollars = value => withDollar(money(value))
export const dollarsWithCommas = value => withDollar(moneyWithCommas(value))

// A sum typed in a money box, like a calculator: "180.00+4" is 184. It can
// use + - * / (x or × for times, ÷ for divided by), brackets and % (a
// percent: "180*15%" is 27). $ and commas are fine. Null if it isn't a sum
// (just a number, or something that doesn't work out).
export function calculate(text) {
  const source = String(text ?? '').replace(/[$,\s]/g, '').replace(/[x×]/gi, '*').replace(/÷/g, '/')
  // Just a number (perhaps negative): nothing to work out.
  if (!/[-+*/%()]/.test(source.replace(/^-/, ''))) return null
  if (!/^[\d.+\-*/%()]+$/.test(source)) return null

  let at = 0
  const peek = () => source[at]
  const number = () => {
    const match = /^\d*\.?\d+|^\d+\.?/.exec(source.slice(at))
    if (!match) throw new Error()
    at += match[0].length
    return Number(match[0])
  }
  // A number or a bracketed sum, perhaps with a sign in front or a % after.
  const factor = () => {
    if (peek() === '-') { at++; return -factor() }
    if (peek() === '+') { at++; return factor() }
    let value
    if (peek() === '(') {
      at++
      value = sum()
      if (peek() !== ')') throw new Error()
      at++
    } else {
      value = number()
    }
    while (peek() === '%') { at++; value /= 100 }
    return value
  }
  const product = () => {
    let value = factor()
    while (peek() === '*' || peek() === '/') {
      const op = source[at++]
      const next = factor()
      value = op === '*' ? value * next : value / next
    }
    return value
  }
  const sum = () => {
    let value = product()
    while (peek() === '+' || peek() === '-') {
      const op = source[at++]
      const next = product()
      value = op === '+' ? value + next : value - next
    }
    return value
  }

  try {
    const value = sum()
    if (at !== source.length || !Number.isFinite(value)) return null
    return Math.round(value * 100) / 100
  } catch {
    return null
  }
}

// A money box left (or Enter pressed) with a sum in it: the sum is worked out
// before anything saves it (this runs first, before the page's own change
// handlers), and what's saved is the answer.
function workOutSum(event) {
  const el = event.target
  if (!el?.dataset || el.dataset.money === undefined) return
  // An amount deleted (nothing left in a box that had one): 0. (A box that
  // started empty, e.g. an add form, stays empty.)
  if (el.value.trim() === '' && el._moneyHadValue) {
    el.value = '0'
    el.dispatchEvent(new Event('input', { bubbles: true }))
    return
  }
  const answer = calculate(el.value)
  if (answer === null) {
    // Just an amount, typed with a $ or commas ("$1,200"): saved as 1200.
    const plain = el.value.replace(/[$,\s]/g, '')
    if (plain !== el.value && /^-?\d*\.?\d+$|^-?\d+\.$/.test(plain)) {
      el.value = plain
      el.dispatchEvent(new Event('input', { bubbles: true }))
    }
    return
  }
  el.value = money(answer)
  el.dispatchEvent(new Event('input', { bubbles: true }))
}
if (typeof document !== 'undefined') {
  // (Whether a money box had an amount when the cursor went into it.)
  document.addEventListener('focusin', event => {
    const el = event.target
    if (el?.dataset && el.dataset.money !== undefined) el._moneyHadValue = el.value.trim() !== ''
  }, true)
  document.addEventListener('change', workOutSum, true)
  // Enter in a box that sends its form straight away: work it out first.
  document.addEventListener('keydown', event => { if (event.key === 'Enter') workOutSum(event) }, true)
}

// v-money on an amount box (MoneyInput puts it on its box, with the $
// beside it): shows its amount that way while the cursor isn't in it. Only
// what's shown changes; what's typed is what's saved.
function show(el) {
  if (document.activeElement === el) return
  const shown = money(el.value)
  if (shown !== el.value) el.value = shown
}

export const moneyDirective = {
  mounted(el) {
    el.dataset.money = ''
    show(el)
    el._moneyShow = () => show(el)
    el.addEventListener('blur', el._moneyShow)
  },
  updated(el) {
    show(el)
  },
  beforeUnmount(el) {
    el.removeEventListener('blur', el._moneyShow)
  },
}

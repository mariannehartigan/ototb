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

// v-money on an amount box (after its v-model): shows its amount that way
// while the cursor isn't in it. Only what's shown changes; what's typed is
// what's saved.
function show(el) {
  if (document.activeElement === el) return
  const shown = money(el.value)
  if (shown !== el.value) el.value = shown
}

export const moneyDirective = {
  mounted(el) {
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

// Income & Expenses' "Income minus bills": fetched in the background soon
// after the page opens (Home.vue), for the number of months last picked,
// so it shows straight away when the tab is clicked. Kept for the account
// and number of months it was fetched for; the box fetches it again
// quietly when it opens, so it's up to date.
import axios from 'axios'

export const CASHFLOW_KEPT = 'cashflowSummaryLength'

// How many months was last picked (8 to start).
export function keptMonthCount() {
  try {
    const kept = JSON.parse(localStorage.getItem(CASHFLOW_KEPT) ?? 'null')
    const n = Math.max(1, Math.floor(Number(kept?.count ?? 8) || 1))
    return Math.min(120, kept?.unit === 'years' ? n * 12 : n)
  } catch {
    return 8
  }
}

let kept = null // { account, months, data }
let pending = null // { account, months, promise }

export function fetchCashflow(account, months) {
  if (pending && pending.account === account && pending.months === months) return pending.promise
  const promise = axios.get('/cashflowsummary', { params: { months } }).then(({ data }) => {
    kept = { account, months, data }
    return data
  }).finally(() => { if (pending?.promise === promise) pending = null })
  pending = { account, months, promise }
  return promise
}

// What's kept for this account and number of months (null: nothing yet).
export const keptCashflow = (account, months) =>
  (kept && kept.account === account && kept.months === months ? kept.data : null)

// Soon after the page opens, once the browser's not busy: fetched ahead.
export function prefetchCashflow(account) {
  if (account == null) return
  const months = keptMonthCount()
  if (keptCashflow(account, months) || (pending?.account === account && pending.months === months)) return
  const go = () => fetchCashflow(account, months).catch(() => {})
  if (window.requestIdleCallback) window.requestIdleCallback(go, { timeout: 4000 })
  else setTimeout(go, 1500)
}

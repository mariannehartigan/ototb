// The Trending Graphs' data, fetched in the background soon after the page
// opens (Home.vue), so the tab shows its graphs straight away when it's
// clicked. Kept for the account it was fetched for (another account:
// fetched again). Opening the tab shows what's kept and fetches it again
// quietly, so it's up to date.

const URLS = { net: '/graphs/net', debts: '/graphs/debts', spending: '/graphs/spending', overall: '/graphs/overall' }

let kept = null // { account, data: { net, debts, spending, overall } }
let pending = null // { account, promise }

// Fetches all four (any that fail: left out).
export function fetchGraphs(account) {
  if (pending && pending.account === account) return pending.promise
  const promise = Promise.allSettled(Object.values(URLS).map(url => window.axios.get(url)))
    .then(results => {
      const data = {}
      Object.keys(URLS).forEach((name, i) => { if (results[i].status === 'fulfilled') data[name] = results[i].value.data })
      if (pending?.promise === promise) pending = null
      kept = { account, data: { ...(kept?.account === account ? kept.data : {}), ...data } }
      return kept.data
    })
  pending = { account, promise }
  return promise
}

// What's kept for this account (null: nothing yet).
export const keptGraphs = account => (kept?.account === account ? kept.data : null)

// Soon after the page opens, once the browser's not busy: fetched ahead.
export function prefetchGraphs(account) {
  if (account == null || keptGraphs(account) || pending?.account === account) return
  const go = () => fetchGraphs(account)
  if (window.requestIdleCallback) window.requestIdleCallback(go, { timeout: 4000 })
  else setTimeout(go, 1500)
}

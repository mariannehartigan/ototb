// Fast switching between accounts (the account tabs under the header).
//
// Each account's page data is kept here once it's been seen, and the other
// accounts' data is loaded in the background (GET /accountdata/{id}). So
// clicking another account's tab shows its data straight away, with no wait
// for the server. The server is told about the switch at the same time, and
// sends fresh data when it answers (in case anything changed meanwhile).
// Until then, `accountSwitch.pending` is true and Home.vue doesn't allow
// changes, so nothing is saved to the account that was shown before.

import { reactive } from 'vue'
import axios from 'axios'
import { router } from '@inertiajs/vue3'

export const accountSwitch = reactive({ pending: false })

// "userId:accountId" -> that account's page data.
const saved = new Map()
const key = (userId, accountId) => `${userId}:${accountId}`

// Keeps the data of the account being shown (called whenever it changes).
export function rememberAccount(userId, accountId, props) {
  if (!userId || !accountId) return
  // (Not errors, a header message or "budget applied" messages: those were
  // for that one page, and are shown already.)
  const { errors, notice, budgetsApplied, ...data } = props
  saved.set(key(userId, accountId), data)
}

// Loads the other accounts' data, one at a time, if it isn't here yet.
export async function preloadAccounts(userId, accountIds) {
  for (const accountId of accountIds) {
    if (saved.has(key(userId, accountId))) continue
    try {
      const { data } = await axios.get(`/accountdata/${accountId}`)
      // (It may have been shown, and so saved fresher, while this loaded.)
      if (!saved.has(key(userId, accountId))) saved.set(key(userId, accountId), data)
    } catch {
      // Not loaded ahead: switching to it just waits for the server.
    }
  }
}

export function switchAccount(userId, accountId) {
  const data = saved.get(key(userId, accountId))

  if (data) {
    // Show it now, as a fresh page...
    router.replace({
      props: current => ({ ...current, budgetsApplied: [], ...data, errors: {}, notice: null }),
      preserveState: false,
      preserveScroll: true,
    })
  }

  // ...and switch on the server, which sends the up-to-date data.
  accountSwitch.pending = true
  router.post('/activeaccount', { account_id: accountId }, {
    // Already a fresh page if it was shown from what's saved here.
    preserveState: !!data,
    preserveScroll: true,
    onFinish: () => { accountSwitch.pending = false },
  })
}

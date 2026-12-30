// What the column at the right (under the Change Log tab) shows:
//  - nothing, at first;
//  - a balance's changes, when its arrow (▸) is clicked on the Plan tab
//    ({ kind: 'history', key, title, url, historyKind, refresh });
//  - what a save changed, e.g. a reconciled expense
//    ({ kind: 'changes', title, undoActionId });
//  - on the Data tab: nothing, or one item's changes, when its arrow (▸)
//    there is clicked ({ kind: 'log', key, section, item });
// and, with the arrows at the column's top right, the whole Change Log across
// the page (expanded), with what the column shows lit up (on the Data tab:
// just its changes, all but the Plan's).
// The Data tab has its own: what each showed is put back on going back to it
// (page: 'data', or 'other' for the rest of the tabs).
// Kept through a refresh (in this browser tab, for the account it was on), so
// the page looks the same.
import { reactive, watch } from 'vue'

const KEPT = 'sidePanel'
const kept = (() => {
  try { return JSON.parse(sessionStorage.getItem(KEPT) ?? 'null') } catch { return null }
})()

// (account: the account it's for; restored: a balance's changes put back
// after a refresh, to be lined up with its line again, see SidePanel.vue.)
// (saved: what the other page's column showed.)
export const sidePanel = reactive({
  view: kept?.view ?? null,
  expanded: !!kept?.expanded,
  account: kept?.account ?? null,
  page: kept?.page ?? 'other',
  saved: kept?.saved ?? {},
  restored: ['history', 'log'].includes(kept?.view?.kind),
})

watch(() => [sidePanel.view, sidePanel.expanded, sidePanel.account, sidePanel.page, sidePanel.saved], () => {
  sessionStorage.setItem(KEPT, JSON.stringify({
    view: sidePanel.view, expanded: sidePanel.expanded, account: sidePanel.account, page: sidePanel.page, saved: sidePanel.saved,
  }))
}, { deep: true })

// The tab shown: the Data tab and the rest each keep what their column shows.
export function panelForTab(tabId) {
  const page = tabId === 'data' ? 'data' : 'other'
  if (page === sidePanel.page) return
  sidePanel.saved = { ...sidePanel.saved, [sidePanel.page]: sidePanel.view }
  sidePanel.page = page
  sidePanel.view = sidePanel.saved[page] ?? null
  // (Lined up with its line again, once it's drawn: see SidePanel.vue.)
  sidePanel.restored = ['history', 'log'].includes(sidePanel.view?.kind)
}

// The account shown: another one's column starts blank.
export function panelForAccount(account) {
  if (sidePanel.account !== null && sidePanel.account !== account) {
    sidePanel.view = null
    sidePanel.expanded = false
    sidePanel.saved = {}
  }
  sidePanel.account = account
}

export function showInPanel(view) {
  sidePanel.view = view
}

// Clicked again (or closed with its ×): blank.
export function togglePanel(view) {
  sidePanel.view = sidePanel.view?.key && sidePanel.view.key === view.key ? null : view
}

export function closePanel() {
  sidePanel.view = null
}

// The Current tab clicked while it's open: from Reconcile Expense, back to
// the plan.
export const planRequest = reactive({ n: 0 })

// The Data tab clicked while it's open: a box shown on its own goes back to
// all of them.
export const dataRequest = reactive({ n: 0 })

// Investigate (on a reconciled expense in a balance's changes): Reconcile
// Expense opens on the Current tab with that expense in it. (n: counts the
// requests, for the tabs to open; receiptId: until the form has loaded it.)
export const reconcileRequest = reactive({ receiptId: null, n: 0 })

export function investigate(receiptId) {
  // (Across the page, it would be over Reconcile Expense.)
  sidePanel.expanded = false
  reconcileRequest.receiptId = receiptId
  reconcileRequest.n++
}

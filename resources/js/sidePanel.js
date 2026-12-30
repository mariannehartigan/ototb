// What's open on the page (one at a time), and the whole Change Log:
//  - nothing, at first;
//  - a balance's changes, under its line, when its arrow (▸) is clicked on
//    the Current tab ({ kind: 'history', key, title, historyKind });
//  - a Data item's changes, under it, when its arrow is clicked there
//    ({ kind: 'log', key, section, item });
//  - what a save changed, e.g. a reconciled expense, under the Reconcile
//    Expense form ({ kind: 'changes', title, undoActionId });
// and, opened with the Change Log tab, the whole Change Log across the page
// (expanded), with what's open lit up (on the Data tab: just its changes,
// all but the Plan's).
// The Data tab has its own: what each had open is put back on going back to
// it (page: 'data', or 'other' for the rest of the tabs).
// Kept through a refresh (in this browser tab, for the account it was on), so
// the page looks the same.
import { reactive, watch } from 'vue'

const KEPT = 'sidePanel'
const kept = (() => {
  try { return JSON.parse(sessionStorage.getItem(KEPT) ?? 'null') } catch { return null }
})()

// (account: the account it's for.)
// (saved: what the other page had open.)
export const sidePanel = reactive({
  view: kept?.view ?? null,
  expanded: !!kept?.expanded,
  account: kept?.account ?? null,
  page: kept?.page ?? 'other',
  saved: kept?.saved ?? {},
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
// requests, for the tabs to open; receiptId: until the form has loaded it;
// showing: the one in the form now, which a balance's changes mark Showing.)
export const reconcileRequest = reactive({ receiptId: null, n: 0, showing: null })

export function investigate(receiptId) {
  // (Across the page, it would be over Reconcile Expense.)
  sidePanel.expanded = false
  reconcileRequest.receiptId = receiptId
  reconcileRequest.n++
}

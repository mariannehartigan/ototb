// What the column at the right (under the Change Log tab) shows:
//  - nothing, at first;
//  - a balance's changes, when its arrow (▸) is clicked on the Plan tab
//    ({ kind: 'history', key, title, url, historyKind, refresh });
//  - what a save changed, e.g. a reconciled expense
//    ({ kind: 'changes', title, undoActionId });
// and, with the arrows at the column's top right, the whole Change Log across
// the page (expanded), with what the column shows lit up.
// Kept through a refresh (in this browser tab, for the account it was on), so
// the page looks the same.
import { reactive, watch } from 'vue'

const KEPT = 'sidePanel'
const kept = (() => {
  try { return JSON.parse(sessionStorage.getItem(KEPT) ?? 'null') } catch { return null }
})()

// (account: the account it's for; restored: a balance's changes put back
// after a refresh, to be lined up with its line again, see SidePanel.vue.)
export const sidePanel = reactive({
  view: kept?.view ?? null,
  expanded: !!kept?.expanded,
  account: kept?.account ?? null,
  restored: kept?.view?.kind === 'history',
})

watch(() => [sidePanel.view, sidePanel.expanded, sidePanel.account], () => {
  sessionStorage.setItem(KEPT, JSON.stringify({ view: sidePanel.view, expanded: sidePanel.expanded, account: sidePanel.account }))
}, { deep: true })

// The account shown: another one's column starts blank.
export function panelForAccount(account) {
  if (sidePanel.account !== null && sidePanel.account !== account) {
    sidePanel.view = null
    sidePanel.expanded = false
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

// What the column at the right (under the Change Log tab) shows:
//  - nothing, at first;
//  - a balance's changes, when its arrow (▸) is clicked on the Plan tab
//    ({ kind: 'history', key, title, url, historyKind, refresh });
//  - what a save changed, e.g. a reconciled expense
//    ({ kind: 'changes', title, undoActionId });
// and, with the arrows at the column's top right, across the whole page
// (expanded): what it shows, or with nothing picked the whole Change Log.
import { reactive } from 'vue'

export const sidePanel = reactive({ view: null, expanded: false })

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

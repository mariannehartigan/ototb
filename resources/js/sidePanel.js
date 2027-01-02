// What's open on the page (one at a time), and the whole Change Log:
//  - nothing, at first;
//  - a balance's changes, under its line, when its arrow (▸) is clicked on
//    the Current tab ({ kind: 'history', key, title, historyKind });
//  - an Accounts, Income & Expenses or Budget item's changes, under it, when its
//    arrow is clicked there
//    ({ kind: 'log', key, section, item });
//  - what a save changed, e.g. a reconciled expense, under the Reconcile
//    Expense form ({ kind: 'changes', title, undoActionId });
// Accounts, Income & Expenses and Budget each have their own: what each had open is
// put back on going back to it (page: the tab's id, or 'other' for the rest
// of the tabs).
// Kept through a refresh (in this browser tab, for the account it was on), so
// the page looks the same.
import { reactive, watch } from 'vue'

const KEPT = 'sidePanel'
const kept = (() => {
  try { return JSON.parse(sessionStorage.getItem(KEPT) ?? 'null') } catch { return null }
})()

// (account: the account it's for.)
// (saved: what the other page had open.)
// (other: on the Plan tab, Budget and Credit each have a line open at once:
// the one in the other box, left open when a line in this one opened.)
export const sidePanel = reactive({
  view: kept?.view ?? null,
  other: kept?.other ?? null,
  account: kept?.account ?? null,
  page: kept?.page ?? 'other',
  saved: kept?.saved ?? {},
})

watch(() => [sidePanel.view, sidePanel.other, sidePanel.account, sidePanel.page, sidePanel.saved], () => {
  sessionStorage.setItem(KEPT, JSON.stringify({
    view: sidePanel.view, other: sidePanel.other, account: sidePanel.account, page: sidePanel.page, saved: sidePanel.saved,
  }))
}, { deep: true })

// The tab shown: Accounts, Income & Expenses and Budget each keep what their column
// shows, and the rest of the tabs theirs.
export const DATA_TABS = ['accounts', 'cashflow', 'budget']
export function panelForTab(tabId) {
  const page = DATA_TABS.includes(tabId) ? tabId : 'other'
  if (page === sidePanel.page) return
  sidePanel.saved = { ...sidePanel.saved, [sidePanel.page]: sidePanel.view, [sidePanel.page + ':other']: sidePanel.other }
  sidePanel.page = page
  sidePanel.view = sidePanel.saved[page] ?? null
  sidePanel.other = sidePanel.saved[page + ':other'] ?? null
}

// The account shown: another one's column starts blank.
export function panelForAccount(account) {
  if (sidePanel.account !== null && sidePanel.account !== account) {
    sidePanel.view = null
    sidePanel.other = null
    sidePanel.saved = {}
  }
  sidePanel.account = account
}

export function showInPanel(view) {
  sidePanel.view = view
  sidePanel.other = null
}

// Whether it's open (the latest one, or Budget's or Credit's left open).
export const isOpen = key => sidePanel.view?.key === key || sidePanel.other?.key === key

// A different kind of balance's line (Budget's, Credit's): its box has one
// open at once, the other box keeping its own.
const otherBox = (a, b) => a?.kind === 'history' && b?.kind === 'history' && a.historyKind !== b.historyKind

// Clicked again (or closed with its ×): blank (or, on the Plan tab, the other
// box's line still open). Another in the same box: that one instead.
export function togglePanel(view) {
  const { view: open, other } = sidePanel
  if (open?.key && open.key === view.key) {
    sidePanel.view = other
    sidePanel.other = null
    return
  }
  if (other?.key && other.key === view.key) {
    sidePanel.other = null
    return
  }
  sidePanel.other = otherBox(open, view) ? open : otherBox(other, view) ? other : null
  sidePanel.view = view
}

export function closePanel() {
  sidePanel.view = null
  sidePanel.other = null
}

// The Current tab clicked while it's open: from Reconcile Expense, back to
// the plan.
export const planRequest = reactive({ n: 0 })

// Accounts, Income & Expenses or Budget clicked while it's open: a box shown on its
// own goes back to all of them.
export const dataRequest = reactive({ n: 0 })

// Investigate (on a reconciled expense in a balance's changes): Reconcile
// Expense opens on the Current tab with that expense in it. (n: counts the
// requests, for the tabs to open; receiptId: until the form has loaded it;
// showing: the one in the form now, which a balance's changes mark Showing.)
// (change: any other change in a balance's list, its details, until the tab
// has taken it; showingChange: its key while it's shown there.)
// (balanceEdits: counts the edits saved there, so the lists fetch again.)
// (balance: a Budget line's pen, the line to change there, until the tab
// has taken it; showingBalance: its key while it's being changed.)
export const reconcileRequest = reactive({ receiptId: null, n: 0, showing: null, change: null, showingChange: null, balanceEdits: 0, balance: null, showingBalance: null })

export function investigate(receiptId) {
  reconcileRequest.receiptId = receiptId
  reconcileRequest.n++
}

// A change that isn't a reconciled expense (e.g. a weekly budget applied, or
// one typed in): its details shown in Reconcile Expense.
// A Budget line's pen: its balance, to change in Reconcile Expense.
export function changeBalance(details) {
  reconcileRequest.balance = details
  reconcileRequest.n++
}

export function showChange(details) {
  reconcileRequest.change = details
  reconcileRequest.n++
}

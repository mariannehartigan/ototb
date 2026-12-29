// What the column at the right (under the Change Log tab) shows:
//  - nothing, at first;
//  - a balance's changes, when its arrow (▸) is clicked on the Plan tab
//    ({ kind: 'history', key, title, url, historyKind, refresh });
//  - what a save changed, e.g. a reconciled expense
//    ({ kind: 'changes', title, undoActionId });
// and, opened with the expand arrows on the Change Log tab, the whole Change
// Log, wider (expanded).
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

import { reactive } from 'vue'

// What an expense just changed (budgets by their key, accounts by id), so the
// Balances on the right can light them up for a moment.
const HIGHLIGHT_MS = 10000

export const justChanged = reactive({ budgets: [], accounts: [] })

let timer = null

export function showJustChanged({ budgets = [], accounts = [] }) {
  clearTimeout(timer)
  justChanged.budgets = [...new Set(budgets)]
  justChanged.accounts = [...new Set(accounts)]
  timer = setTimeout(() => {
    justChanged.budgets = []
    justChanged.accounts = []
  }, HIGHLIGHT_MS)
}

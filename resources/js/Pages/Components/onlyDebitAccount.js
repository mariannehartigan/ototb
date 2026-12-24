import { usePage } from '@inertiajs/vue3'

// The bank (debit) account's name when there's just one, or "". A "From
// account" box starts on it. (The plan uses the same for a weekly budget
// with no account picked: GenerateBudgetsService::onlyDebitAccountName.)
export function onlyDebitAccountName() {
  const debit = (usePage().props.debitCreditAccounts ?? []).filter(account => account.type === 'debit')
  return debit.length === 1 ? debit[0].description : ''
}

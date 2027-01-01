<?php

namespace App\Http\Controllers;

use App\Models\BankAccountLink;
use App\Models\BankTransaction;
use App\Models\DebitCreditAccount;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// Reconcile Expense's "To reconcile" list: transactions imported from a
// bank's download file (CSV, e.g. RBC's), each reconciled into an expense or
// skipped. (Not part of Undo or the Change Log.)
class BankTransactionController extends Controller
{
    // The ones still to reconcile (or, skipped=1, the ones skipped), oldest
    // first; and each account in the files, with which account it is.
    public function index(Request $request)
    {
        $accountId = activeAccountId();
        $this->guessLinks($accountId);
        $links = BankAccountLink::where('account_id', $accountId)->pluck('debit_credit_account_id', 'bank_account');

        $transactions = BankTransaction::where('account_id', $accountId)
            ->whereNull('receipt_id')
            ->where('skipped', $request->boolean('skipped'))
            ->orderBy('date')->orderBy('id')
            ->get()
            ->map(fn ($transaction) => [
                'id' => $transaction->id,
                'bank_account' => $transaction->bank_account,
                'date' => $transaction->date->toDateString(),
                'description' => $transaction->description,
                'amount' => $transaction->amount,
                'store' => $this->storeIn($transaction->description),
                'from_account' => $links[$transaction->bank_account] ?? null,
            ]);

        $bankAccounts = BankTransaction::where('account_id', $accountId)->distinct()->orderBy('bank_account')->pluck('bank_account')
            ->map(fn ($name) => ['name' => $name, 'account' => $links[$name] ?? null]);

        return response()->json([
            'transactions' => $transactions,
            'bankAccounts' => $bankAccounts,
            'skippedCount' => BankTransaction::where('account_id', $accountId)->whereNull('receipt_id')->where('skipped', true)->count(),
        ]);
    }

    // A bank's download file: its transactions not imported before go on the
    // list.
    public function import(Request $request)
    {
        abort_unless(activeAccountId(), 403);
        $request->validate(['file' => ['required', 'file', 'max:5120']]);

        $rows = $this->rowsOf(file_get_contents($request->file('file')->getRealPath()));
        $accountId = activeAccountId();

        // (The same transaction twice in a file, e.g. two coffees the same
        // day: each counted, so both come in, and neither comes in again.)
        $seen = [];
        $added = 0;
        foreach ($rows as $row) {
            $same = implode('|', [$row['bank_account'], $row['date'], $row['description'], $row['amount']]);
            $seen[$same] = ($seen[$same] ?? 0) + 1;
            $transaction = BankTransaction::firstOrCreate(
                ['account_id' => $accountId, 'fingerprint' => hash('sha256', $same . '|' . $seen[$same])],
                $row + ['account_id' => $accountId],
            );
            $added += $transaction->wasRecentlyCreated ? 1 : 0;
        }

        return response()->json(['added' => $added, 'inFile' => count($rows)]);
    }

    // Skipped, or (skipped false) put back on the list.
    public function update(Request $request, BankTransaction $transaction)
    {
        abort_unless($transaction->account_id === activeAccountId(), 403);
        $validated = $request->validate(['skipped' => ['required', 'boolean']]);
        $transaction->update(['skipped' => $validated['skipped']]);

        return response()->json(['ok' => true]);
    }

    // All the ones on the list skipped at once.
    public function skipAll()
    {
        BankTransaction::where('account_id', activeAccountId())->whereNull('receipt_id')->where('skipped', false)->update(['skipped' => true]);

        return response()->json(['ok' => true]);
    }

    // Which of the bank and credit card accounts an account in the files is.
    public function link(Request $request)
    {
        abort_unless(activeAccountId(), 403);
        $validated = $request->validate([
            'bank_account' => ['required', 'string', 'max:60'],
            'account' => ['required', 'integer', Rule::exists('debit_credit_accounts', 'id')->where('account_id', activeAccountId())],
        ]);
        BankAccountLink::updateOrCreate(
            ['account_id' => activeAccountId(), 'bank_account' => $validated['bank_account']],
            ['debit_credit_account_id' => $validated['account']],
        );

        return response()->json(['ok' => true]);
    }

    // An account in the files not yet said to be one of theirs: a good guess
    // kept for it, so it's filled in straight away (and stays, until it's
    // changed): the one with its name in it ("Visa 4510..." is Visa), or
    // else, for a chequing or savings account, their only bank account (e.g.
    // "Chequing 0567" is RBC, when RBC is their only one).
    private function guessLinks($accountId): void
    {
        if (! $accountId) {
            return;
        }
        $linked = BankAccountLink::where('account_id', $accountId)->pluck('bank_account')->all();
        $names = BankTransaction::where('account_id', $accountId)->whereNotIn('bank_account', $linked)->distinct()->pluck('bank_account');
        if ($names->isEmpty()) {
            return;
        }
        $accounts = \App\Models\DebitCreditAccount::where('account_id', $accountId)->get(['id', 'description', 'type']);
        foreach ($names as $name) {
            // (Closest first: just its name, e.g. Chequing; then one whose name
            // is in it; then one with it in its name, e.g. Joint Chequing.)
            $full = mb_strtolower($name);
            $plain = trim(preg_replace('/[\d\s*-]+$/', '', $full));
            $guess = null;
            foreach ([
                fn ($description) => $description === $plain,
                fn ($description) => str_contains($full, $description),
                fn ($description) => $plain !== '' && str_contains($description, $plain),
            ] as $matches) {
                $found = $accounts->filter(fn ($account) => trim($account->description) !== '' && $matches(mb_strtolower(trim($account->description))));
                if ($found->isNotEmpty()) {
                    $guess = $found->count() === 1 ? $found->first() : null;
                    break;
                }
            }
            if (! $guess && preg_match('/chequing|checking|savings|bank/i', $name)) {
                $banks = $accounts->where('type', 'debit');
                $guess = $banks->count() === 1 ? $banks->first() : null;
            }
            if ($guess) {
                BankAccountLink::create(['account_id' => $accountId, 'bank_account' => $name, 'debit_credit_account_id' => $guess->id]);
            }
        }
    }

    // ---- Reading the file ----

    // Each transaction in the file: [bank_account, date, description,
    // amount]. The columns are found by their headings: RBC's (Account Type,
    // Account Number, Transaction Date, Description 1 and 2, CAD$, USD$),
    // and most banks' (Date, Description, Amount; or Debit and Credit).
    private function rowsOf(string $text): array
    {
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $text);
        rewind($stream);
        $lines = [];
        while (($line = fgetcsv($stream, 0, ',', '"', '')) !== false) {
            if ($line !== [null]) {
                $lines[] = array_map(fn ($cell) => trim((string) $cell), $line);
            }
        }
        fclose($stream);

        // The headings: the first line with a date heading.
        $start = null;
        foreach ($lines as $l => $line) {
            if ($this->column($line, ['transaction date', 'date', 'posted date', 'posting date', 'trans. date']) !== null) {
                $start = $l;
                break;
            }
        }
        if ($start === null) {
            throw ValidationException::withMessages(['file' => "That file doesn't look like a bank's transactions (no Date column)."]);
        }

        $headings = array_map('mb_strtolower', $lines[$start]);
        $date = $this->column($headings, ['transaction date', 'date', 'posted date', 'posting date', 'trans. date']);
        $descriptions = array_keys(array_filter($headings, fn ($heading) => preg_match('/description|payee|merchant|details|memo|^name$|narrative/', $heading)));
        $amount = $this->column($headings, ['cad$', 'amount', 'amount (cad)', 'cad', 'transaction amount']);
        $usd = $this->column($headings, ['usd$', 'amount (usd)', 'usd']);
        $out = $this->column($headings, ['debit', 'withdrawal', 'withdrawals', 'money out', 'debit amount']);
        $in = $this->column($headings, ['credit', 'deposit', 'deposits', 'money in', 'credit amount']);
        $type = $this->column($headings, ['account type']);
        $number = $this->column($headings, ['account number', 'account']);
        if ($amount === null && $out === null && $in === null) {
            throw ValidationException::withMessages(['file' => "That file doesn't look like a bank's transactions (no Amount column)."]);
        }

        $rows = [];
        foreach (array_slice($lines, $start + 1) as $line) {
            $day = $this->dateIn($line[$date] ?? '');
            $money = $amount !== null ? $this->number($line[$amount] ?? '') : null;
            if ($money === null && $usd !== null) {
                $money = $this->number($line[$usd] ?? '');
            }
            if ($money === null && ($out !== null || $in !== null)) {
                $spent = $out !== null ? $this->number($line[$out] ?? '') : null;
                $received = $in !== null ? $this->number($line[$in] ?? '') : null;
                $money = $spent !== null || $received !== null ? ($received ?? 0) - abs($spent ?? 0) : null;
            }
            if ($day === null || $money === null) {
                continue;
            }

            $description = implode(' ', array_filter(array_map(fn ($c) => $line[$c] ?? '', $descriptions), fn ($part) => $part !== ''));
            $description = trim(preg_replace('/\s+/', ' ', $description)) ?: '(No description)';

            // e.g. "Chequing 0567" (only the end of the number is kept).
            $digits = $number !== null ? preg_replace('/\D/', '', $line[$number] ?? '') : '';
            $bankAccount = trim(($type !== null ? ($line[$type] ?? '') : '') . ' ' . substr($digits, -4)) ?: 'Bank file';

            $rows[] = [
                'bank_account' => mb_strimwidth($bankAccount, 0, 60),
                'date' => $day,
                'description' => mb_strimwidth($description, 0, 255, '…'),
                'amount' => number_format($money, 2, '.', ''),
            ];
        }

        return $rows;
    }

    // The first of these headings in the line (any capitals), or null.
    private function column(array $line, array $names): ?int
    {
        $line = array_map(fn ($cell) => mb_strtolower(trim((string) $cell)), $line);
        foreach ($names as $name) {
            $found = array_search($name, $line, true);
            if ($found !== false) {
                return $found;
            }
        }
        return null;
    }

    // "12/25/2026" (RBC: month first; with a day over 12 first, day first),
    // "2026-12-25" or "25 Dec 2026" -> "2026-12-25", or null.
    private function dateIn(string $text): ?string
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }
        try {
            if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $text, $m)) {
                [$month, $day] = (int) $m[1] > 12 ? [(int) $m[2], (int) $m[1]] : [(int) $m[1], (int) $m[2]];
                return checkdate($month, $day, (int) $m[3]) ? sprintf('%04d-%02d-%02d', $m[3], $month, $day) : null;
            }
            return Carbon::parse($text)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    // "-1,234.56", "$12", "(45.00)" -> a number, or null if blank.
    private function number(string $text): ?float
    {
        $text = trim(str_replace([',', '$', ' '], '', $text));
        if ($text === '') {
            return null;
        }
        $negative = str_starts_with($text, '(') && str_ends_with($text, ')');
        $text = trim($text, '()');
        if (! is_numeric($text)) {
            return null;
        }
        return $negative ? -(float) $text : (float) $text;
    }

    // Where it was bought, from the bank's description: "CONTACTLESS INTERAC
    // PURCHASE - 2565 DAIRY QUEEN #11" -> "Dairy Queen #11". Purchases only
    // (a transfer or a payment has no store); "" when there's none.
    private function storeIn(string $description): string
    {
        if (! preg_match('/PURCHASE|POS |VISA DEBIT|DEBIT CARD/i', $description) || ! str_contains($description, ' - ')) {
            return '';
        }
        $store = trim(substr($description, strrpos($description, ' - ') + 3));
        $store = preg_replace('/^\d{3,5}\s+/', '', $store);
        $store = preg_replace('/^SQ \*/i', '', $store);
        $store = rtrim($store, ' #');

        return mb_strimwidth(mb_convert_case(mb_strtolower($store), MB_CASE_TITLE), 0, 100);
    }
}

<?php

namespace App\Commerce;

use App\Commerce\Models\Account;
use App\Commerce\Models\Expense;
use App\Commerce\Models\RegisterSession;
use App\Commerce\Models\ShopLog;
use App\Commerce\Models\Transaction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Dépenses de la boutique : numéro, compte débité, pièce jointe privée. Payée avec le tiroir
 * d'une caisse ouverte ($session), la dépense diminue aussi les espèces attendues à la clôture.
 */
final class Expenses
{
    public const DISK = 'local'; // storage/app/private : jamais servi par le serveur web

    public const FILE_RULES = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:5120'];

    private const DETAILS = ['expense_category_id', 'label', 'payee', 'reference', 'note'];

    /** $data : amount (devise du compte), spent_at, location_id et les informations descriptives (DETAILS). */
    public static function create(array $data, Account $account, User $user, ?UploadedFile $file = null, ?RegisterSession $session = null): Expense
    {
        $amount = Money::round((float) $data['amount'], $account->currencyCode());
        if ($amount <= 0) {
            throw new FinanceException(__('Le montant doit être supérieur à zéro.'));
        }
        if (! $account->is_active) {
            throw new FinanceException(__('Ce compte est désactivé.'));
        }
        $foreign = $account->isForeign();
        $main = Accounts::toMain($account, $amount);
        $attachment = $file ? self::store($file) : [];

        try {
            return DB::transaction(function () use ($data, $account, $user, $session, $amount, $foreign, $main, $attachment) {
                if ($session) {
                    Accounts::lockOpen($session);
                }
                $expense = Expense::create([
                    'number' => Sequence::next('expense'), 'account_id' => $account->id, 'register_session_id' => $session?->id,
                    'location_id' => $data['location_id'] ?? null, 'spent_at' => $data['spent_at'] ?? today(), 'user_id' => $user->id,
                    'amount' => $main, 'currency' => $foreign ? $account->currency : null, 'foreign_amount' => $foreign ? $amount : null, 'rate' => $foreign ? Accounts::rate($account) : null,
                ] + $attachment + array_intersect_key($data, array_flip(self::DETAILS)));
                Accounts::record($account, Transaction::EXPENSE, -$amount, -$main, [
                    'expense_id' => $expense->id, 'register_session_id' => $session?->id, 'label' => $expense->label, 'reference' => $expense->reference, 'user_id' => $user->id,
                    'happened_at' => $expense->spent_at->isToday() ? now() : $expense->spent_at,
                ]);

                return $expense;
            });
        } catch (\Throwable $e) {
            if ($attachment) {
                Storage::disk(self::DISK)->delete($attachment['attachment']);
            }
            throw $e;
        }
    }

    /** Informations descriptives et pièce jointe ; le montant, la date et le compte ne changent plus. */
    public static function update(Expense $expense, array $data, ?UploadedFile $file = null): void
    {
        $old = $file ? $expense->attachment : null;
        $expense->update(array_intersect_key($data, array_flip(self::DETAILS)) + ($file ? self::store($file) : []));
        if ($old) {
            Storage::disk(self::DISK)->delete($old);
        }
    }

    /** Annulation : l'argent revient au compte par une écriture inverse ; la dépense reste visible. */
    public static function cancel(Expense $expense, User $user): void
    {
        DB::transaction(function () use ($expense, $user) {
            $expense = Expense::query()->lockForUpdate()->findOrFail($expense->id);
            if ($expense->isCancelled()) {
                return;
            }
            if ($expense->session && ! $expense->session->isOpen()) {
                throw new FinanceException(__('Cette dépense appartient à une caisse clôturée : elle ne peut plus être annulée.'));
            }
            $expense->update(['cancelled_at' => now(), 'cancelled_by' => $user->id]);
            foreach (Transaction::query()->where('expense_id', $expense->id)->whereNull('reverses_id')->with('account')->get() as $entry) {
                Accounts::record($entry->account, Transaction::EXPENSE, -(float) $entry->amount, -(float) $entry->value, [
                    'expense_id' => $expense->id, 'reverses_id' => $entry->id, 'register_session_id' => $entry->register_session_id,
                    'label' => __('Annulation'), 'reference' => $entry->reference, 'user_id' => $user->id,
                ]);
            }
            ShopLog::record('expense.cancelled', $expense, ['number' => $expense->number, 'amount' => (float) $expense->amount]);
        });
    }

    /** @return array{attachment: string, attachment_name: string} */
    private static function store(UploadedFile $file): array
    {
        $path = $file->store('shop/expenses/'.now()->format('Y'), self::DISK);
        if (! $path) {
            throw new FinanceException(__('La pièce jointe n’a pas pu être enregistrée.'));
        }
        $name = Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'piece', 120, '');

        return ['attachment' => $path, 'attachment_name' => $name.'.'.$file->extension()];
    }
}

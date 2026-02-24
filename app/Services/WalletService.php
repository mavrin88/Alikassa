<?php

namespace App\Services;

use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WalletService
{
    /**
     * Зачисление средств после подтверждённого депозита в блокчейне.
     */
    public function creditConfirmedDeposit(
        int $userId,
        string $currency,
        string $amount,
        ?string $externalId = null,
        array $meta = []
    ): WalletTransaction {
        return DB::transaction(function () use ($userId, $currency, $amount, $externalId, $meta) {
            if ($externalId) {
                $existing = WalletTransaction::where('external_id', $externalId)
                    ->where('reason', 'deposit')
                    ->where('direction', 'credit')
                    ->where('status', 'confirmed')
                    ->first();

                if ($existing) {
                    return $existing;
                }
            }

            $wallet = Wallet::where('user_id', $userId)
                ->where('currency', $currency)
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                $wallet = Wallet::create([
                    'user_id'      => $userId,
                    'currency'     => $currency,
                    'balance'      => 0,
                    'hold_balance' => 0,
                ]);

                $wallet = Wallet::whereKey($wallet->id)->lockForUpdate()->first();
            }

            $tx = new WalletTransaction([
                'direction'   => 'credit',
                'amount'      => $amount,
                'status'      => 'confirmed',
                'external_id' => $externalId,
                'reason'      => 'deposit',
                'meta'        => $meta,
            ]);

            $wallet->balance = bcadd($wallet->balance, $amount, 8);
            $wallet->save();
            $wallet->transactions()->save($tx);

            return $tx;
        });
    }

    /**
     * Поставить средства в холд при создании заявки на вывод/платёж.
     */
    public function holdForWithdrawal(
        int $userId,
        string $currency,
        string $amount,
        ?string $externalId = null,
        array $meta = []
    ): WalletTransaction {
        return DB::transaction(function () use ($userId, $currency, $amount, $externalId, $meta) {
            $wallet = Wallet::where('user_id', $userId)
                ->where('currency', $currency)
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                throw new RuntimeException('Wallet not found');
            }

            $available = bcsub($wallet->balance, $wallet->hold_balance, 8);
            if (bccomp($available, $amount, 8) < 0) {
                throw new RuntimeException('Insufficient available balance');
            }

            $tx = new WalletTransaction([
                'direction'   => 'hold',
                'amount'      => $amount,
                'status'      => 'pending',
                'external_id' => $externalId,
                'reason'      => 'withdrawal',
                'meta'        => $meta,
            ]);

            $wallet->hold_balance = bcadd($wallet->hold_balance, $amount, 8);
            $wallet->save();
            $wallet->transactions()->save($tx);

            return $tx;
        });
    }

    /**
     * Подтвердить списание после успеха транзакции в блокчейне.
     */
    public function confirmDebitFromHold(string $externalId): WalletTransaction
    {
        return DB::transaction(function () use ($externalId) {
            $holdTx = WalletTransaction::where('external_id', $externalId)
                ->where('direction', 'hold')
                ->where('reason', 'withdrawal')
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if (!$holdTx) {
                throw new RuntimeException('Hold transaction not found or already processed');
            }

            $wallet = Wallet::whereKey($holdTx->wallet_id)->lockForUpdate()->first();

            if (!$wallet) {
                throw new RuntimeException('Wallet not found');
            }

            $amount = $holdTx->amount;

            if (bccomp($wallet->hold_balance, $amount, 8) < 0) {
                throw new RuntimeException('Inconsistent hold balance');
            }

            $wallet->balance      = bcsub($wallet->balance, $amount, 8);
            $wallet->hold_balance = bcsub($wallet->hold_balance, $amount, 8);
            $wallet->save();

            $holdTx->status = 'confirmed';
            $holdTx->save();

            $debitTx = new WalletTransaction([
                'direction'   => 'debit',
                'amount'      => $amount,
                'status'      => 'confirmed',
                'external_id' => $externalId,
                'reason'      => 'withdrawal',
                'meta'        => $holdTx->meta,
            ]);

            $wallet->transactions()->save($debitTx);

            return $debitTx;
        });
    }

    /**
     * Освободить холд, если вывод отменён или не прошёл.
     */
    public function releaseHold(string $externalId): WalletTransaction
    {
        return DB::transaction(function () use ($externalId) {
            $holdTx = WalletTransaction::where('external_id', $externalId)
                ->where('direction', 'hold')
                ->where('reason', 'withdrawal')
                ->where('status', 'pending')
                ->lockForUpdate()
                ->first();

            if (!$holdTx) {
                throw new RuntimeException('Hold transaction not found or already processed');
            }

            $wallet = Wallet::whereKey($holdTx->wallet_id)->lockForUpdate()->first();

            if (!$wallet) {
                throw new RuntimeException('Wallet not found');
            }

            $amount = $holdTx->amount;

            if (bccomp($wallet->hold_balance, $amount, 8) < 0) {
                throw new RuntimeException('Inconsistent hold balance');
            }

            $wallet->hold_balance = bcsub($wallet->hold_balance, $amount, 8);
            $wallet->save();

            $holdTx->status = 'failed';
            $holdTx->save();

            $releaseTx = new WalletTransaction([
                'direction'   => 'release',
                'amount'      => $amount,
                'status'      => 'confirmed',
                'external_id' => $externalId,
                'reason'      => 'withdrawal_cancelled',
                'meta'        => $holdTx->meta,
            ]);

            $wallet->transactions()->save($releaseTx);

            return $releaseTx;
        });
    }
}



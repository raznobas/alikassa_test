<?php

namespace App\Services\CryptoWallet;

use App\Models\CryptoBalance;
use App\Models\CryptoTransaction;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CryptoWalletService
{
    private const WITHDRAW_LIMIT = '2.00000000';

    private const BLOCKED_ADDRESSES = [
        '0x000000000000000000000000000000000000dead',
        'tb1qfraudwallet1234567890',
    ];

    public function deposit(int $userId, string $currency, string $amount, ?string $reference = null): CryptoTransaction
    {
        $this->assertAmount($amount);

        $reference ??= 'dep_' . str()->uuid();

        return DB::transaction(function () use ($userId, $currency, $amount, $reference) {
            $existing = CryptoTransaction::query()->where('reference', $reference)->first();
            if ($existing) {
                return $existing;
            }

            $riskReason = bccomp($amount, '100000.00000000', 8) >= 0 ? 'high_amount' : null;

            if ($riskReason !== null) {
                return CryptoTransaction::query()->create([
                    'user_id' => $userId,
                    'currency' => mb_strtoupper($currency),
                    'type' => CryptoTransaction::TYPE_CREDIT,
                    'status' => CryptoTransaction::STATUS_ON_HOLD,
                    'amount' => $amount,
                    'reference' => $reference,
                    'risk_level' => 'high',
                    'risk_reason' => $riskReason,
                ]);
            }

            $balance = $this->lockOrCreateBalance($userId, $currency);
            $balance->available_balance = bcadd($balance->available_balance, $amount, 8);
            $balance->save();

            return CryptoTransaction::query()->create([
                'user_id' => $userId,
                'currency' => mb_strtoupper($currency),
                'type' => CryptoTransaction::TYPE_CREDIT,
                'status' => CryptoTransaction::STATUS_COMPLETED,
                'amount' => $amount,
                'reference' => $reference,
                'risk_level' => 'low',
            ]);
        });
    }

    public function withdrawal(int $userId, string $currency, string $amount, string $address, ?string $reference = null): CryptoTransaction
    {
        $this->assertAmount($amount);

        $reference ??= 'wd_' . str()->uuid();

        return DB::transaction(function () use ($userId, $currency, $amount, $address, $reference) {
            $existing = CryptoTransaction::query()->where('reference', $reference)->first();
            if ($existing) {
                return $existing;
            }

            $riskReason = $this->riskReasonForWithdrawal($amount, $address);

            if ($riskReason !== null) {
                return CryptoTransaction::query()->create([
                    'user_id' => $userId,
                    'currency' => mb_strtoupper($currency),
                    'type' => CryptoTransaction::TYPE_DEBIT,
                    'status' => CryptoTransaction::STATUS_REJECTED,
                    'amount' => $amount,
                    'reference' => $reference,
                    'address' => $address,
                    'risk_level' => 'high',
                    'risk_reason' => $riskReason,
                ]);
            }

            $balance = $this->lockOrCreateBalance($userId, $currency);

            if (bccomp($balance->available_balance, $amount, 8) < 0) {
                throw new RuntimeException('Insufficient balance.');
            }

            $balance->available_balance = bcsub($balance->available_balance, $amount, 8);
            $balance->save();

            return CryptoTransaction::query()->create([
                'user_id' => $userId,
                'currency' => mb_strtoupper($currency),
                'type' => CryptoTransaction::TYPE_DEBIT,
                'status' => CryptoTransaction::STATUS_COMPLETED,
                'amount' => $amount,
                'reference' => $reference,
                'address' => $address,
                'risk_level' => 'low',
            ]);
        });
    }

    public function balance(int $userId, string $currency): array
    {
        $balance = CryptoBalance::query()
            ->where('user_id', $userId)
            ->where('currency', mb_strtoupper($currency))
            ->first();

        return [
            'available_balance' => $balance ? (string) $balance->available_balance : '0.00000000',
        ];
    }

    private function lockOrCreateBalance(int $userId, string $currency): CryptoBalance
    {
        $currency = mb_strtoupper($currency);

        $balance = CryptoBalance::query()
            ->where('user_id', $userId)
            ->where('currency', $currency)
            ->lockForUpdate()
            ->first();

        if ($balance) {
            return $balance;
        }

        return CryptoBalance::query()->create([
            'user_id' => $userId,
            'currency' => $currency,
            'available_balance' => '0.00000000',
            'hold_balance' => '0.00000000',
        ]);
    }

    private function riskReasonForWithdrawal(string $amount, string $address): ?string
    {
        if (in_array(mb_strtolower($address), self::BLOCKED_ADDRESSES, true)) {
            return 'blocked_address';
        }

        if (bccomp($amount, self::WITHDRAW_LIMIT, 8) === 1) {
            return 'amount_limit';
        }

        return null;
    }

    private function assertAmount(string $amount): void
    {
        if (! is_numeric($amount) || bccomp($amount, '0', 8) <= 0) {
            throw new RuntimeException('Amount must be positive.');
        }
    }
}

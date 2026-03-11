<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CryptoWallet\CryptoWalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class CryptoWalletController extends Controller
{
    public function __construct(private readonly CryptoWalletService $service)
    {
    }

    public function deposit(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'currency' => ['required', 'string', 'max:10'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'reference' => ['nullable', 'string', 'max:191'],
        ]);

        try {
            $transaction = $this->service->deposit(
                (int) $payload['user_id'],
                $payload['currency'],
                (string) $payload['amount'],
                $payload['reference'] ?? null,
            );
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($transaction, 201);
    }

    public function withdrawal(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'currency' => ['required', 'string', 'max:10'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'address' => ['required', 'string', 'max:191'],
            'reference' => ['nullable', 'string', 'max:191'],
        ]);

        try {
            $transaction = $this->service->withdrawal(
                (int) $payload['user_id'],
                $payload['currency'],
                (string) $payload['amount'],
                $payload['address'],
                $payload['reference'] ?? null,
            );
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json($transaction, 201);
    }

    public function balance(int $userId, string $currency): JsonResponse
    {
        return response()->json([
            'user_id' => $userId,
            'currency' => mb_strtoupper($currency),
            'balance' => $this->service->balance($userId, $currency),
        ]);
    }
}

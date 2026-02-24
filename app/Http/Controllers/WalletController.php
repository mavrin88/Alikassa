<?php

namespace App\Http\Controllers;

use App\Services\WalletService;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function depositCallback(Request $request, WalletService $walletService)
    {
        $userId     = (int) $request->input('user_id');
        $currency   = (string) $request->input('currency');
        $amount     = (string) $request->input('amount');
        $externalId = (string) $request->input('txid');

        $tx = $walletService->creditConfirmedDeposit(
            $userId,
            $currency,
            $amount,
            $externalId,
            ['raw' => $request->all()]
        );

        return response()->json([
            'status' => 'ok',
            'tx_id'  => $tx->id,
        ]);
    }

    public function createWithdrawal(Request $request, WalletService $walletService)
    {
        $user = $request->user();

        $currency   = (string) $request->input('currency');
        $amount     = (string) $request->input('amount');
        $externalId = (string) $request->input('withdrawal_id');

        $tx = $walletService->holdForWithdrawal(
            $user->id,
            $currency,
            $amount,
            $externalId,
            ['ip' => $request->ip()]
        );

        return response()->json([
            'status'     => 'created',
            'hold_tx_id' => $tx->id,
        ]);
    }
}



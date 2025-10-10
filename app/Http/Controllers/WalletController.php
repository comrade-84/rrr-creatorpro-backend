<?php

namespace App\Http\Controllers;

use App\Models\WalletTransaction;
use Exception;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    /**
     * Get transaction history for the authenticated user
     */
    public function transactionHistory(Request $request)
    {
        try {
            $transactions = WalletTransaction::where('user_id', $request->user()->id)
                ->orderBy('created_at', 'desc')
                ->with('user') // Include user details if needed
                ->paginate(15);

            return response()->json([
                'status' => 'success',
                'data' => $transactions
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch transactions: ' . $e->getMessage()
            ], 400);
        }
    }
}
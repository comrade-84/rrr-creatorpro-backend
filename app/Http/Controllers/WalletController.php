<?php

namespace App\Http\Controllers;

use App\Models\WalletTransaction;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
class WalletController extends Controller
{
    /**
     * Get transaction history for the authenticated user
     */
    public function transactionHistory(Request $request)
    {
        try {
            $query = WalletTransaction::query();

            // Filter by authenticated user
            if ($request->user()) {
                $query->where('user_id', $request->user()->id);
            }

            // Filter by status
            if ($request->filled('status')) {
                $validStatuses = ['completed', 'pending', 'failed'];
                $status = strtolower($request->status);
                if (in_array($status, $validStatuses)) {
                    $query->where('status', $status);
                }
            }

            // Filter by type
            if ($request->filled('type')) {
                $validTypes = ['credit', 'debit'];
                $type = strtolower($request->type);
                if (in_array($type, $validTypes)) {
                    $query->where('type', $type);
                }
            }

            // Filter by date range
            if ($request->filled('start_date')) {
                $query->whereDate('created_at', '>=', $request->start_date);
            }
            if ($request->filled('end_date')) {
                $query->whereDate('created_at', '<=', $request->end_date);
            }

            // Filter by amount range
            if ($request->filled('min_amount')) {
                $query->where('amount', '>=', $request->min_amount);
            }
            if ($request->filled('max_amount')) {
                $query->where('amount', '<=', $request->max_amount);
            }

            $transactions = $query->orderBy('created_at', 'desc')
                ->paginate($request->per_page ?? 15);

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



     public function getWalletStats()
    {
        $user = Auth::user();
        
        $totalDeposits = WalletTransaction::where('user_id', $user->id)
            ->where('type', 'credit')
            ->where('status', 'completed')
            ->sum('amount');

        $totalSpent = WalletTransaction::where('user_id', $user->id)
            ->where('type', 'debit')
            ->where('status', 'completed')
            ->sum('amount');

        return response()->json([
            'total_deposits' => $totalDeposits,
            'total_spent' => $totalSpent,
            'current_balance' => $user->wallet_balance
        ]);
    }

    /**
     * Request a withdrawal from the user's wallet
     */
    public function requestWithdrawal(Request $request)
    {
        try {
            // Validate the request
            $validatedData = $request->validate([
                'amount' => 'required|numeric|min:1',
                'bank_name' => 'required|string',
                'account_number' => 'required|string',
                'account_name' => 'required|string'
            ]);

            $user = Auth::user();
             $reference = 'TXN_' . uniqid() . time();

            // Check if user has sufficient balance
            if ($user->wallet_balance < $validatedData['amount']) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Insufficient balance'
                ], 400);
            }

            // Begin transaction
            DB::beginTransaction();

            try {
                // Create withdrawal transaction
                $withdrawal = WalletTransaction::create([
                    'user_id' => $user->id,
                    'amount' => $validatedData['amount'],
                    'type' => 'debit',
                    'status' => 'pending',
                    'description' => 'Withdrawal request',
                    'reference' => $reference ,
                    'metadata' => [
                        'bank_name' => $validatedData['bank_name'],
                        'account_number' => $validatedData['account_number'],
                        'account_name' => $validatedData['account_name']
                    ]
                ]);

                // Update user's balance
                $user->wallet_balance -= $validatedData['amount'];
                $user->save();

                DB::commit();

                return response()->json([
                    'status' => 'success',
                    'message' => 'Withdrawal request submitted successfully',
                    'data' => [
                        'transaction' => $withdrawal,
                        'new_balance' => $user->wallet_balance
                    ]
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to process withdrawal: ' . $e->getMessage()
            ], 400);
        }
    }
}
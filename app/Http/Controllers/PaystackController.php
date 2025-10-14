<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WalletTransaction;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PaystackController extends Controller
{
    protected $baseUrl = 'https://api.paystack.co';
    
    /**
     * Handle JSON responses with proper error handling
     */
    protected function handleResponse($status, $message, $data = null)
    {
        return response()->json([
            'status' => $status,
            'message' => $message,
            'data' => $data
        ], $status === 'success' ? 200 : 400);
    }

    /**
     * Handle exceptions and return JSON response
     */
    protected function handleException(Exception $e)
    {
        return $this->handleResponse(
            'error',
            'An error occurred: ' . $e->getMessage()
        );
    }

    /**
     * Get Paystack secret key from environment
     */
    protected function getSecretKey()
    {
        return config('services.paystack.secret_key');
    }

    /**
     * Initialize a payment transaction
     */
    public function initialize(Request $request)
    {
        try {
            // Validate request
            $validated = $request->validate([
                'amount' => 'required|numeric|min:100',
            ]);

            $user = $request->user();
            $amount = $validated['amount'];
            $reference = 'TXN_' . uniqid() . time();

            // Create pending wallet transaction
            $transaction = WalletTransaction::create([
                'user_id' => $user->id,
                'amount' => $amount,
                'type' => 'credit',
                'status' => 'pending',
                'reference' => $reference,
                'description' => 'Paystack Deposit'
            ]);

            // Initialize payment with Paystack
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->getSecretKey(),
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/transaction/initialize', [
                'email' => $user->email,
                'amount' => $amount * 100, // Convert to kobo
                'reference' => $reference,
                'callback_url' => route('paystack.callback'),
            ]);

            if (!$response->successful()) {
                throw new Exception('Failed to initialize payment: ' . $response->body());
            }

            $data = $response->json();
            
            return $this->handleResponse(
                'success',
                'Payment initialized',
                ['payment_url' => $data['data']['authorization_url']]
            );

        } catch (Exception $e) {
            return $this->handleException($e);
        }
    }

    /**
     * Handle payment callback from Paystack
     */
    public function callback(Request $request)
    {
        try {
            $reference = $request->reference;
            if (!$reference) {
                throw new Exception('No reference supplied');
            }

            // Verify payment with Paystack
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->getSecretKey(),
                'Content-Type' => 'application/json',
            ])->get($this->baseUrl . '/transaction/verify/' . $reference);

            if (!$response->successful()) {
                throw new Exception('Failed to verify payment');
            }

            $data = $response->json();
            
            // Find the transaction
            $transaction = WalletTransaction::where('reference', $reference)
                ->where('status', 'pending')
                ->first();

            if (!$transaction) {
                throw new Exception('Transaction not found or already processed');
            }

            if ($data['data']['status'] === 'success') {
                // Update transaction status
                $transaction->update([
                    'status' => 'completed',
                    'proof_url' => $data['data']['authorization']['authorization_code'] ?? null,
                ]);

                // Update user's wallet balance
                $user = User::find($transaction->user_id);
                $user->increment('wallet_balance', $transaction->amount);

                return $this->handleResponse(
                    'success',
                    'Payment verified successfully',
                    ['reference' => $reference]
                );
            } else {
                // Mark transaction as failed
                $transaction->update(['status' => 'failed']);
                
                throw new Exception('Payment verification failed');
            }
        } catch (Exception $e) {
            return $this->handleException($e);
        }
    }
}

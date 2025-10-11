<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\campaign;
use App\Models\WalletTransaction;
use App\Models\PlatformPrice;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;


class Creatorcontroller extends Controller
{
    public function fundWallet(Request $request)
    {

        $request->validate([
            'amount' => 'required|min:500|numeric',
            'payment_proof' => 'nullable|image|mimes:jpg,jpeg,png,pdf|max:2048',
        ]);


        $user = Auth::user();
        $reference = Str::uuid();
        $proofPath = null;

        if ($request->hasFile('payment_proof')) {
            $proofPath = $request->file('payment_proof')->store('payment_proofs', 'public');
        }

        $transaction = WalletTransaction::create([
            'user_id' => $user->id,
            'type' => 'credit',
            'amount' => $request->amount,
            'description' => 'Manual bank transfer',
            'status' => 'pending',
            'reference' => $reference,
            'proof_url' => $proofPath,
        ]);

        return response()->json([
            'message' => 'Payment submitted successfully! Awaiting admin verification.',
            'transaction' => $transaction,
        ], 201);
    }



    public function createCampaign(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:1000',    
        'requirements' => 'required|string|max:1000',
            'platform' => 'required|in:tiktok,facebook,instagram,youtube,x',
            'type' => 'required|in:followers,likes,comments,views',
            'target_url' => 'required|url',
            'target_quantity' => 'required|integer|min:1',
        ]);

        // Get the price for this platform and type
        $platformPrice = PlatformPrice::where('platform', $request->platform)
            ->where('type', $request->type)
            ->where('is_active', true)
            ->first();

        if (!$platformPrice) {
            return response()->json(['message' => 'No active pricing found for this platform and type'], 404);
        }

        $user = Auth::user();
        $totalCost = $request->target_quantity * $platformPrice->price_per_unit;

        if ($user->wallet_balance < $totalCost) {
            return response()->json(['message' => 'Insufficient wallet balance!'], 403);
        }
        
        $campaign = Campaign::create([
            'title' => $request->title,
             'description' => $request->description, 
        'requirements' => $request->requirements, 
            'user_id' => $user->id,
            'platform' => $request->platform,
            'type' => $request->type,
            'target_url' => $request->target_url,
            'target_quantity' => $request->target_quantity,
            'cost_per_unit' => $platformPrice->price_per_unit,
            'available_slots' => $request->target_quantity,
            'reward_per_task' => $platformPrice->price_per_unit,
            'total_cost' => $totalCost,
            'status' => 'active',
            'start_date' => now(),
        ]);

        // deduct wallet
        $user->wallet_balance -= $totalCost;
        $user->save();

        WalletTransaction::create([
            'user_id' => $user->id,
            'type' => 'debit',
            'amount' => $totalCost,
            'description' => 'Campaign payment',
            'status' => 'completed',
            'reference' => Str::uuid(),
        ]);

        return response()->json([
            'message' => 'Campaign created successfully!',
            'campaign' => $campaign,
            'balance' => $user->wallet_balance,
        ], 201);
    }


      public function myCampaigns()
    {
        $user = Auth::user();
        $campaigns = Campaign::where('user_id', $user->id)
            ->latest()
            ->paginate(9);
        return response()->json($campaigns);
    }

    // 🔹 View Wallet History
    public function walletHistory()
    {
        $user = Auth::user();
        $transactions = WalletTransaction::where('user_id', $user->id)
            ->latest()
            ->paginate(10);
        return response()->json($transactions);
    }

}

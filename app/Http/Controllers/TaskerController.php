<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\WalletTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TaskerController extends Controller
{
    public function getAvailableCampaigns(Request $request)
    {
        $query = Campaign::where('status', 'active')
            ->where('available_slots', '>', 0);

        // Filter by platform if specified
        if ($request->has('platform')) {
            $query->where('platform', $request->platform);
        }

        // Filter by type if specified
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $campaigns = $query->select([
            'id',
            'platform',
            'type',
            'target_url',
            'reward_per_task',
            'available_slots',
            'title'
        ])->paginate(10);

        return response()->json($campaigns);
    }

    public function claimTask(Request $request, Campaign $campaign)
    {
        // Check if campaign is still active and has available slots
        if ($campaign->status !== 'active' || $campaign->available_slots <= 0) {
            return response()->json(['message' => 'No available slots for this campaign'], 400);
        }

        // Start a database transaction
        DB::beginTransaction();
        try {
            // Decrement available slots and increment achieved quantity
            $campaign->decrement('available_slots');
            $campaign->increment('achieved_quantity');

            // Create a pending transaction for the tasker
            WalletTransaction::create([
                'user_id' => $request->user()->id,
                'type' => 'credit',
                'amount' => $campaign->reward_per_task,
                'description' => "Task completion for campaign: {$campaign->title}",
                'status' => 'pending',
                'reference' => Str::uuid(),
                'campaign_id' => $campaign->id
            ]);

            // If campaign is completed, update its status
            if ($campaign->achieved_quantity >= $campaign->target_quantity) {
                $campaign->update(['status' => 'completed']);
            }

            DB::commit();

            return response()->json([
                'message' => 'Task claimed successfully',
                'reward' => $campaign->reward_per_task,
                'task_url' => $campaign->target_url
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Error claiming task'], 500);
        }
    }

    public function submitTaskProof(Request $request, Campaign $campaign)
    {
        $request->validate([
            'proof_url' => 'required|url'
        ]);

        // Find the pending transaction for this task
        $transaction = WalletTransaction::where('user_id', $request->user()->id)
            ->where('campaign_id', $campaign->id)
            ->where('status', 'pending')
            ->first();

        if (!$transaction) {
            return response()->json(['message' => 'No pending task found for this campaign'], 404);
        }

        // Update the transaction with proof
        $transaction->update([
            'proof_url' => $request->proof_url,
            'status' => 'submitted'
        ]);

        return response()->json([
            'message' => 'Proof submitted successfully. Awaiting review.',
            'transaction' => $transaction
        ]);
    }
}

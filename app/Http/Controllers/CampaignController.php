<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Exception;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    /**
     * Create a new campaign
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'description' => 'required|string',
                'budget' => 'required|numeric|min:100',
                'target_audience' => 'required|string',
                'platform' => 'required|string',
                'duration' => 'required|integer|min:1',
            ]);

            $campaign = Campaign::create([
                ...$validated,
                'user_id' => $request->user()->id,
                'status' => 'pending'
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Campaign created successfully',
                'data' => $campaign
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to create campaign: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get campaigns for the authenticated creator
     */
    public function getCreatorCampaigns(Request $request)
    {
        try {
            $campaigns = Campaign::where('user_id', $request->user()->id)
                ->orderBy('created_at', 'desc')
                ->paginate(10);

            return response()->json([
                'status' => 'success',
                'data' => $campaigns
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to fetch campaigns: ' . $e->getMessage()
            ], 400);
        }
    }
}
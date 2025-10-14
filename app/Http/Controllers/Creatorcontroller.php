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

    /**
     * Get analytics and performance metrics for the creator
     */
    public function getAnalytics(Request $request)
    {
        $user = Auth::user();
        $currentMonth = now();
        $lastMonth = now()->subMonth();

        // Get campaigns for current and last month
        $currentMonthCampaigns = Campaign::where('user_id', $user->id)
            ->whereMonth('created_at', $currentMonth->month)
            ->whereYear('created_at', $currentMonth->year);
            
        $lastMonthCampaigns = Campaign::where('user_id', $user->id)
            ->whereMonth('created_at', $lastMonth->month)
            ->whereYear('created_at', $lastMonth->year);

        // Calculate total campaigns
        $totalCampaigns = Campaign::where('user_id', $user->id)->count();
        $lastMonthTotalCampaigns = $lastMonthCampaigns->count();
        $campaignsGrowth = $lastMonthTotalCampaigns > 0 
            ? (($totalCampaigns - $lastMonthTotalCampaigns) / $lastMonthTotalCampaigns) * 100 
            : 0;

        // Calculate new followers (assuming this is the sum of target_quantity for follower campaigns)
        $newFollowers = Campaign::where('user_id', $user->id)
            ->where('type', 'followers')
            ->where('status', 'completed')
            ->sum('target_quantity');
        $lastMonthFollowers = $lastMonthCampaigns->where('type', 'followers')
            ->where('status', 'completed')
            ->sum('target_quantity');
        $followersGrowth = $lastMonthFollowers > 0 
            ? (($newFollowers - $lastMonthFollowers) / $lastMonthFollowers) * 100 
            : 0;

        // Calculate total engagement (sum of all completed tasks)
        $totalEngagement = Campaign::where('user_id', $user->id)
            ->where('status', 'completed')
            ->sum('target_quantity');
        $lastMonthEngagement = $lastMonthCampaigns->where('status', 'completed')
            ->sum('target_quantity');
        $engagementGrowth = $lastMonthEngagement > 0 
            ? (($totalEngagement - $lastMonthEngagement) / $lastMonthEngagement) * 100 
            : 0;

        // Calculate ROI (assuming ROI is engagement/cost ratio)
        $totalCost = Campaign::where('user_id', $user->id)->sum('total_cost');
        $avgRoi = $totalCost > 0 ? ($totalEngagement / $totalCost) * 100 : 0;
        $lastMonthCost = $lastMonthCampaigns->sum('total_cost');
        $lastMonthRoi = $lastMonthCost > 0 ? ($lastMonthEngagement / $lastMonthCost) * 100 : 0;
        $roiGrowth = $lastMonthRoi > 0 ? (($avgRoi - $lastMonthRoi) / $lastMonthRoi) * 100 : 0;

        // Get performance over time (last 6 months)
        $performanceData = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $monthData = Campaign::where('user_id', $user->id)
                ->whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->get();

            $performanceData[] = [
                'month' => $date->format('M'),
                'new_followers' => $monthData->where('type', 'followers')->sum('target_quantity'),
                'engagement' => $monthData->where('status', 'completed')->sum('target_quantity'),
                'roi' => $monthData->sum('total_cost') > 0 
                    ? ($monthData->where('status', 'completed')->sum('target_quantity') / $monthData->sum('total_cost')) * 100 
                    : 0
            ];
        }

        // Get engagement breakdown by type (as percentages for pie chart)
        $engagementByType = Campaign::where('user_id', $user->id)
            ->where('status', 'completed')
            ->get()
            ->groupBy('type')
            ->map(function ($campaigns) {
                return $campaigns->sum('target_quantity');
            });
        
        $totalEngagements = $engagementByType->sum();
        $engagementBreakdown = [
            'followers' => ['label' => 'Followers', 'value' => $engagementByType->get('followers', 0), 'percentage' => $totalEngagements > 0 ? ($engagementByType->get('followers', 0) / $totalEngagements) * 100 : 0],
            'likes' => ['label' => 'Likes', 'value' => $engagementByType->get('likes', 0), 'percentage' => $totalEngagements > 0 ? ($engagementByType->get('likes', 0) / $totalEngagements) * 100 : 0],
            'comments' => ['label' => 'Comments', 'value' => $engagementByType->get('comments', 0), 'percentage' => $totalEngagements > 0 ? ($engagementByType->get('comments', 0) / $totalEngagements) * 100 : 0],
            'shares' => ['label' => 'Shares', 'value' => $engagementByType->get('shares', 0), 'percentage' => $totalEngagements > 0 ? ($engagementByType->get('shares', 0) / $totalEngagements) * 100 : 0]
        ];

        // Get platform performance (as bar chart data)
        $platformPerformance = Campaign::where('user_id', $user->id)
            ->where('status', 'completed')
            ->get()
            ->groupBy('platform')
            ->map(function ($campaigns) {
                return [
                    'total_engagement' => $campaigns->sum('target_quantity'),
                    'platform_name' => $campaigns->first()->platform
                ];
            })
            ->values();

        // Get top performing campaigns
        $topCampaigns = Campaign::where('user_id', $user->id)
            ->where('status', 'completed')
            ->get()
            ->map(function ($campaign) {
                $gained = $campaign->target_quantity;
                $spent = $campaign->total_cost;
                $roi = $spent > 0 ? ($gained / $spent) * 100 : 0;

                return [
                    'campaign' => $campaign->title,
                    'platform' => $campaign->platform,
                    'spent' => '₦' . number_format($spent, 2),
                    'gained' => number_format($gained),
                    'roi' => $roi . '%'
                ];
            })
            ->sortByDesc(function ($campaign) {
                return (float) str_replace('%', '', $campaign['roi']);
            })
            ->take(5)
            ->values();

        return response()->json([
            'overview' => [
                'total_campaigns' => [
                    'value' => $totalCampaigns,
                    'growth' => round($campaignsGrowth, 1)
                ],
                'new_followers' => [
                    'value' => $newFollowers,
                    'growth' => round($followersGrowth, 1)
                ],
                'total_engagement' => [
                    'value' => $totalEngagement,
                    'growth' => round($engagementGrowth, 1)
                ],
                'avg_roi' => [
                    'value' => round($avgRoi, 1),
                    'growth' => round($roiGrowth, 1)
                ]
            ],
            'performance_over_time' => $performanceData,
            'engagement_breakdown' => $engagementBreakdown,
            'platform_performance' => $platformPerformance,
            'top_campaigns' => $topCampaigns
        ]);
    }
}

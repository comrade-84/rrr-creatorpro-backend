<?php

namespace App\Http\Controllers;

use App\Models\PlatformPrice;
use Illuminate\Http\Request;

class PlatformPriceController extends Controller
{
    public function getAllPrices()
    {
        $prices = PlatformPrice::where('is_active', true)->get();
        return response()->json([
            'message' => 'Platform prices retrieved successfully',
            'prices' => $prices
        ]);
    }

    public function createPrice(Request $request)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        $request->validate([
            'platform' => 'required|in:tiktok,facebook,instagram,youtube,x',
            'type' => 'required|in:followers,likes,comments,views',
            'price_per_unit' => 'required|numeric|min:0.01',
        ]);

        // Check if price already exists for this platform and type
        $existingPrice = PlatformPrice::where('platform', $request->platform)
            ->where('type', $request->type)
            ->first();

        if ($existingPrice) {
            return response()->json([
                'message' => 'Price already exists for this platform and service type'
            ], 422);
        }

        $price = PlatformPrice::create([
            'platform' => $request->platform,
            'type' => $request->type,
            'price_per_unit' => $request->price_per_unit,
            'is_active' => true
        ]);

        return response()->json([
            'message' => 'Price created successfully',
            'price' => $price
        ], 201);
    }

    public function updatePrice(Request $request, PlatformPrice $platformPrice)
    {
        if ($request->user()->role !== 'admin') {
            return response()->json(['message' => 'Access denied.'], 403);
        }

        $request->validate([
            'price_per_unit' => 'required|numeric|min:0.01',
            'is_active' => 'boolean'
        ]);

        $platformPrice->update([
            'price_per_unit' => $request->price_per_unit,
            'is_active' => $request->has('is_active') ? $request->is_active : $platformPrice->is_active
        ]);

        return response()->json([
            'message' => 'Price updated successfully',
            'price' => $platformPrice
        ]);
    }
}

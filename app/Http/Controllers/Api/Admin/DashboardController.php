<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $stats = [
            'total_products' => Product::count(),
            'published_products' => Product::where('status', 'published')->count(),
            'draft_products' => Product::where('status', 'draft')->count(),
            'total_categories' => Category::count(),
            'unread_messages' => ContactMessage::where('is_read', false)->count(),
        ];

        $recentProducts = Product::with('category')->latest()->take(5)->get();
        $recentLogs = ActivityLog::with('user')->latest()->take(8)->get();

        return response()->json([
            'success' => true,
            'data' => [
                'stats' => $stats,
                'recent_products' => $recentProducts,
                'recent_activity_logs' => $recentLogs,
            ]
        ]);
    }
}

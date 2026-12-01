<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'data' => [
                'stats' => [
                    'orders_total' => Order::query()->count(),
                    'orders_new' => Order::query()->where('status', 'Créé')->count(),
                    'products_total' => Product::query()->count(),
                    'collections_total' => Collection::query()->count(),
                    'revenue_total' => Order::query()->sum('total_price'),
                ],
                'recent_orders' => Order::query()
                    ->with(['items.product:id,name'])
                    ->latest()
                    ->limit(5)
                    ->get(),
            ],
        ]);
    }
}

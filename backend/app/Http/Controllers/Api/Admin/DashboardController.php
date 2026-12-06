<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    private const LOW_STOCK_THRESHOLD = 5;

    public function __invoke(): JsonResponse
    {
        return response()->json(['data' => $this->payload()]);
    }

    public function payload(): array
    {
        $today = Carbon::today();
        $tomorrow = $today->copy()->addDay();
        $stats = DB::selectOne(<<<'SQL'
            SELECT
                (SELECT COUNT(*) FROM orders) AS orders_total,
                (SELECT COUNT(*) FROM orders WHERE status = ?) AS orders_new,
                (SELECT COUNT(*) FROM orders WHERE created_at >= ? AND created_at < ?) AS orders_today,
                (SELECT COALESCE(SUM(total_price), 0) FROM orders WHERE status = ?) AS revenue_total,
                (SELECT COUNT(*) FROM products) AS products_total,
                (SELECT COUNT(*) FROM collections) AS collections_total,
                (SELECT COUNT(*) FROM products WHERE is_active = ? AND quantity <= ?) AS products_low_stock
            SQL, ['Créé', $today, $tomorrow, 'Livré', true, self::LOW_STOCK_THRESHOLD]);

        $lowStockProducts = Product::query()
            ->leftJoin('collections', 'collections.id', '=', 'products.collection_id')
            ->where('products.is_active', true)
            ->where('products.quantity', '<=', self::LOW_STOCK_THRESHOLD)
            ->orderBy('products.quantity')
            ->orderBy('products.name')
            ->limit(8)
            ->get(['products.id', 'products.name', 'products.quantity', 'collections.name as collection_name']);

        return [
            'stats' => [
                'orders_total' => (int) $stats->orders_total,
                'orders_new' => (int) $stats->orders_new,
                'orders_today' => (int) $stats->orders_today,
                'products_total' => (int) $stats->products_total,
                'collections_total' => (int) $stats->collections_total,
                'products_low_stock' => (int) $stats->products_low_stock,
                'revenue_total' => $stats->revenue_total,
            ],
            'low_stock_products' => $lowStockProducts,
            'recent_orders' => Order::query()
                ->with(['items.product:id,name'])
                ->latest()
                ->limit(5)
                ->get(),
        ];
    }
}

<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    private const STATUSES = [
        'Créé',
        'Validation de confirmation',
        'Livré',
        'Retour',
    ];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'collection_id' => ['nullable', 'integer', 'exists:collections,id'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $orders = Order::query()
            ->with([
                'items.product:id,name,collection_id',
                'items.product.collection:id,name',
            ])
            ->when($filters['date'] ?? null, fn ($query, $date) => $query->whereDate('created_at', $date))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['product_id'] ?? null, fn ($query, $productId) => $query->whereHas(
                'items',
                fn ($items) => $items->where('product_id', $productId),
            ))
            ->when($filters['collection_id'] ?? null, fn ($query, $collectionId) => $query->whereHas(
                'items.product',
                fn ($products) => $products->where('collection_id', $collectionId),
            ))
            ->latest()
            ->paginate($filters['per_page'] ?? 15);

        return response()->json([
            'data' => [
                'items' => $orders->items(),
                'pagination' => [
                    'current_page' => $orders->currentPage(),
                    'last_page' => $orders->lastPage(),
                    'total' => $orders->total(),
                ],
                'filters' => [
                    'statuses' => self::STATUSES,
                    'products' => Product::query()->orderBy('name')->get(['id', 'name']),
                    'collections' => Collection::query()->orderBy('name')->get(['id', 'name']),
                ],
            ],
        ]);
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);

        $order->update($validated);

        return response()->json(['data' => $order->fresh()]);
    }

    public function destroy(Order $order): JsonResponse
    {
        $order->delete();

        return response()->json(['message' => 'Commande supprimée.']);
    }
}

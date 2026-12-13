<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use RuntimeException;

class OrderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'city' => ['required', 'string', 'max:80'],
            'delivery_address' => ['nullable', 'string', 'max:170'],
            'items' => ['required', 'array', 'min:1', 'max:25'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.color' => ['nullable', 'string', 'max:80'],
        ]);

        $this->recoverAbortedConnection();

        $requestedItems = collect($validated['items']);
        $products = Product::query()
            ->whereIn('id', $requestedItems->pluck('product_id'))
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        if ($products->count() !== $requestedItems->unique('product_id')->count()) {
            throw ValidationException::withMessages([
                'items' => 'Un ou plusieurs produits ne sont plus disponibles.',
            ]);
        }

        $totalCents = 0;
        $orderLines = [];

        foreach ($requestedItems as $item) {
            $product = $products->get($item['product_id']);
            $price = (string) $product->price;
            [$whole, $fraction] = array_pad(explode('.', $price, 2), 2, '0');
            $priceCents = ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
            $quantity = (int) $item['quantity'];
            $totalCents += $priceCents * $quantity;

            $orderLines[] = [
                'product' => $product,
                'quantity' => $quantity,
                'price' => $price,
                'color' => $item['color'] ?? null,
            ];
        }

        $city = trim($validated['city']);
        $address = trim($validated['delivery_address'] ?? '');
        $location = $address === '' ? $city : $city.', '.$address;

        $persistOrder = function () use ($validated, $orderLines, $totalCents, $location): Order {
            if (DB::connection()->getDriverName() === 'pgsql') {
                return $this->persistPostgresOrder($validated, $orderLines, $totalCents, $location);
            }

            return DB::transaction(function () use ($validated, $orderLines, $totalCents, $location): Order {
                $order = Order::query()->create([
                    'name' => $validated['name'],
                    'phone' => $validated['phone'],
                    'city' => $location,
                    'total_price' => intdiv($totalCents, 100).'.'.str_pad((string) ($totalCents % 100), 2, '0', STR_PAD_LEFT),
                    'status' => 'Créé',
                ]);

                foreach ($orderLines as $line) {
                    OrderItem::query()->create([
                        'order_id' => $order->id,
                        'product_id' => $line['product']->id,
                        'quantity' => $line['quantity'],
                        'price' => $line['price'],
                        'color' => $line['color'],
                    ]);
                }

                return $order;
            }, 3);
        };

        try {
            $order = $persistOrder();
        } catch (QueryException $exception) {
            $sqlState = $exception->errorInfo[0] ?? (string) $exception->getCode();
            if ($sqlState !== '25P02') {
                throw $exception;
            }

            DB::purge();
            Log::warning('Retrying order persistence on a fresh database connection.', [
                'sql_state' => $sqlState,
                'driver_code' => $exception->errorInfo[1] ?? null,
                'sql_template' => $exception->getSql(),
            ]);
            $order = $persistOrder();
        }

        $order->load('items.product');

        $message = "السلام عليكم، سجلت طلبية عند Mahta Shop 🛍️\nرقم الطلب: #{$order->id}\n\n";
        $message .= "👤 الاسم: {$order->name}\n📱 الهاتف: {$order->phone}\n📍 العنوان: {$order->city}\n\n";
        foreach ($order->items as $item) {
            $message .= "🛒 {$item->product->name} × {$item->quantity}\n";
        }
        $message .= "\n💰 المجموع: {$order->total_price} درهم\n✅ المرجو تأكيد الطلبية.";

        return response()->json([
            'data' => [
                'id' => $order->id,
                'total_price' => $order->total_price,
                'whatsapp_url' => 'https://api.whatsapp.com/send?phone=212639048453&text='.rawurlencode($message),
            ],
        ], 201);
    }

    private function persistPostgresOrder(array $validated, array $orderLines, int $totalCents, string $location): Order
    {
        $items = array_map(
            fn (array $line): array => [
                'product_id' => (int) $line['product']->getKey(),
                'quantity' => $line['quantity'],
                'price' => $line['price'],
                'color' => $line['color'],
            ],
            $orderLines,
        );

        $itemsJson = json_encode($items, JSON_THROW_ON_ERROR);
        $totalPrice = intdiv($totalCents, 100).'.'.str_pad((string) ($totalCents % 100), 2, '0', STR_PAD_LEFT);
        $row = DB::selectOne(<<<'SQL'
WITH order_record AS (
    INSERT INTO orders (name, phone, city, total_price, status, created_at, updated_at)
    VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
    RETURNING id
),
requested_items AS (
    SELECT product_id, quantity, price, color
    FROM jsonb_to_recordset(CAST(? AS jsonb)) AS item_data(
        product_id BIGINT,
        quantity INTEGER,
        price NUMERIC,
        color TEXT
    )
),
inserted_items AS (
    INSERT INTO order_items (order_id, product_id, quantity, price, color, updated_at, created_at)
    SELECT order_record.id, requested_items.product_id, requested_items.quantity,
           requested_items.price, requested_items.color, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
    FROM order_record
    CROSS JOIN requested_items
    RETURNING order_id
)
SELECT order_record.id
FROM order_record
JOIN inserted_items ON inserted_items.order_id = order_record.id
GROUP BY order_record.id
SQL, [
            $validated['name'],
            $validated['phone'],
            $location,
            $totalPrice,
            'Créé',
            $itemsJson,
        ]);

        if ($row === null) {
            throw new RuntimeException('The PostgreSQL order statement did not return an order ID.');
        }

        return Order::query()->findOrFail($row->id);
    }

    private function recoverAbortedConnection(): void
    {
        $connection = DB::connection();

        try {
            $connection->select('select 1');
        } catch (QueryException $exception) {
            $sqlState = $exception->errorInfo[0] ?? (string) $exception->getCode();
            if ($sqlState !== '25P02') {
                throw $exception;
            }

            DB::purge($connection->getName());
            Log::warning('Discarded a database connection in an aborted transaction.', [
                'sql_state' => $sqlState,
            ]);
        }
    }
}

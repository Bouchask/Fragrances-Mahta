<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'city' => 'nullable|required_without:delivery_city|string|max:255',
            'delivery_city' => 'nullable|required_without:city|string|max:80',
            'delivery_address' => 'nullable|required_with:delivery_city|string|max:170',
            'product_id' => 'nullable|exists:products,id',
            'quantity' => 'nullable|integer|min:1',
            'color' => 'nullable|string',
            'cart_data' => 'nullable|string'
        ]);

        $itemsToOrder = [];
        $totalPrice = 0;

        if ($request->filled('cart_data')) {
            $cartItems = json_decode($request->cart_data, true);
            if (is_array($cartItems)) {
                foreach ($cartItems as $item) {
                    if (isset($item['id']) && isset($item['quantity'])) {
                        $p = Product::find($item['id']);
                        if ($p) {
                            $qty = max(1, (int)$item['quantity']);
                            $itemsToOrder[] = [
                                'product' => $p,
                                'quantity' => $qty,
                                'price' => $p->price,
                                'color' => isset($item['color']) ? $item['color'] : null
                            ];
                            $totalPrice += ($p->price * $qty);
                        }
                    }
                }
            }
        }

        if (empty($itemsToOrder) && $request->product_id) {
            $p = Product::findOrFail($request->product_id);
            $qty = max(1, (int)($request->quantity ?: 1));
            $itemsToOrder[] = [
                'product' => $p,
                'quantity' => $qty,
                'price' => $p->price,
                'color' => $request->color
            ];
            $totalPrice += ($p->price * $qty);
        }

        if (empty($itemsToOrder)) {
            return redirect()->back()->withErrors(['error' => 'Aucun produit sélectionné pour la commande.']);
        }

        $deliveryCity = trim((string) $request->input('delivery_city'));
        $deliveryAddress = trim((string) $request->input('delivery_address'));
        $deliveryLocation = $deliveryCity !== ''
            ? implode(', ', array_filter([$deliveryCity, $deliveryAddress]))
            : trim((string) $request->input('city'));

        // Create Order
        $order = Order::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'city' => $deliveryLocation,
            'total_price' => $totalPrice,
            'status' => 'Créé'
        ]);

        // Create Order Items
        foreach ($itemsToOrder as $item) {
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['product']->id,
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'color' => $item['color'] ?? null
            ]);
        }

        // Build simple & strict Darija Arabic WhatsApp confirmation message
        $whatsappMsg = "السلام عليكم، يلاه درت طلبية عند Mahta Shop وبغيت نأكدها: 🌸\n\n";
        $whatsappMsg .= "👤 *الاسم:* " . $request->name . "\n";
        $whatsappMsg .= "📞 *الهاتف:* " . $request->phone . "\n";
        $whatsappMsg .= "📍 *العنوان:* " . $deliveryLocation . "\n\n";
        $whatsappMsg .= "🛍️ *الطلب:* \n";
        foreach ($itemsToOrder as $item) {
            $colorText = isset($item['color']) && $item['color'] ? " (اللون: " . $item['color'] . ")" : "";
            $whatsappMsg .= "▪️ " . $item['product']->name . $colorText . " *(x" . $item['quantity'] . ")*\n";
        }
        $whatsappMsg .= "\n💰 *المجموع:* *" . $totalPrice . " درهم* *(التوصيل مجاني)*\n\n";
        $whatsappMsg .= "المرجو تأكيد الطلبية باش ترسلوا ليا الأمانة. شكراً 🙏";

        $whatsappUrl = "https://api.whatsapp.com/send?phone=212639048453&text=" . rawurlencode($whatsappMsg);

        return redirect()->back()->with('success', 'Merci pour votre commande !')->with('whatsapp_url', $whatsappUrl);
    }
}

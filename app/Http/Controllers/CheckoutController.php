<?php

namespace App\Http\Controllers;

use App\Models\Country;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\ShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    /**
     * Show the checkout page with contact/address form and order summary.
     */
    /**
     * Show the checkout page with contact/address form and order summary.
     */
    public function index(ShippingService $shippingService)
    {
        $cart = $this->getValidCart();

        if (empty($cart)) {
            return redirect()->route('shop')->with('error', 'Your cart is empty.');
        }

        $userCountry = session('country_code', 'LK');
        $isLocal = strtolower(trim($userCountry)) === 'lk' || strtolower(trim($userCountry)) === 'sri lanka';
        $currency = session('currency', $isLocal ? 'LKR' : 'USD');
        $currencySymbol = $currency === 'USD' ? '$' : 'LKR ';

        [$subtotal, $totalItems] = $this->cartTotals($cart, $currency);

        $user = Auth::user();
        $countries = Country::where('status', true)->orderBy('name', 'asc')->get();

        $cartWeight = $this->cartTotalWeight($cart);
        $formattedCartWeight = $cartWeight >= 1000
            ? ($cartWeight % 1000 === 0 ? ($cartWeight / 1000) . ' kg' : round($cartWeight / 1000, 2) . ' kg')
            : $cartWeight . ' g';

        // Calculate initial shipping fee based on user country and currency
        $initialShippingFee = $shippingService->calculateShipping(
            $userCountry === 'LK' ? 'Sri Lanka' : $userCountry,
            $cartWeight,
            $currency,
            '',
            '',
            $subtotal
        );

        $initialTotal = $subtotal + $initialShippingFee;

        return view('checkout', [
            'cart' => $cart,
            'subtotal' => $subtotal,
            'totalItems' => $totalItems,
            'user' => $user,
            'countries' => $countries,
            'initialShippingFee' => $initialShippingFee,
            'initialTotal' => $initialTotal,
            'cartWeight' => $cartWeight,
            'formattedCartWeight' => $formattedCartWeight,
            'currency' => $currency,
            'currencySymbol' => $currencySymbol,
        ]);
    }

    /**
     * AJAX endpoint to calculate shipping fee based on country, city, postal code.
     */
    public function calculateShipping(Request $request, ShippingService $shippingService)
    {
        $cart = $this->getValidCart();
        $country = $request->input('country', 'Sri Lanka');
        $isLocal = strtolower(trim($country)) === 'sri lanka' || strtolower(trim($country)) === 'lk';

        // Determine currency: foreign country selected or session currency is USD
        $currency = session('currency', 'LKR');
        if (!$isLocal) {
            $currency = 'USD';
        }
        $symbol = $currency === 'USD' ? '$' : 'LKR ';

        [$subtotal, $totalItems] = $this->cartTotals($cart, $currency);

        $city = $request->input('city', 'Colombo');
        $postalCode = $request->input('postal_code', '00000');

        // Total weight calculated from products in cart
        $weightGrams = $this->cartTotalWeight($cart);

        $shippingFee = $shippingService->calculateShipping(
            $country,
            $weightGrams,
            $currency,
            $city,
            $postalCode,
            $subtotal
        );

        $total = $subtotal + $shippingFee;

        $maxCodLimit = (float) \App\Models\Setting::get('max_cod_order_limit', 10000.00);
        $maxCardLimit = (float) \App\Models\Setting::get('max_card_order_limit', 20000.00);

        [$subtotalLkr, ] = $this->cartTotals($cart, 'LKR');
        $shippingFeeLkr = $shippingService->calculateShipping(
            $country,
            $weightGrams,
            'LKR',
            $city,
            $postalCode,
            $subtotalLkr
        );
        $totalLkr = $subtotalLkr + $shippingFeeLkr;

        $formattedWeight = $weightGrams >= 1000
            ? ($weightGrams % 1000 === 0 ? ($weightGrams / 1000) . ' kg' : round($weightGrams / 1000, 2) . ' kg')
            : $weightGrams . ' g';

        return response()->json([
            'success' => true,
            'country' => $country,
            'currency' => $currency,
            'currency_symbol' => $symbol,
            'is_local' => $isLocal,
            'total_items' => $totalItems,
            'shipping_fee' => $shippingFee,
            'formatted_shipping_fee' => $shippingFee > 0 ? $symbol . number_format($shippingFee, 2) : 'Free',
            'subtotal' => $subtotal,
            'formatted_subtotal' => $symbol . number_format($subtotal, 2),
            'total' => $total,
            'formatted_total' => $symbol . number_format($total, 2),
            'weight_grams' => $weightGrams,
            'weight_kg' => round($weightGrams / 1000, 2),
            'formatted_weight' => $formattedWeight,
            'max_cod_limit' => $maxCodLimit,
            'max_card_limit' => $maxCardLimit,
            'cod_available' => $isLocal && \App\Models\Setting::get('enable_shipping_cod', '1') == '1' && ($maxCodLimit <= 0 || $totalLkr <= $maxCodLimit),
            'card_available' => \App\Models\Setting::get('enable_shipping_card', '1') == '1' && ($maxCardLimit <= 0 || $totalLkr <= $maxCardLimit),
        ]);
    }

    /**
     * Helper to sum up total cart weight in grams based on product weight_grams and item quantity.
     */
    private function cartTotalWeight(array $cart): int
    {
        $productIds = [];
        foreach ($cart as $key => $item) {
            $pid = $item['product_id'] ?? null;
            if (!$pid && is_string($key)) {
                $parts = explode('-', $key);
                $pid = is_numeric($parts[0]) ? (int) $parts[0] : null;
            }
            if (!$pid && is_numeric($key)) {
                $pid = (int) $key;
            }
            if ($pid) {
                $productIds[] = $pid;
            }
        }

        $products = \App\Models\Product::with('attributeValues')->whereIn('id', array_unique($productIds))->get()->keyBy('id');

        $totalWeightGrams = 0;

        foreach ($cart as $key => $item) {
            $pid = $item['product_id'] ?? null;
            if (!$pid && is_string($key)) {
                $parts = explode('-', $key);
                $pid = is_numeric($parts[0]) ? (int) $parts[0] : null;
            }
            if (!$pid && is_numeric($key)) {
                $pid = (int) $key;
            }

            $product = $pid ? $products->get($pid) : null;
            $variantId = is_array($item) ? ($item['attribute_value_id'] ?? null) : null;

            $itemWeight = null;
            if ($product && $variantId) {
                $variant = $product->attributeValues->firstWhere('id', (int) $variantId);
                if ($variant && isset($variant->pivot->weight_grams) && $variant->pivot->weight_grams !== null && (int)$variant->pivot->weight_grams > 0) {
                    $itemWeight = (int) $variant->pivot->weight_grams;
                }
            }

            if ($itemWeight === null) {
                $itemWeight = ($product && !empty($product->weight_grams)) ? (int) $product->weight_grams : 500;
            }

            $quantity = is_array($item) ? ($item['quantity'] ?? 1) : 1;
            $totalWeightGrams += ($itemWeight * $quantity);
        }

        return max(100, $totalWeightGrams);
    }

    /**
     * Validate checkout form, create the order, clear the cart, redirect to confirmation.
     */
    public function store(Request $request, ShippingService $shippingService)
    {
        $mobile = $request->routeIs('mobile.checkout');
        $customerId = Auth::id();
        if ($mobile && $request->bearerToken()) {
            $customerId = $request->user('sanctum')?->getAuthIdentifier();
            if (!$customerId) {
                return response()->json(['message' => 'Please sign in again before placing your order.'], 401);
            }
        }
        if ($mobile) {
            $request->validate([
                'attempt' => 'required|uuid',
                'billing_country' => 'required|in:Sri Lanka',
                'delivery_same_as_billing' => 'required|boolean|accepted',
                'expected_total' => 'required|numeric|min:0',
                'payment_slip' => 'prohibited',
            ]);
            $previous = session('mobile_order');
            if ($previous && $previous['attempt'] === $request->attempt) {
                return $this->mobileStatus($previous['number']);
            }
            session(['currency' => 'LKR']);
        }
        $cart = $this->getValidCart();

        if (empty($cart)) {
            if ($mobile) {
                return response()->json(['message' => 'Your cart is empty.'], 422);
            }
            return redirect()->route('shop')->with('error', 'Your cart is empty.');
        }

        if ($mobile) {
            $products = \App\Models\Product::with('attributeValues')
                ->where('status', true)->whereIn('id', array_column($cart, 'product_id'))->get()->keyBy('id');
            foreach ($cart as $item) {
                $variant = $products->get($item['product_id'])?->attributeValues
                    ->firstWhere('id', $item['attribute_value_id']);
                $price = $variant ? (float) ($variant->pivot->sale_price_lkr ?: $variant->pivot->price_lkr) : 0;
                if ($price <= 0 || $price !== (float) $item['price_lkr'] || $item['quantity'] > $variant->pivot->stock) {
                    return response()->json(['message' => 'Price or stock changed. Remove the item and add it again.'], 409);
                }
            }
        }
        $sameAsBilling = $request->boolean('delivery_same_as_billing');
        $deliveryCountry = $sameAsBilling ? $request->input('billing_country', 'Sri Lanka') : $request->input('delivery_country', 'Sri Lanka');
        $deliveryCity = $sameAsBilling ? $request->input('billing_city', '') : $request->input('delivery_city', '');
        $deliveryPostal = $sameAsBilling ? $request->input('billing_postal_code', '') : $request->input('delivery_postal_code', '');

        [$subtotal, ] = $this->cartTotals($cart, 'LKR');

        // Calculate shipping fee to get total
        $cartWeight = $this->cartTotalWeight($cart);
        $shippingFee = $shippingService->calculateShipping(
            $deliveryCountry,
            $cartWeight,
            'LKR',
            $deliveryCity,
            $deliveryPostal,
            $subtotal
        );

        $orderTotal = $subtotal + $shippingFee;
        if ($mobile && round($orderTotal, 2) !== round((float) $request->expected_total, 2)) {
            return response()->json(['message' => 'Total changed. Please review your order again.'], 409);
        }

        $enableCod = \App\Models\Setting::get('enable_shipping_cod', '1') == '1';
        $enableCard = \App\Models\Setting::get('enable_shipping_card', '1') == '1';
        $maxCodLimit = (float) \App\Models\Setting::get('max_cod_order_limit', 10000.00);
        $maxCardLimit = (float) \App\Models\Setting::get('max_card_order_limit', 20000.00);

        $allowedMethods = [];
        if ($enableCod && ($maxCodLimit <= 0 || $orderTotal <= $maxCodLimit)) {
            $allowedMethods[] = 'cash_on_delivery';
        }
        if ($enableCard && ($maxCardLimit <= 0 || $orderTotal <= $maxCardLimit)) {
            $allowedMethods[] = 'pay_online';
        }

        if (empty($allowedMethods) || !in_array($request->input('payment_method'), $allowedMethods)) {
            if ($mobile) {
                return response()->json(['message' => 'This payment method is no longer available.'], 422);
            }
            return redirect()->back()->withInput()->withErrors([
                'payment_method' => 'The selected payment method is not available for an order total of LKR ' . number_format($orderTotal, 2) . '. (Max COD limit: LKR ' . number_format($maxCodLimit, 2) . ', Max Card limit: LKR ' . number_format($maxCardLimit, 2) . ')'
            ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255'],

            'billing_address_line1' => ['required', 'string', 'max:255'],
            'billing_address_line2' => ['nullable', 'string', 'max:255'],
            'billing_city' => ['required', 'string', 'max:100'],
            'billing_state' => ['nullable', 'string', 'max:100'],
            'billing_postal_code' => ['nullable', 'string', 'max:20'],
            'billing_country' => ['required', 'string', 'max:100'],

            'delivery_same_as_billing' => ['nullable', 'boolean'],
            'delivery_address_line1' => ['required_if:delivery_same_as_billing,0', 'nullable', 'string', 'max:255'],
            'delivery_address_line2' => ['nullable', 'string', 'max:255'],
            'delivery_city' => ['required_if:delivery_same_as_billing,0', 'nullable', 'string', 'max:100'],
            'delivery_state' => ['nullable', 'string', 'max:100'],
            'delivery_postal_code' => ['nullable', 'string', 'max:20'],
            'delivery_country' => ['required_if:delivery_same_as_billing,0', 'nullable', 'string', 'max:100'],

            'payment_method' => ['required', 'string', 'in:' . implode(',', $allowedMethods)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_gift' => ['nullable', 'boolean'],
            'gift_note' => ['nullable', 'string', 'max:500'],
            'gift_hide_bill' => ['nullable', 'boolean'],
            'payment_slip' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,pdf', 'max:4096'],
        ]);

        $sameAsBilling = $request->boolean('delivery_same_as_billing');
        $deliveryCountry = $sameAsBilling ? $validated['billing_country'] : $validated['delivery_country'];
        $deliveryCity = $sameAsBilling ? $validated['billing_city'] : ($validated['delivery_city'] ?? '');
        $deliveryPostal = $sameAsBilling ? ($validated['billing_postal_code'] ?? '') : ($validated['delivery_postal_code'] ?? '');

        [$subtotal, ] = $this->cartTotals($cart);

        // Calculate dynamic package weight based on products and quantities
        $cartWeight = $this->cartTotalWeight($cart);
        $shippingFee = $shippingService->calculateShipping(
            $deliveryCountry,
            $cartWeight,
            'LKR',
            $deliveryCity,
            $deliveryPostal,
            $subtotal
        );

        $slipPath = null;
        if ($request->hasFile('payment_slip')) {
            $file = $request->file('payment_slip');
            $filename = 'slip_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('uploads/slips');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $filename);
            $slipPath = 'uploads/slips/' . $filename;
        }

        // Gift options only apply when the customer marked the order as a gift.
        $isGift = $request->boolean('is_gift');
        $validated['is_gift'] = $isGift;
        $validated['gift_note'] = $isGift ? (trim((string) ($validated['gift_note'] ?? '')) ?: null) : null;
        $validated['gift_hide_bill'] = $isGift && $request->boolean('gift_hide_bill');

        $order = DB::transaction(function () use ($validated, $sameAsBilling, $cart, $subtotal, $shippingFee, $slipPath, $customerId) {
            $order = Order::create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $customerId,
                'order_type' => 'online', // Customer placing order on frontend
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'],

                'billing_address_line1' => $validated['billing_address_line1'],
                'billing_address_line2' => $validated['billing_address_line2'] ?? null,
                'billing_city' => $validated['billing_city'],
                'billing_state' => $validated['billing_state'] ?? null,
                'billing_postal_code' => $validated['billing_postal_code'] ?? null,
                'billing_country' => $validated['billing_country'],

                'delivery_same_as_billing' => $sameAsBilling,
                'delivery_address_line1' => $sameAsBilling ? $validated['billing_address_line1'] : $validated['delivery_address_line1'],
                'delivery_address_line2' => $sameAsBilling ? ($validated['billing_address_line2'] ?? null) : ($validated['delivery_address_line2'] ?? null),
                'delivery_city' => $sameAsBilling ? $validated['billing_city'] : $validated['delivery_city'],
                'delivery_state' => $sameAsBilling ? ($validated['billing_state'] ?? null) : ($validated['delivery_state'] ?? null),
                'delivery_postal_code' => $sameAsBilling ? ($validated['billing_postal_code'] ?? null) : ($validated['delivery_postal_code'] ?? null),
                'delivery_country' => $sameAsBilling ? $validated['billing_country'] : $validated['delivery_country'],

                'notes' => $validated['notes'] ?? null,
                'is_gift' => $validated['is_gift'],
                'gift_note' => $validated['gift_note'],
                'gift_hide_bill' => $validated['gift_hide_bill'],
                'payment_method' => $validated['payment_method'],
                'payment_status' => 'pending',
                'payment_slip' => $slipPath,

                'subtotal_lkr' => $subtotal,
                'shipping_fee_lkr' => $shippingFee,
                'total_lkr' => $subtotal + $shippingFee,
                'status' => 'pending',
            ]);

            foreach ($cart as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'] ?? null,
                    'attribute_value_id' => $item['attribute_value_id'] ?? null,
                    'name' => $item['name'],
                    'variant_name' => $item['variant_name'] ?? null,
                    'image' => $item['image'] ?? null,
                    'price_lkr' => $item['price_lkr'] ?? 0,
                    'quantity' => $item['quantity'],
                    'line_total_lkr' => ($item['price_lkr'] ?? 0) * $item['quantity'],
                    'attributes' => $item['attributes'] ?? [],
                ]);
            }

            return $order;
        });

        if ($mobile) {
            session(['mobile_order' => [
                'attempt' => $request->attempt,
                'number' => $order->order_number,
                'cart' => $cart,
            ]]);
            return $this->mobileStatus($order->order_number);
        }

        if ($validated['payment_method'] === 'pay_online') {
            return redirect()->route('payments.cybersource.pay', $order->order_number);
        }

        session()->forget('cart');

        return redirect()->route('checkout.success', $order->order_number);
    }

    /**
     * Customer Payment Slip upload for bank transfer / deposit orders.
     */
    public function customerUploadSlip(Request $request, string $orderNumber)
    {
        $order = Order::where('order_number', $orderNumber)->firstOrFail();

        $request->validate([
            'payment_slip' => ['required', 'file', 'mimes:jpeg,png,jpg,webp,pdf', 'max:4096'],
        ]);

        $file = $request->file('payment_slip');
        $filename = 'slip_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
        $destinationPath = public_path('uploads/slips');
        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }
        $file->move($destinationPath, $filename);

        $order->update([
            'payment_slip' => 'uploads/slips/' . $filename,
        ]);

        return redirect()->back()->with('success', 'Your bank payment slip has been uploaded successfully! Our team will verify it shortly.');
    }

    public function mobileStatus(string $orderNumber)
    {
        $pending = session('mobile_order');
        abort_unless(($pending['number'] ?? null) === $orderNumber, 404);
        $order = Order::where('order_number', $orderNumber)->firstOrFail();
        $cod = $order->payment_method === 'cash_on_delivery';
        if (($cod || $order->payment_status === 'paid') && session('cart') === ($pending['cart'] ?? null)) {
            session()->forget(['cart', 'mobile_order.cart']);
        }

        return response()->json([
            'number' => $orderNumber,
            'status' => $cod ? 'placed' : $order->payment_status,
            'payment_path' => !$cod && $order->payment_status === 'pending'
                ? route('payments.cybersource.pay', $orderNumber, false) : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    /**
     * Order confirmation page.
     */
    public function success(string $orderNumber)
    {
        $order = Order::with('items')->where('order_number', $orderNumber)->firstOrFail();

        return view('checkout-success', compact('order'));
    }

    /**
     * Pull the session cart, dropping any expired entries.
     */
    private function getValidCart(): array
    {
        $cart = session()->get('cart', []);
        $now = now()->timestamp;

        $valid = array_filter($cart, function ($item) use ($now) {
            return !isset($item['expires_at']) || $item['expires_at'] >= $now;
        });

        if (count($valid) !== count($cart)) {
            session()->put('cart', $valid);
        }

        return $valid;
    }

    private function cartTotals(array $cart, ?string $currency = null): array
    {
        $currency = $currency ?: session('currency', 'LKR');
        $subtotal = 0.0;
        $totalItems = 0;

        foreach ($cart as $item) {
            $price = ($currency === 'USD') ? (float)($item['price_usd'] ?? 0) : (float)($item['price_lkr'] ?? 0);
            $subtotal += $price * ($item['quantity'] ?? 1);
            $totalItems += ($item['quantity'] ?? 1);
        }

        return [$subtotal, $totalItems];
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'ORD-' . now()->format('ymd') . '-' . strtoupper(Str::random(6));
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}

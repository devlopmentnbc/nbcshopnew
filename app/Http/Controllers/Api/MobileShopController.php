<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MobileShopController extends Controller
{
    public function product(string $slug)
    {
        $product = Product::with(['attributeValues', 'images'])->where('slug', $slug)->where('status', true)->firstOrFail();
        $imageUrl = fn ($path) => $path ? (str_starts_with(ltrim($path, '/'), 'uploads/') ? asset($path) : url(Storage::disk('public')->url($path))) : null;

        return response()->json(['product' => [
            'name' => $product->name,
            'description' => html_entity_decode(strip_tags($product->description ?? $product->short_description ?? '')),
            'images' => collect([$product->image])->merge($product->images->pluck('image_path'))->filter()->map($imageUrl)->values(),
            'variants' => $product->attributeValues->map(fn ($value) => [
                'id' => $value->id,
                'label' => $value->value_name ?: trim($value->value.' '.$value->metric),
                'price_lkr' => (float) ($value->pivot->sale_price_lkr ?: $value->pivot->price_lkr),
                'stock' => max(0, (int) $value->pivot->stock),
            ])->values(),
        ]]);
    }

    public function orders(Request $request)
    {
        $orders = $request->user()->orders()->latest()->paginate(20);

        return response()->json([
            'orders' => $orders->getCollection()->map(fn ($order) => $order->only(['order_number', 'status', 'total_lkr', 'created_at'])),
            'next_page' => $orders->hasMorePages() ? $orders->currentPage() + 1 : null,
        ]);
    }

    public function tracking(Request $request, string $number)
    {
        // Scope by authenticated owner; never trust a customer ID from the app.
        $order = $request->user()->orders()->where('order_number', $number)->firstOrFail();

        return response()->json(['order' => [
            ...$order->only(['order_number', 'status', 'total_lkr', 'created_at', 'citypak_tracking_number', 'citypak_status', 'citypak_dispatched_at']),
            'history' => collect($order->citypak_tracking_history ?? [])->map(fn ($event) => collect($event)->only(['status', 'reason', 'action_datetime'])->all())->values(),
        ]]);
    }
}

<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;

class ChatbotService
{
    public function respond(Request $request, array $data): array
    {
        $si = ($data['language'] ?? 'en') === 'si';
        $message = trim($data['message']);
        $action = $data['action'] ?? 'auto';
        $pick = fn ($en, $sn) => $si ? $sn : $en;
        $result = ['mode' => 'catalog', 'reply' => '', 'products' => [], 'orders' => [], 'links' => []];
        if ($action === 'auto') {
            $action = match (true) {
                (bool) preg_match('/customer care|support|contact|human|අමතන්න|සහාය/iu', $message) => 'support',
                (bool) preg_match('/^(store picks|best sellers|recommend products|නිර්දේශ)$/iu', $message) => 'recommend',
                (bool) preg_match('/order|tracking|track my|ඇණවුම|ඇණවුම්/iu', $message) => 'orders',
                (bool) preg_match('/refund|return|delivery|shipping|payment|ආපසු|බෙදාහැර|ගෙවීම්/iu', $message) => 'faq',
                (bool) preg_match('/^(hi|hello|hey|ආයුබෝවන්)[! .]*$/iu', $message) => 'help',
                default => 'search',
            };
        }
        if ($action === 'support') {
            $result['support'] = true;
            $result['reply'] = $pick('Contact NBC Customer Care or call about an online order.', 'NBC පාරිභෝගික සේවාව හෝ ඇණවුම් අංශය අමතන්න.');
        } elseif ($action === 'help') {
            $result['reply'] = $pick('I can search our catalog, show prices and recorded stock, answer store FAQs, and show your own orders. Choose an option below. AI conversation is not connected yet.', 'නිෂ්පාදන සෙවීම, මිල සහ වාර්තාගත තොග බැලීම, පොදු ප්‍රශ්න සහ ඔබගේ ඇණවුම් බැලීම සඳහා පහත විකල්ප භාවිතා කරන්න. AI සංවාදය තවම සම්බන්ධ කර නැත.');
        } elseif ($action === 'orders') {
            if (!$request->user()) {
                $result['reply'] = $pick('Please sign in to view your orders. Guest orders require help from customer support.', 'ඔබගේ ඇණවුම් බැලීමට පිවිසෙන්න. ගිණුමක් නොමැතිව කළ ඇණවුම් සඳහා පාරිභෝගික සේවාව අමතන්න.');
                $result['links'][] = ['label' => $pick('Sign in', 'පිවිසෙන්න'), 'url' => route('login')];
            } else {
                // Never match by email or trust a user ID supplied by the browser.
                $query = Order::where('user_id', $request->user()->id);
                if (!empty($data['order_number'])) {
                    $query->where('order_number', $data['order_number']);
                }
                $result['orders'] = $query->latest()->limit(5)
                    ->get(['order_number', 'status', 'citypak_status', 'updated_at'])
                    ->map(fn ($order) => [
                        'number' => $order->order_number,
                        'status' => $order->status,
                        'courier_status' => $order->citypak_status,
                        'updated_at' => $order->updated_at?->toIso8601String(),
                    ])->all();
                $result['reply'] = count($result['orders'])
                    ? $pick('Your latest recorded order statuses are below. These are saved store records, not a live courier update.', 'ඔබගේ නවතම වාර්තාගත ඇණවුම් තත්ත්ව පහත දැක්වේ. මේවා සජීවී කුරියර් යාවත්කාලීන නොවේ.')
                    : $pick('No matching orders were found for your account. Guest orders cannot be accessed here.', 'ඔබගේ ගිණුමට අදාළ ඇණවුම් හමු නොවීය. ගිණුමක් නොමැතිව කළ ඇණවුම් මෙහි බැලිය නොහැක.');
            }
        } elseif ($action === 'faq') {
            $result['support'] = true;
            $topic = $data['topic'] ?? 'general';
            if ($topic === 'general') {
                $topic = match (true) {
                    (bool) preg_match('/refund|return|ආපසු/iu', $message) => 'returns',
                    (bool) preg_match('/delivery|shipping|බෙදාහැර/iu', $message) => 'delivery',
                    (bool) preg_match('/payment|ගෙවීම්/iu', $message) => 'payment',
                    default => 'general',
                };
            }
            $answer = config("chatbot.faqs.{$topic}.".($si ? 'si' : 'en'));
            $result['reply'] = $answer ?: $pick('An approved answer for this policy has not been added yet. Please confirm delivery, returns, refunds or payment details with the store before ordering.', 'මෙම ප්‍රතිපත්තිය සඳහා අනුමත පිළිතුරක් තවම එක් කර නැත. ඇණවුම් කිරීමට පෙර බෙදාහැරීම, ආපසු භාරදීම, මුදල් ආපසු ගෙවීම හෝ ගෙවීම් පිළිබඳව වෙළඳසැලෙන් තහවුරු කරගන්න.');
            if (config('chatbot.support_email')) {
                $result['reply'] .= "\n".config('chatbot.support_email');
            }
        } else {
            if (!Product::where('status', true)->exists()) {
                $result['reply'] = $pick(
                    'The product catalog is currently unavailable here. I cannot check product prices or availability until active products have been added.',
                    'මෙහි නිෂ්පාදන නාමාවලිය දැනට ලබාගත නොහැක. සක්‍රිය නිෂ්පාදන එක් කරන තුරු මිල හෝ තොග තොරතුරු පරීක්ෂා කළ නොහැක.'
                );
                return $result;
            }
            $query = Product::where('status', true)->with(['attributeValues', 'images']);
            $compare = preg_match('/\b(compare|vs|versus|comparison)\b|සසඳ|සංසන්දන/iu', $message);
            $detail = match (true) {
                (bool) preg_match('/ingredients?|අමුද්‍රව්‍ය/iu', $message) => 'ingredients',
                (bool) preg_match('/how to use|how do i use|භාවිත/iu', $message) => 'how_to_use',
                default => 'short_description',
            };
            $previous = $data['previous'] ?? [];
            $currency = session('currency', 'LKR') === 'USD' ? 'USD' : 'LKR';
            $budget = null;
            if ($action === 'recommend') {
                // Curated store flags, not invented personalized/medical recommendations.
                $query->where(fn ($q) => $q->where('is_best_seller', true)->orWhere('is_new_arrival', true));
            } else {
                $term = $data['query'] ?? $message;
                if (preg_match('/(?:under|below|less than|අඩු)\s*(?:rs\.?|lkr|usd|\$)?\s*([\d,]+(?:\.\d+)?)/iu', $term, $m)) {
                    if (($currency === 'USD' && preg_match('/rs\.?|lkr/i', $m[0]))
                        || ($currency === 'LKR' && preg_match('/usd|\$/i', $m[0]))) {
                        $result['reply'] = $pick('Please enter your budget in ', 'කරුණාකර මෙම මුදල් ඒකකයෙන් මිල ඇතුළත් කරන්න - ').$currency;
                        return $result;
                    }
                    $budget = (float) str_replace(',', '', $m[1]);
                    $term = str_replace($m[0], '', $term);
                    $column = strtolower($currency);
                    $query->whereHas('attributeValues', fn ($q) => $q->where('attribute_values.status', true)
                        ->whereRaw("price_$column > 0 AND (CASE WHEN sale_price_$column > 0 AND sale_price_$column < price_$column THEN sale_price_$column ELSE price_$column END) < ?", [$budget]));
                }
                $term = strtr($term, ['මුහුණ සේදීමට' => 'face wash', 'ෆේස් වොෂ්' => 'face wash', 'සමේ සත්කාර' => 'skin care', 'නිෂ්පාදන' => '', 'ඇති' => '', 'අමුද්‍රව්‍ය' => '', 'භාවිතා කරන්නේ කෙසේද' => '', 'එහි' => '', 'තොග' => '', 'සසඳන්න' => '', 'මේ දෙක' => '']);
                $term = preg_replace('/\b(compare|comparison|these|both|two|them|it|its|ingredients?|use|i|to|this|those|with|and|vs|versus|first|second|one|their|there|best)\b/iu', ' ', $term);
                $aliases = ['ෂැම්පු' => 'shampoo', 'සබන්' => 'soap', 'ක්‍රීම්' => 'cream', 'තෙල්' => 'oil'];
                $term = strtr(mb_strtolower(trim($term)), $aliases);
                $term = str_replace(['%', '_', '\\', '?', '!'], ' ', $term);
                $term = str_replace(['මිල', 'කීයද', 'තියෙනවද', 'තිබේද', 'පෙන්වන්න', 'කරුණාකර'], ' ', $term);
                $term = preg_replace('/\b(show|me|find|price|prices|stock|available|availability|please|products|product|of|the|is|in|what|which|how|much|does|do|you|have|any|can|could|a|an|are|cost|costs|tell|about|your|some|recommend|recommendation|recommendations)\b/u', ' ', $term);
                $term = preg_replace('/[^\p{L}\p{N}\p{M}\s-]/u', ' ', $term);
                $term = strtr($term, ['සම රැකවරණය' => 'skin care', 'සමට සත්කාර' => 'skin care', 'skincare' => 'skin care']);
                $term = preg_replace('/\b(types?|kinds?|categories|nbc|has|offer|offers|list|for|from|at)\b|වර්ග|මොනවාද|මොනවද/u', ' ', $term);
                $words = array_slice(preg_split('/\s+/u', trim($term), -1, PREG_SPLIT_NO_EMPTY), 0, 8);
                if ($compare && preg_match('/\s+(?:and|with|vs\.?|versus|සහ)\s+/iu', $message)) {
                    $parts = preg_split('/\s+(?:and|with|vs\.?|versus|සහ)\s+/iu', $message, 2);
                    $ids = [];
                    foreach ($parts as $part) {
                        $name = trim(preg_replace('/\b(compare|please|products?)\b|සසඳන්න|[%_?]/iu', '', $part), " .");
                        $hits = $name === '' ? [] : Product::where('status', true)->where('name', 'like', "%$name%")->limit(2)->pluck('id')->all();
                        if (count($hits) === 1) $ids[] = $hits[0];
                    }
                    $query->whereIn('id', $ids);
                    $words = [];
                } elseif (!$words && $previous && $budget === null) {
                    if (preg_match('/\b(first|second)\b/i', $message, $position)) {
                        $previous = array_slice($previous, strtolower($position[1]) === 'first' ? 0 : 1, 1);
                    }
                    $query->whereIn('id', $previous);
                } elseif (!$words && $budget === null) {
                    $result['reply'] = $pick('Enter a product name, such as shampoo or soap. Use Store picks for featured products.', 'ෂැම්පු හෝ සබන් වැනි නිෂ්පාදන නමක් ඇතුළත් කරන්න. තෝරාගත් නිෂ්පාදන සඳහා වෙළඳසැලේ තේරීම් භාවිතා කරන්න.');
                    return $result;
                }
                foreach ($words as $word) {
                    $word = str_replace(['%', '_', '\\'], '', $word);
                    if ($word === '') continue;
                    $like = "%{$word}%";
                    $named = fn ($q) => $q->where('status', true)->where('name', 'like', $like);
                    $query->where(fn ($q) => $q->where('name', 'like', $like)
                        ->orWhere('sku', 'like', $like)
                        ->orWhere('short_description', 'like', $like)
                        ->orWhere('description', 'like', $like)
                        ->orWhereHas('brand', $named)
                        ->orWhereHas('category', $named)
                        ->orWhereHas('subCategory', $named)
                        ->orWhereHas('additionalCategories.category', $named)
                        ->orWhereHas('additionalCategories.subCategory', $named));
                }
            }
            $matches = $query->with('subCategory')->orderBy('name')->limit(5)->get();
            if ($compare && $matches->count() !== 2) {
                $result['reply'] = $pick('Please give two distinct catalog names, like “Compare A with B”. I need one match for each.', 'කරුණාකර වෙනස් නිෂ්පාදන නම් දෙකක් දෙන්න. උදාහරණයක් ලෙස A සහ B සසඳන්න.');
                return $result;
            }
            $result['products'] = $matches->map(function ($product) use ($currency, $detail, $budget, $pick) {
                $image = $product->image ?: $product->images->first()?->image_path;
                return [
                    'id' => $product->id, 'image' => $image ? asset($image) : null,
                    'name' => $product->name, 'url' => $product->url(),
                    'description' => mb_substr(strip_tags($product->$detail ?? ''), 0, 450)
                        ?: ($detail === 'short_description' ? '' : $pick('This information is not listed.', 'මෙම තොරතුරු සඳහන් කර නැත.')),
                    'variants' => $product->attributeValues->filter(fn ($v) => $v->status)->map(function ($v) use ($currency) {
                        $regular = (float) ($currency === 'USD' ? $v->pivot->price_usd : $v->pivot->price_lkr);
                        $sale = (float) ($currency === 'USD' ? $v->pivot->sale_price_usd : $v->pivot->sale_price_lkr);
                        $price = $sale > 0 && $sale < $regular ? $sale : $regular;
                        return ['name' => trim($v->value_name.' '.$v->metric),
                            'price' => $price > 0 ? $currency.' '.number_format($price, 2) : null,
                            'available' => (int) $v->pivot->stock > 0, 'amount' => $price];
                    })->filter(fn ($v) => $budget === null || ($v['amount'] > 0 && $v['amount'] < $budget))->values()->all(),
                ];
            })->all();
            $result['reply'] = count($result['products'])
                ? $pick('Here are matching catalog products. Prices are per variant; stock is recorded availability, not a reservation.', 'නාමාවලියෙන් හමු වූ නිෂ්පාදන පහත දැක්වේ. මිල එක් එක් ප්‍රභේදයට අදාළය. තොග තොරතුරු වෙන්කරවා ගැනීමක් නොවේ.')
                : $pick('No matching active products found. Try a shorter product name or its English name. Store picks shows products selected by the store.', 'ගැළපෙන නිෂ්පාදන හමු නොවීය. කෙටි නමක් හෝ ඉංග්‍රීසි නමක් භාවිතා කරන්න. වෙළඳසැලේ තේරීම් මගින් තෝරාගත් නිෂ්පාදන පෙන්වයි.');
            $types = $matches->pluck('subCategory')->filter(fn ($type) => $type?->status)->pluck('name')->unique();
            if ($compare) {
                $result['comparison'] = true;
                $result['reply'] = $pick('Compare the listed sizes, prices and stock below.', 'ප්‍රමාණ, මිල සහ තොග පහතින් සසඳන්න.');
            }
            if ($types->isNotEmpty() && preg_match('/\b(types?|kinds?|categories)\b|වර්ග/iu', $message)) {
                $result['reply'] = $pick('Product types in these results: ', 'මෙම ප්‍රතිඵලවල නිෂ්පාදන වර්ග: ').$types->implode(', ');
            }
        }
        return $result;
    }
}

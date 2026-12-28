<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscription;
use Illuminate\Http\Request;

class NewsletterSubscriptionController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validateWithBag('newsletter', [
            'email' => ['required', 'string', 'max:255', 'email'],
        ]);

        $message = NewsletterSubscription::subscribe($data['email'])->confirmationMessage();

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->withFragment('newsletter')->with('newsletter_message', $message);
    }

    public function index(Request $request)
    {
        $search = trim($request->string('search'));
        $subscriptions = NewsletterSubscription::query()
            ->when($search !== '', fn ($query) => $query->where('email', 'like', "%{$search}%"))
            ->latest()->orderByDesc('id')->paginate(25)->withQueryString();

        return view('admin.newsletter.index', compact('subscriptions', 'search'));
    }
}

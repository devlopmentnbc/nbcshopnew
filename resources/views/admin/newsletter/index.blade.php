@extends('admin.layouts.app')

@section('title', 'Newsletter Subscribers - Admin NBC IT')

@section('content')
<main class="px-4 py-6 lg:px-6 min-h-[calc(100vh-140px)]">
    <h1 class="text-[24px] font-semibold text-ink-900">Newsletter Subscribers</h1>
    <p class="mt-1 mb-6 text-[14px] text-ink-500">
        {{ number_format($subscriptions->total()) }} {{ Str::plural('subscriber', $subscriptions->total()) }}
        {{ $search !== '' ? 'matching your search' : 'in total' }}
    </p>
    <div class="rounded-card border border-surface-line bg-surface-card p-6 shadow-card">
        <form method="GET" action="{{ route('admin.newsletter.index') }}" class="mb-6 flex flex-wrap items-center gap-2">
            <input type="search" name="search" value="{{ $search }}" placeholder="Search by email" aria-label="Search by email"
                class="h-10 w-full max-w-xs rounded-base border border-surface-line bg-surface-body px-3 text-[14px] text-ink-700">
            <button class="h-10 rounded-base bg-brand-600 px-4 text-[14px] font-semibold text-white hover:bg-brand-700">Search</button>
            @if ($search !== '')
                <a href="{{ route('admin.newsletter.index') }}" class="px-3 text-brand-600">Clear</a>
            @endif
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-[14px] text-ink-700">
                <thead class="bg-surface-muted">
                    <tr>
                        <th scope="col" class="px-4 py-3">Email address</th>
                        <th scope="col" class="px-4 py-3">Subscribed on</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($subscriptions as $subscription)
                        <tr class="border-b border-surface-line">
                            <td class="px-4 py-3">{{ $subscription->email }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $subscription->created_at?->format('d M Y, g:i A') ?? 'Unknown' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-6 text-center text-ink-500">{{ $search !== '' ? 'No matching subscribers.' : 'No subscribers yet.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-6">{{ $subscriptions->links() }}</div>
    </div>
</main>
@endsection

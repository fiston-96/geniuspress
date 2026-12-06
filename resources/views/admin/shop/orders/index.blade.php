@extends('layouts.admin')
@section('title', __('Commandes en ligne'))
@section('content')
    @include('admin.shop.partials.sales-tabs')
    @php($labels = \App\Commerce\Models\Order::statusLabels())
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight text-night">{{ __('Commandes en ligne') }}</h1>
        @can('shop.manage')
            <a href="{{ route('admin.shop.online') }}" class="inline-flex items-center gap-2 rounded-lg border border-line bg-white px-4 py-2 text-sm font-medium text-night hover:bg-paper"><x-icon name="settings-2" class="h-4 w-4" />{{ __('Vente en ligne') }}</a>
        @endcan
    </div>

    <form method="GET" class="mt-6 flex flex-wrap items-center gap-3">
        <div class="flex flex-wrap gap-1 rounded-lg border border-line bg-white p-1 text-sm">
            <a href="{{ route('admin.shop.orders.index', array_filter(['q' => request('q')])) }}" @class(['rounded-md px-3 py-1.5', 'bg-night text-white' => ! $status, 'text-slate-600 hover:text-night' => $status])>{{ __('En cours') }}</a>
            @foreach ($labels as $key => $label)
                <a href="{{ route('admin.shop.orders.index', array_filter(['statut' => $key, 'q' => request('q')])) }}" @class(['rounded-md px-3 py-1.5', 'bg-night text-white' => $status === $key, 'text-slate-600 hover:text-night' => $status !== $key])>{{ $label }} <span class="text-xs opacity-70">{{ $counts[$key] ?? 0 }}</span></a>
            @endforeach
        </div>
        @if ($status)<input type="hidden" name="statut" value="{{ $status }}">@endif
        <div class="relative w-full sm:w-72">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Numéro, nom, téléphone') }}" aria-label="{{ __('Rechercher') }}" class="w-full rounded-lg border border-line py-2 pl-9 pr-3 text-sm">
        </div>
    </form>

    <div class="mt-4 overflow-x-auto rounded-2xl border border-line bg-white">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ __('Numéro') }}</th><th class="px-4 py-3">{{ __('Date') }}</th><th class="px-4 py-3">{{ __('Client') }}</th>
                    <th class="px-4 py-3">{{ __('Livraison') }}</th><th class="px-4 py-3">{{ __('État') }}</th><th class="px-4 py-3 text-right">{{ __('Total') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($orders as $order)
                    <tr class="hover:bg-paper/60">
                        <td class="px-4 py-3"><a href="{{ route('admin.shop.orders.show', $order) }}" class="font-medium text-night hover:underline">{{ $order->number }}</a></td>
                        <td class="px-4 py-3 text-slate-600">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $order->name }}<span class="block text-xs text-slate-500">{{ $order->phone ?: $order->email }}</span></td>
                        <td class="px-4 py-3 text-slate-600">{{ $order->delivery === 'pickup' ? __('Retrait : :place', ['place' => $order->delivery_method]) : $order->delivery_method }}</td>
                        <td class="px-4 py-3">
                            @include('admin.shop.partials.order-state', ['order' => $order])
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ \App\Commerce\Money::format($order->total, $order->currency) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">{{ __('Aucune commande pour l’instant.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
@endsection

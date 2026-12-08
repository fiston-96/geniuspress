@extends('platform.layouts.console')
@section('title', __('Commandes'))
@section('content')
    <x-console.header :title="__('Commandes')" icon="receipt" :eyebrow="__('Pilotage')" :subtitle="__('Toutes les commandes des clients, payées ou non, et la livraison de ce qu’elles contiennent.')" />
    <form class="flex gap-2">
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm" onchange="this.form.submit()" aria-label="{{ __('État') }}">
            <option value="">{{ __('Tous les états') }}</option>
            <option value="review" @selected($status === 'review')>{{ __('À traiter') }}</option>
            @foreach (\App\Platform\Http\Controllers\Admin\OrderController::STATUSES as $s)
                <option value="{{ $s }}" @selected($status === $s)>{{ \App\Platform\Labels::order($s) }}</option>
            @endforeach
        </select>
    </form>
    @include('platform.admin.orders._table', ['orders' => $orders])
    <div class="mt-4">{{ $orders->links() }}</div>
@endsection

@extends('layouts.admin')
@section('title', __('Nouveau transfert'))
@section('content')
    <a href="{{ route('admin.shop.transfers.index') }}" class="text-sm text-slate-500 hover:text-night">← {{ __('Transferts') }}</a>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight text-night">{{ __('Nouveau transfert') }}</h1>
    @include('admin.shop.partials.errors')
    @php($forced = \App\Commerce\Commerce::locationOf(auth()->user()))
    <form method="POST" action="{{ route('admin.shop.transfers.store') }}" class="mt-6 space-y-6">
        @csrf
        <section class="grid gap-4 rounded-2xl border border-line bg-white p-6 sm:grid-cols-2">
            <label class="block text-sm font-medium text-night">{{ __('Depuis') }}
                <select name="from_location_id" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    @foreach ($locations as $location)
                        @if (! $forced || $forced === $location->id)<option value="{{ $location->id }}" @selected((int) old('from_location_id') === $location->id)>{{ $location->name }}</option>@endif
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-night">{{ __('Vers') }}
                <select name="to_location_id" required class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
                    @foreach ($locations as $location)<option value="{{ $location->id }}" @selected((int) old('to_location_id', $locations->skip(1)->first()?->id) === $location->id)>{{ $location->name }}</option>@endforeach
                </select>
            </label>
            <label class="block text-sm font-medium text-night sm:col-span-2">{{ __('Note') }}
                <input name="note" value="{{ old('note') }}" maxlength="1000" class="mt-1 block w-full rounded-lg border border-line px-3 py-2 text-sm font-normal">
            </label>
        </section>
        @include('admin.shop.partials.lines', ['mode' => 'transfer', 'lines' => [], 'locationField' => 'from_location_id'])
        <div class="flex flex-wrap gap-3">
            <button name="confirm" value="1" class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">{{ __('Valider le transfert') }}</button>
            <button class="rounded-lg border border-line bg-white px-5 py-2.5 text-sm font-medium text-night hover:bg-paper">{{ __('Enregistrer en brouillon') }}</button>
        </div>
    </form>
@endsection

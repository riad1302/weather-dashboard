@extends('layouts.app')

@section('title', $report ? $report->location->label().' — Weather' : 'Weather Dashboard')

@section('content')
    <header class="text-center mb-8">
        <h1 class="text-3xl sm:text-4xl font-semibold tracking-tight">Weather Dashboard</h1>
        <p class="mt-2 text-slate-300">Search any city for current conditions and a multi-day forecast.</p>
    </header>

    <form action="{{ route('weather.search') }}" method="GET" class="max-w-xl mx-auto">
        <div class="flex gap-2">
            <input
                type="text"
                name="city"
                value="{{ $city ?? '' }}"
                placeholder="e.g. Nairobi, Tokyo, London"
                autofocus
                autocomplete="off"
                class="flex-1 rounded-xl bg-white/10 border border-white/20 px-4 py-3 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-400"
            >
            <button
                type="submit"
                class="rounded-xl bg-sky-500 hover:bg-sky-400 px-5 py-3 font-medium transition-colors"
            >
                Search
            </button>
        </div>
        @error('city')
            <p class="mt-3 text-sm text-rose-300">{{ $message }}</p>
        @enderror
    </form>

    @if ($report)
        @include('weather.partials.report', ['report' => $report])
    @endif
@endsection

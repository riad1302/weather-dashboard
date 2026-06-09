@php
    /** @var \App\DTOs\WeatherReport $report */
    $current = $report->current;
@endphp

<section class="mt-10">
    {{-- Current conditions --}}
    <div class="rounded-2xl bg-white/10 border border-white/15 p-6 sm:p-8 shadow-xl backdrop-blur">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold">{{ $report->location->label() }}</h2>
                @if ($current->condition)
                    <p class="text-slate-300 mt-1">{{ $current->condition }}</p>
                @endif
                @if ($current->observedAt)
                    <p class="text-xs text-slate-400 mt-1">Observed {{ $current->observedAt }}</p>
                @endif
            </div>
            <div class="text-right">
                <div class="text-5xl font-bold leading-none">
                    {{ round($current->temperature) }}<span class="text-2xl align-top">{{ $current->temperatureUnit() }}</span>
                </div>
                @if (! is_null($current->feelsLike))
                    <p class="text-sm text-slate-300 mt-1">Feels like {{ round($current->feelsLike) }}{{ $current->temperatureUnit() }}</p>
                @endif
            </div>
        </div>

        <dl class="grid grid-cols-3 gap-4 mt-6 text-center">
            <div class="rounded-xl bg-white/5 py-3">
                <dt class="text-xs uppercase tracking-wide text-slate-400">Humidity</dt>
                <dd class="text-lg font-semibold mt-1">{{ $current->humidity }}%</dd>
            </div>
            <div class="rounded-xl bg-white/5 py-3">
                <dt class="text-xs uppercase tracking-wide text-slate-400">Wind</dt>
                <dd class="text-lg font-semibold mt-1">{{ round($current->windSpeed) }} {{ $current->windUnit() }}</dd>
            </div>
            <div class="rounded-xl bg-white/5 py-3">
                <dt class="text-xs uppercase tracking-wide text-slate-400">Precip</dt>
                <dd class="text-lg font-semibold mt-1">{{ $current->precipitation }} mm</dd>
            </div>
        </dl>

        @if ($report->summary)
            <p class="mt-6 rounded-xl bg-sky-500/10 border border-sky-400/20 p-4 text-sm text-sky-100">
                <span class="font-semibold">AI summary:</span> {{ $report->summary }}
            </p>
        @endif
    </div>

    {{-- Forecast --}}
    @if (! empty($report->forecast))
        <h3 class="mt-8 mb-3 text-lg font-semibold">Forecast</h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3">
            @foreach ($report->forecast as $day)
                <div class="rounded-xl bg-white/10 border border-white/10 p-3 text-center">
                    <p class="text-xs text-slate-300">
                        {{ \Illuminate\Support\Carbon::parse($day->date)->isoFormat('ddd D MMM') }}
                    </p>
                    @if ($day->condition)
                        <p class="text-[11px] text-slate-400 mt-1 truncate" title="{{ $day->condition }}">{{ $day->condition }}</p>
                    @endif
                    <p class="mt-2 font-semibold">{{ round($day->temperatureMax) }}{{ $day->temperatureUnit() }}</p>
                    <p class="text-sm text-slate-400">{{ round($day->temperatureMin) }}{{ $day->temperatureUnit() }}</p>
                    <p class="text-[11px] text-sky-300 mt-1">{{ $day->precipitation }} mm</p>
                </div>
            @endforeach
        </div>
    @endif
</section>

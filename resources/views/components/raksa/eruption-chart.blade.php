{{-- Batang = satu letusan pada waktunya. Letusan tanpa tinggi abu digambar sebagai titik kosong di dasar. --}}
@props(['eruptions'])
@php
    $end = now();
    $start = $end->copy()->subDays(3);
    $max = max(1000, (int) ceil((float) $eruptions->max('ash_height_m') / 500) * 500);
    $x = fn (string $time): float => round(44 + (\Carbon\Carbon::parse($time)->timestamp - $start->timestamp) / ($end->timestamp - $start->timestamp) * 590, 1);
    $y = fn (float $metres): float => round(170 - $metres / $max * 145, 1);
    $days = collect(range(0, 2))->map(fn (int $i) => $end->copy()->timezone('Asia/Jakarta')->startOfDay()->subDays($i));
@endphp
<svg viewBox="0 0 640 200" class="eruption-chart" role="img" aria-label="Grafik {{ $eruptions->count() }} letusan, abu tertinggi {{ number_format((float) $eruptions->max('ash_height_m'), 0, ',', '.') }} meter di atas puncak">
    @foreach ([0, $max / 2, $max] as $mark)
    <line x1="44" x2="634" y1="{{ $y($mark) }}" y2="{{ $y($mark) }}" class="chart-grid" />
    <text x="38" y="{{ $y($mark) + 4 }}" text-anchor="end">{{ number_format($mark, 0, ',', '.') }}</text>
    @endforeach
    @foreach ($days as $day)
    <line x1="{{ $x($day->toIso8601String()) }}" x2="{{ $x($day->toIso8601String()) }}" y1="20" y2="176" class="chart-day" />
    @if ($x($day->toIso8601String()) < 590)<text x="{{ $x($day->toIso8601String()) + 4 }}" y="194">{{ $day->locale('id')->isoFormat('D MMM') }}</text>@endif
    @endforeach
    @foreach ($eruptions as $eruption)
        @if ($eruption['ash_height_m'] > 0)
        <line x1="{{ $x($eruption['published_at']) }}" x2="{{ $x($eruption['published_at']) }}" y1="170" y2="{{ $y($eruption['ash_height_m']) }}" class="chart-bar"><title>{{ $eruption['published_local'] }}: {{ number_format($eruption['ash_height_m'], 0, ',', '.') }} m</title></line>
        @else
        <circle cx="{{ $x($eruption['published_at']) }}" cy="170" r="4" class="chart-none"><title>{{ $eruption['published_local'] }}: tinggi abu tidak teramati</title></circle>
        @endif
    @endforeach
</svg>
<p class="raksa-source-label">Meter di atas puncak. Titik kosong: abu tidak teramati. Garis tegak: pukul 00.00 WIB.</p>

@props([
    'series' => [],
    'title' => 'Grafik perkembangan gaya hidup',
    'emptyTitle' => 'Belum ada data checklist',
    'emptyMessage' => 'Grafik akan muncul setelah checklist gaya hidup diisi.',
])

@php
    $points = array_values($series);
    $count = count($points);
    $hasData = collect($points)->contains(fn (array $day) => $day['has_data']);

    $width = 640;
    $height = 250;
    $padLeft = 44;
    $padRight = 16;
    $padTop = 18;
    $padBottom = 38;
    $plotWidth = $width - $padLeft - $padRight;
    $plotHeight = $height - $padTop - $padBottom;
    $baseY = $padTop + $plotHeight;

    $coords = [];
    foreach ($points as $index => $day) {
        $x = $count > 1
            ? $padLeft + ($index * $plotWidth / ($count - 1))
            : $padLeft + $plotWidth / 2;
        $percent = max(0, min(100, $day['percent']));
        $y = $padTop + $plotHeight * (1 - $percent / 100);

        $coords[] = [
            'x' => round($x, 2),
            'y' => round($y, 2),
            'day' => $day,
        ];
    }

    $polyline = implode(' ', array_map(fn (array $coord) => $coord['x'].','.$coord['y'], $coords));
    $areaPath = $count > 0
        ? 'M '.$coords[0]['x'].' '.$baseY.' '.implode(' ', array_map(fn (array $coord) => 'L '.$coord['x'].' '.$coord['y'], $coords)).' L '.$coords[$count - 1]['x'].' '.$baseY.' Z'
        : '';

    $gridTicks = [0, 25, 50, 75, 100];
    $labelStep = max(1, (int) ceil($count / 7));
    $gradientId = 'lifestyle-area-'.uniqid();
@endphp

@if (! $hasData || $count === 0)
    <x-empty-state icon="chart-bar" :title="$emptyTitle" :message="$emptyMessage" />
@else
    <div class="w-full">
        <svg viewBox="0 0 {{ $width }} {{ $height }}" class="h-auto w-full" role="img" aria-label="{{ $title }}">
            <defs>
                <linearGradient id="{{ $gradientId }}" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#0ea5e9" stop-opacity="0.25" />
                    <stop offset="100%" stop-color="#0ea5e9" stop-opacity="0.02" />
                </linearGradient>
            </defs>

            @foreach ($gridTicks as $tick)
                @php
                    $tickY = $padTop + $plotHeight * (1 - $tick / 100);
                @endphp
                <line x1="{{ $padLeft }}" y1="{{ $tickY }}" x2="{{ $width - $padRight }}" y2="{{ $tickY }}"
                      stroke="#e2e8f0" stroke-width="1" @if ($tick > 0) stroke-dasharray="3 4" @endif />
                <text x="{{ $padLeft - 8 }}" y="{{ $tickY + 3.5 }}" text-anchor="end" font-size="10" fill="#94a3b8">{{ $tick }}%</text>
            @endforeach

            <path d="{{ $areaPath }}" fill="url(#{{ $gradientId }})" />
            <polyline points="{{ $polyline }}" fill="none" stroke="#0ea5e9" stroke-width="3"
                      stroke-linecap="round" stroke-linejoin="round" />

            @foreach ($coords as $coord)
                @php
                    $day = $coord['day'];
                    $dotColor = ! $day['has_data']
                        ? '#cbd5e1'
                        : ($day['percent'] >= 80 ? '#10b981' : ($day['percent'] >= 50 ? '#0ea5e9' : '#f59e0b'));
                @endphp
                <circle cx="{{ $coord['x'] }}" cy="{{ $coord['y'] }}" r="4.5"
                        fill="{{ $dotColor }}" stroke="#ffffff" stroke-width="2">
                    <title>
                        @if ($day['has_data'])
                            {{ $day['full_label'] }}: {{ $day['done'] }}/{{ $day['total'] }} kegiatan selesai ({{ $day['percent'] }}%)
                        @else
                            {{ $day['full_label'] }}: belum ada data
                        @endif
                    </title>
                </circle>
            @endforeach

            @foreach ($coords as $index => $coord)
                @if ($index % $labelStep === 0 || $index === $count - 1)
                    <text x="{{ $coord['x'] }}" y="{{ $height - 14 }}" text-anchor="middle" font-size="10" fill="#64748b">{{ $coord['day']['label'] }}</text>
                @endif
            @endforeach
        </svg>

        <details class="mt-3 rounded-xl border border-slate-200 bg-slate-50/60">
            <summary class="cursor-pointer px-4 py-2.5 text-xs font-bold text-slate-600">Lihat rincian angka</summary>
            <div class="overflow-x-auto border-t border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-white text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-2 font-bold">Tanggal</th>
                            <th scope="col" class="px-4 py-2 font-bold">Selesai</th>
                            <th scope="col" class="px-4 py-2 font-bold">Persentase</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($points as $day)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-2 font-semibold text-slate-700">{{ $day['date']->translatedFormat('d M Y') }}</td>
                                <td class="whitespace-nowrap px-4 py-2 text-slate-600">
                                    @if ($day['has_data'])
                                        {{ $day['done'] }}/{{ $day['total'] }}
                                    @else
                                        Belum ada data
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-2 font-bold {{ $day['percent'] >= 80 ? 'text-emerald-600' : ($day['percent'] >= 50 ? 'text-sky-600' : 'text-amber-600') }}">
                                    @if ($day['has_data'])
                                        {{ $day['percent'] }}%
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    </div>
@endif

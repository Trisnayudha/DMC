{{--
    Trend of the selected page (or the whole website): this period vs the previous one, daily chart,
    busiest hours & days (heatmap) and traffic sources. Data: $trend from WebsiteAnalyticsReportBuilder::trend().
--}}
@php
    $dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    $dayShort = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    $heatmapOrder = [1, 2, 3, 4, 5, 6, 0]; // Monday first
    $fmtDate = function ($date) {
        return \Carbon\Carbon::parse($date)->format('j M Y');
    };
    $fmtHour = function ($hour) {
        return sprintf('%02d:00–%02d:00', $hour, ($hour + 1) % 24);
    };
    $fmtDuration = function ($seconds) {
        if ($seconds === null) {
            return '-';
        }
        $seconds = (int) round($seconds);
        return $seconds >= 60 ? floor($seconds / 60) . 'm ' . ($seconds % 60) . 's' : $seconds . 's';
    };
    $trendLength = count($trend['chart']['labels']);
    $dayWord = $trendLength === 1 ? 'day' : 'days';
    $curLabel = $isCustom ? $periodLabel : 'last ' . $days . ' days';
    $prevLabel = 'previous ' . $trendLength . ' ' . $dayWord;
    $channelMax = max(1, collect($trend['channels'])->max('views') ?? 1);
    $trendTiles = [
        ['label' => 'Page views', 'cur' => $num($trend['views']['current']), 'prev' => $num($trend['views']['previous']), 'change' => $trend['views']['change']],
        ['label' => 'Visitors', 'cur' => $num($trend['users']['current']), 'prev' => $num($trend['users']['previous']), 'change' => $trend['users']['change']],
        ['label' => 'Views per day (avg)', 'cur' => number_format($trend['avg_daily_views']['current'], 1), 'prev' => number_format($trend['avg_daily_views']['previous'], 1), 'change' => $trend['views']['change']],
        ['label' => 'Time on page per visitor', 'cur' => $fmtDuration($trend['avg_time']['current']), 'prev' => $fmtDuration($trend['avg_time']['previous']), 'change' => $trend['avg_time']['change']],
    ];
@endphp

<div class="ga-trend-head">
    <h3>{{ $selectedPage ? 'Trend for this page' : 'Website trend' }}</h3>
    <span class="ga-card-header-sub">
        @if ($isCustom)
            {{ $fmtDate($trend['periods']['current'][0]) }} &ndash; {{ $fmtDate($trend['periods']['current'][1]) }}
            ({{ $trendLength }} {{ $dayWord }})
        @else
            last {{ $days }} full days ({{ $fmtDate($trend['periods']['current'][0]) }} &ndash; {{ $fmtDate($trend['periods']['current'][1]) }})
        @endif
        compared with the {{ $trendLength }} {{ $dayWord }} before ({{ $fmtDate($trend['periods']['previous'][0]) }} &ndash; {{ $fmtDate($trend['periods']['previous'][1]) }}).
        @if (!$isCustom)
            Today is left out because it is not over yet.
        @elseif ($trend['periods']['current'][1] === $today)
            Your range includes today, which is not over yet, so the numbers will still grow.
        @endif
    </span>
</div>

{{-- ===== PERIOD COMPARISON ===== --}}
<div class="row">
    @foreach ($trendTiles as $tile)
        <div class="col-lg-3 col-md-6">
            <div class="ga-card ga-stat-tile">
                <div class="ga-stat-label">{{ $tile['label'] }}</div>
                <div class="ga-stat-value ga-stat-value--md">{{ $tile['cur'] }}</div>
                <div class="ga-stat-sub">
                    @if ($tile['change'] === null)
                        <span class="ga-change">no earlier data</span>
                    @elseif ($tile['change'] > 0)
                        <span class="ga-change ga-change--up"><i class="fas fa-arrow-up"></i> {{ $pct($tile['change']) }}</span>
                    @elseif ($tile['change'] < 0)
                        <span class="ga-change ga-change--down"><i class="fas fa-arrow-down"></i> {{ $pct(abs($tile['change'])) }}</span>
                    @else
                        <span class="ga-change">no change</span>
                    @endif
                    vs {{ $tile['prev'] }} in the {{ $prevLabel }}
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row">
    {{-- ===== DAILY CHART ===== --}}
    <div class="col-lg-8 col-md-12">
        <div class="ga-card">
            <div class="ga-card-header">
                <h4>Page views per day</h4>
                <span class="ga-card-header-sub">
                    <span class="ga-legend-swatch"></span> {{ $curLabel }}
                    <span class="ga-legend-swatch ga-legend-swatch--prev"></span> {{ $prevLabel }}
                </span>
            </div>
            <div class="ga-card-body">
                <div class="ga-chart-box"><canvas id="chart-ga-trend"></canvas></div>
            </div>
        </div>
    </div>

    {{-- ===== PEAK TIMES ===== --}}
    <div class="col-lg-4 col-md-12">
        <div class="ga-card">
            <div class="ga-card-header">
                <h4>When people visit</h4>
                <span class="ga-card-header-sub">{{ $curLabel }}</span>
            </div>
            <div class="ga-card-body">
                @if (empty($trend['top_hours']))
                    <div class="ga-empty">No visits in this period.</div>
                @else
                    <div class="ga-peak">
                        <div class="ga-peak-label">Busiest hour</div>
                        <div class="ga-peak-value">{{ $fmtHour($trend['top_hours'][0]['hour']) }}</div>
                        <div class="ga-stat-sub">{{ $pct($trend['top_hours'][0]['share']) }} of views happen in this hour</div>
                    </div>

                    @if (count($trend['top_hours']) > 1)
                        <div class="ga-peak-list">
                            @foreach (array_slice($trend['top_hours'], 1) as $i => $h)
                                <div><span>#{{ $i + 2 }} {{ $fmtHour($h['hour']) }}</span><strong>{{ $pct($h['share']) }}</strong></div>
                            @endforeach
                        </div>
                    @endif

                    <div class="ga-peak">
                        <div class="ga-peak-label">Busiest day of the week</div>
                        <div class="ga-peak-value">{{ $dayNames[$trend['peak_day']['day']] }}</div>
                        <div class="ga-stat-sub">{{ $pct($trend['peak_day']['share']) }} of views</div>
                    </div>

                    @if ($trend['peak_slot'])
                        <div class="ga-peak">
                            <div class="ga-peak-label">Busiest time slot</div>
                            <div class="ga-peak-value ga-peak-value--sm">
                                {{ $dayNames[$trend['peak_slot']['day']] }}, {{ $fmtHour($trend['peak_slot']['hour']) }}
                            </div>
                            <div class="ga-stat-sub">{{ $num($trend['peak_slot']['views']) }} views in total</div>
                        </div>
                    @endif

                    @if ($trend['best_day'])
                        <div class="ga-peak">
                            <div class="ga-peak-label">Best single day</div>
                            <div class="ga-peak-value ga-peak-value--sm">{{ $fmtDate($trend['best_day']['date']) }}</div>
                            <div class="ga-stat-sub">{{ $num($trend['best_day']['views']) }} views</div>
                        </div>
                    @endif

                    <p class="ga-hint ga-hint--foot">Hours follow the time zone set in the GA property.</p>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row">
    {{-- ===== HEATMAP ===== --}}
    <div class="col-lg-8 col-md-12">
        <div class="ga-card">
            <div class="ga-card-header">
                <h4>Views by day and hour</h4>
                <span class="ga-card-header-sub">{{ $curLabel }} &middot; darker = more views</span>
            </div>
            <div class="ga-card-body">
                <div class="ga-heatmap-wrap">
                    <table class="ga-heatmap">
                        <thead>
                            <tr>
                                <th></th>
                                @for ($h = 0; $h < 24; $h++)
                                    <th>{{ $h % 3 === 0 ? sprintf('%02d', $h) : '' }}</th>
                                @endfor
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($heatmapOrder as $dow)
                                <tr>
                                    <th>{{ $dayShort[$dow] }}</th>
                                    @for ($h = 0; $h < 24; $h++)
                                        @php
                                            $v = $trend['heatmap'][$dow][$h];
                                            $alpha = $v > 0 ? 0.08 + 0.92 * ($v / $trend['heatmap_max']) : 0;
                                        @endphp
                                        <td title="{{ $dayNames[$dow] }} {{ $fmtHour($h) }}: {{ $num($v) }} views"
                                            style="background: {{ $v > 0 ? 'rgba(42, 120, 214, ' . round($alpha, 3) . ')' : '#f5f5f2' }}"></td>
                                    @endfor
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== TRAFFIC SOURCES ===== --}}
    <div class="col-lg-4 col-md-12">
        <div class="ga-card">
            <div class="ga-card-header">
                <h4>Where visitors come from</h4>
                <span class="ga-card-header-sub">share of views</span>
            </div>
            <div class="ga-card-body ga-bar-list">
                @forelse ($trend['channels'] as $c)
                    <div class="ga-bar-row" title="{{ $num($c['views']) }} views · {{ $num($c['users']) }} visitors">
                        <div class="ga-bar-fill" style="width: {{ round($c['views'] / $channelMax * 100) }}%"></div>
                        <div class="ga-bar-content">
                            <span class="ga-bar-label">{{ $isNotSet($c['channel']) || $c['channel'] === 'Unassigned' ? 'Unknown' : $c['channel'] }}</span>
                            <span class="ga-bar-value">{{ $pct($c['share']) }}</span>
                        </div>
                    </div>
                @empty
                    <div class="ga-empty">No data available.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

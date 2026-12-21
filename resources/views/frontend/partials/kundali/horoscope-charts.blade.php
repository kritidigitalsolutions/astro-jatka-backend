@php
    $chartNames = [
        'D1' => 'Rasi',
        'D2' => 'Hora',
        'D3' => 'Drekkana',
        'D4' => 'Chaturthamsa',
        'D5' => 'Panchamamsa',
        'D6' => 'Shastamsa',
        'D7' => 'Saptamsa',
        'D8' => 'Astamsa',
        'D9' => 'Navamsa',
        'D10' => 'Dasamsa',
        'D11' => 'Rudramsa',
        'D12' => 'Dwadasamsa',
        'D16' => 'Shodasamsa',
        'D20' => 'Vimsamsa',
        'D24' => 'Siddhamsa',
        'D27' => 'Nakshatramsa',
        'D30' => 'Trimsamsa',
        'D40' => 'Khavedamsa',
        'D45' => 'Akshavedamsa',
        'D60' => 'Shastyamsa',
        'chalit' => 'Chalit',
        'sun' => 'Sun',
        'moon' => 'Moon',
        'kp_chalit' => 'KP Chalit',
    ];
    $charts = $KundaliReport['charts'] ?? [];
    $chartKundaliId = $KundaliReport['recordList']['id'] ?? request('kundali_id');
    $chartUserId = request('userId');
    $chartLang = request('lang', 'en');
    $cachedSouthCharts = [];
    $chartRecord = is_array($KundaliReport['recordList'] ?? null)
        ? (object) $KundaliReport['recordList']
        : ($chartKundaliId ? \App\Models\UserModel\Kundali::find($chartKundaliId) : null);
    if ($chartRecord && !empty($chartRecord->birthDate)) {
        $southSig = \App\Services\AstroCacheService::kundaliSignature($chartRecord) . "|south|{$chartLang}";
        $cachedSouthCharts = \App\Services\AstroCacheService::getIfValid(
            'kundali_charts_south',
            $southSig,
            null,
            fn ($c) => is_array($c) && is_string($c['D1'] ?? null) && str_contains($c['D1'], '<svg')
        ) ?? [];
    }
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h2 class="mb-0">Horoscope Chart</h2>
    <div class="btn-group chart-style-switcher" role="group" aria-label="Chart Style">
        <button type="button" class="btn btn-sm btn-outline-warning chart-style-btn active" data-style="both">Both (North &amp; South)</button>
        <button type="button" class="btn btn-sm btn-outline-warning chart-style-btn" data-style="north">North Indian</button>
        <button type="button" class="btn btn-sm btn-outline-warning chart-style-btn" data-style="south">South Indian</button>
    </div>
</div>

<div id="southChartsLoader" class="text-center py-2 d-none">
    <span class="spinner-border spinner-border-sm text-warning mr-2" role="status" aria-hidden="true"></span>
    <span class="font-14">Loading South Indian charts...</span>
</div>

<div class="row" id="horoscopeChartsGrid">
    @foreach ($charts as $key => $chart)
        <div class="col-12 col-lg-6 mt-3 chart-grid-item" data-chart-key="{{ $key }}">
            <div class="chart-card">
                <p class="font-16 mb-2"><strong>{{ $chartNames[$key] ?? $key }}</strong></p>
                <div class="row chart-pair-row">
                    <div class="col-12 col-sm-6 chart-north-col">
                        <small class="d-block text-muted mb-1 chart-sub-label">North Indian</small>
                        <div class="chart-svg-wrap chart-north-svg">{!! $chart !!}</div>
                    </div>
                    <div class="col-12 col-sm-6 chart-south-col">
                        <small class="d-block text-muted mb-1 chart-sub-label">South Indian</small>
                        <div class="chart-svg-wrap chart-south-svg" data-div="{{ $key }}">
                            @if (!empty($cachedSouthCharts[$key]) && str_contains((string) $cachedSouthCharts[$key], '<svg'))
                                {!! $cachedSouthCharts[$key] !!}
                            @else
                                <span class="text-muted font-12">Loading...</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<style>
    .chart-style-switcher .chart-style-btn {
        font-weight: 600;
        border-color: #d97706;
        color: #b45309;
    }
    .chart-style-switcher .chart-style-btn.active {
        background-color: #ffd700;
        border-color: #ffd700;
        color: #0e0c0c;
    }
    body.home-dark-mode .chart-style-switcher .chart-style-btn {
        color: #ffd700;
        border-color: rgba(251, 191, 36, 0.5);
    }
    body.home-dark-mode .chart-style-switcher .chart-style-btn.active {
        background-color: #ffd700;
        border-color: #ffd700;
        color: #0e0c0c;
    }
    .chart-svg-wrap svg {
        max-width: 100%;
        height: auto;
        display: block;
        margin: 0 auto;
    }
</style>

<script>
(function() {
    var southChartsCache = @json(!empty($cachedSouthCharts) ? $cachedSouthCharts : null);
    var southLoading = false;
    var southRetryCount = 0;
    var currentStyle = 'both';
    var apiUrl = @json(url('/api/kundali/charts'));
    var kundaliId = @json($chartKundaliId);
    var chartUserId = @json($chartUserId);
    var chartLang = @json($chartLang);

    function applyChartStyle(style) {
        currentStyle = style;
        document.querySelectorAll('.chart-style-btn').forEach(function(btn) {
            btn.classList.toggle('active', btn.getAttribute('data-style') === style);
        });

        document.querySelectorAll('.chart-grid-item').forEach(function(item) {
            var northCol = item.querySelector('.chart-north-col');
            var southCol = item.querySelector('.chart-south-col');
            if (!northCol || !southCol) return;

            if (style === 'north') {
                item.className = 'col-md-4 col-sm-6 mt-3 chart-grid-item';
                northCol.className = 'col-12 chart-north-col';
                southCol.classList.add('d-none');
            } else if (style === 'south') {
                item.className = 'col-md-4 col-sm-6 mt-3 chart-grid-item';
                northCol.classList.add('d-none');
                southCol.className = 'col-12 chart-south-col';
            } else {
                item.className = 'col-12 col-lg-6 mt-3 chart-grid-item';
                northCol.className = 'col-12 col-sm-6 chart-north-col';
                southCol.className = 'col-12 col-sm-6 chart-south-col';
            }
        });

        if (style === 'south' || style === 'both') {
            ensureSouthChartsLoaded();
        }
    }

    function renderSouthCharts(chartsMap, allowRetry) {
        var hasValidD1 = chartsMap && typeof chartsMap.D1 === 'string' && chartsMap.D1.indexOf('<svg') !== -1;
        document.querySelectorAll('.chart-south-svg').forEach(function(box) {
            var div = box.getAttribute('data-div');
            var svg = chartsMap && chartsMap[div] ? chartsMap[div] : '';
            if (typeof svg === 'string' && svg.indexOf('<svg') !== -1) {
                box.innerHTML = svg;
            } else if (allowRetry) {
                box.innerHTML = '<span class="text-muted font-12">Retrying...</span>';
            } else {
                box.innerHTML = '<span class="text-muted font-12">Chart unavailable</span> <button type="button" class="btn btn-link btn-sm p-0 ml-1 retry-south-btn" style="font-size:12px;">Retry</button>';
            }
        });
        if (!hasValidD1 && allowRetry && southRetryCount < 1) {
            southRetryCount++;
            setTimeout(function() {
                southChartsCache = null;
                ensureSouthChartsLoaded();
            }, 1500);
        }
    }

    document.addEventListener('click', function(e) {
        if (e.target && e.target.classList.contains('retry-south-btn')) {
            southChartsCache = null;
            southRetryCount = 0;
            ensureSouthChartsLoaded();
        }
    });

    function ensureSouthChartsLoaded() {
        if (southChartsCache && typeof southChartsCache.D1 === 'string' && southChartsCache.D1.indexOf('<svg') !== -1) {
            renderSouthCharts(southChartsCache, false);
            return;
        }
        if (southLoading || (!kundaliId && !chartUserId)) return;
        southLoading = true;
        var loader = document.getElementById('southChartsLoader');
        if (loader) loader.classList.remove('d-none');

        var payload = { style: 'south', lang: chartLang };
        if (kundaliId) payload.kundali_id = kundaliId;
        if (chartUserId) payload.userId = chartUserId;

        fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(function(res) { return res.json(); })
        .then(function(json) {
            if (json && json.status === 200 && json.charts && typeof json.charts.D1 === 'string' && json.charts.D1.indexOf('<svg') !== -1) {
                southChartsCache = json.charts;
                renderSouthCharts(southChartsCache, false);
            } else {
                renderSouthCharts({}, southRetryCount < 1);
            }
        })
        .catch(function() {
            renderSouthCharts({}, southRetryCount < 1);
        })
        .finally(function() {
            southLoading = false;
            if (loader) loader.classList.add('d-none');
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.chart-style-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                applyChartStyle(btn.getAttribute('data-style'));
            });
        });

        var shodaTab = document.querySelector('a[href="#shodashvarga"]');
        var shodaPane = document.getElementById('shodashvarga');
        if (shodaPane && shodaPane.classList.contains('active')) {
            ensureSouthChartsLoaded();
        }
        if (shodaTab) {
            shodaTab.addEventListener('click', function() {
                ensureSouthChartsLoaded();
            });
            if (window.jQuery) {
                window.jQuery(shodaTab).on('shown.bs.tab', function() {
                    ensureSouthChartsLoaded();
                });
            }
        }
    });
})();
</script>

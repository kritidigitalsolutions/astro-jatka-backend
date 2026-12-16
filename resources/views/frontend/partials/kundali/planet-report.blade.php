@php
    $planetReports = is_array($KundaliReport['planetReport'] ?? null) ? $KundaliReport['planetReport'] : [];
    $validPlanetReports = array_filter($planetReports, function ($data) {
        return is_array($data) && (int) ($data['status'] ?? 0) === 200 && !empty($data['response']);
    });
@endphp

<div class="row">
    <div class="col-12">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <h2 class="font-24 mb-0">Planet Report</h2>
            @if (!empty($validPlanetReports))
                <div class="d-flex flex-wrap gap-1 planet-filter-bar">
                    <button type="button" class="btn btn-sm btn-outline-warning planet-filter-btn active" data-planet="all">All</button>
                    @foreach (array_keys($validPlanetReports) as $pName)
                        <button type="button" class="btn btn-sm btn-outline-warning planet-filter-btn" data-planet="{{ $pName }}">{{ $pName }}</button>
                    @endforeach
                </div>
            @endif
        </div>

        @if (empty($validPlanetReports))
            <div class="alert alert-warning mb-0">
                Planet report data is currently unavailable. Please regenerate or refresh this Kundali report.
            </div>
        @else
            @foreach ($validPlanetReports as $planet => $data)
                @foreach ($data['response'] as $planetDetails)
                    <div class="table-users table-theme shadow-pink mb-3 planet-report-card" data-planet-card="{{ $planet }}">
                        <table class="table table-bordered border-pink font-14 mb-0" cellpadding="0" cellspacing="0" border="0">
                            <thead class="font-13">
                                <tr class="bg-pink color-red font-weight-normal">
                                    <th class="cellhead" style="width: 28%;">{{ $planet }} Report</th>
                                    <th class="cellhead">Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>Planet Location</strong></td>
                                    <td>{{ $planetDetails['planet_zodiac'] ?? 'N/A' }} (House {{ $planetDetails['planet_location'] ?? ($planetDetails['planet_native_location'] ?? '-') }})</td>
                                </tr>
                                <tr>
                                    <td><strong>Planet Zodiac</strong></td>
                                    <td>{{ $planetDetails['planet_zodiac'] ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Zodiac Lord</strong></td>
                                    <td>{{ $planetDetails['zodiac_lord'] ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Zodiac Lord Location</strong></td>
                                    <td>{{ $planetDetails['zodiac_lord_location'] ?? 'N/A' }} ({{ $planetDetails['zodiac_lord_house_location'] ?? '-' }}th house)</td>
                                </tr>
                                @if (!empty($planetDetails['planet_strength']) || !empty($planetDetails['zodiac_lord_strength']))
                                    <tr>
                                        <td><strong>Strength (Planet / Lord)</strong></td>
                                        <td>{{ $planetDetails['planet_strength'] ?? '-' }} / {{ $planetDetails['zodiac_lord_strength'] ?? '-' }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td><strong>General Prediction</strong></td>
                                    <td>{{ $planetDetails['general_prediction'] ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Planet Definitions</strong></td>
                                    <td>{{ $planetDetails['planet_definitions'] ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Qualities Long</strong></td>
                                    <td>{{ $planetDetails['qualities_long'] ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Qualities Short</strong></td>
                                    <td>{{ $planetDetails['qualities_short'] ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Affliction</strong></td>
                                    <td>{{ $planetDetails['affliction'] ?? 'None' }}</td>
                                </tr>
                                @if (!empty($planetDetails['personalised_prediction']))
                                    <tr>
                                        <td><strong>Personalized Prediction</strong></td>
                                        <td>{{ $planetDetails['personalised_prediction'] }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td><strong>Verbal Location</strong></td>
                                    <td>{{ $planetDetails['verbal_location'] ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Planet Zodiac Prediction</strong></td>
                                    <td>{{ $planetDetails['planet_zodiac_prediction'] ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Character Keywords Positive</strong></td>
                                    <td>{{ implode(', ', (array) ($planetDetails['character_keywords_positive'] ?? [])) ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Character Keywords Negative</strong></td>
                                    <td>{{ implode(', ', (array) ($planetDetails['character_keywords_negative'] ?? [])) ?: '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                @endforeach
            @endforeach
        @endif
    </div>
</div>

<style>
    .planet-filter-bar .planet-filter-btn {
        font-weight: 600;
        border-color: #d97706;
        color: #b45309;
    }
    .planet-filter-bar .planet-filter-btn.active {
        background-color: #ffd700;
        border-color: #ffd700;
        color: #0e0c0c;
    }
    body.home-dark-mode .planet-filter-bar .planet-filter-btn {
        color: #ffd700;
        border-color: rgba(251, 191, 36, 0.5);
    }
    body.home-dark-mode .planet-filter-bar .planet-filter-btn.active {
        background-color: #ffd700;
        border-color: #ffd700;
        color: #0e0c0c;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.planet-filter-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var target = btn.getAttribute('data-planet');
            document.querySelectorAll('.planet-filter-btn').forEach(function(b) {
                b.classList.toggle('active', b === btn);
            });
            document.querySelectorAll('.planet-report-card').forEach(function(card) {
                var name = card.getAttribute('data-planet-card');
                card.style.display = (target === 'all' || target === name) ? '' : 'none';
            });
        });
    });
});
</script>

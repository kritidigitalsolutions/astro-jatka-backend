@php
    $kpPlanets = $KundaliReport['kpPlanets']['response'] ?? [];
    $kpCusps = $KundaliReport['kpHouseCusps']['response'] ?? [];
    $kpHouseSig = $KundaliReport['kpHouseSignificator']['response'] ?? [];
    $kpPlanetSig = $KundaliReport['kpPlanetSignificator']['response'] ?? [];
    $kpChalitSvg = $KundaliReport['charts']['kp_chalit'] ?? null;
@endphp

<div class="row">
    <div class="col-12 mb-4">
        <h2 class="font-24 mb-3">KP Planets</h2>
        @if (!empty($kpPlanets))
            <div class="table-responsive table-theme shadow-pink">
                <table class="table table-bordered border-pink font-14 mb-0">
                    <thead class="matchV_thead bg-pink color-red">
                        <tr>
                            <th class="cellhead">Planet</th>
                            <th class="cellhead">Degree</th>
                            <th class="cellhead">House</th>
                            <th class="cellhead">Sign</th>
                            <th class="cellhead">Sign Lord</th>
                            <th class="cellhead">Nakshatra</th>
                            <th class="cellhead">Nakshatra Lord</th>
                            <th class="cellhead">Sub Lord</th>
                            <th class="cellhead">Sub-Sub Lord</th>
                            <th class="cellhead">R</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kpPlanets as $kp)
                            <tr>
                                <td><strong>{{ $kp['planet_name'] ?? ($kp['name'] ?? '-') }}</strong></td>
                                <td>{{ $kp['formatted_norm_degree'] ?? (isset($kp['norm_degree']) ? round((float) $kp['norm_degree'], 2) . '°' : '-') }}</td>
                                <td>{{ $kp['house'] ?? '-' }}</td>
                                <td>{{ $kp['sign'] ?? '-' }}</td>
                                <td>{{ $kp['sign_lord'] ?? '-' }}</td>
                                <td>{{ $kp['nakshatra'] ?? '-' }}</td>
                                <td>{{ $kp['nakshatra_lord'] ?? '-' }}</td>
                                <td><strong>{{ $kp['sub_lord'] ?? '-' }}</strong></td>
                                <td>{{ $kp['sub_sub_lord'] ?? '-' }}</td>
                                <td>{{ !empty($kp['is_retro']) ? 'R' : '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-muted mb-0">KP Planets data is not available for this report.</p>
        @endif
    </div>

    <div class="col-12 mb-4">
        <h2 class="font-24 mb-3">KP House Cusps</h2>
        @if (!empty($kpCusps))
            <div class="table-responsive table-theme shadow-pink">
                <table class="table table-bordered border-pink font-14 mb-0">
                    <thead class="matchV_thead bg-pink color-red">
                        <tr>
                            <th class="cellhead">House</th>
                            <th class="cellhead">Degree</th>
                            <th class="cellhead">Sign</th>
                            <th class="cellhead">Sign Lord</th>
                            <th class="cellhead">Nakshatra</th>
                            <th class="cellhead">Nakshatra Lord</th>
                            <th class="cellhead">Sub Lord</th>
                            <th class="cellhead">Sub-Sub Lord</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($kpCusps as $cusp)
                            <tr>
                                <td><strong>{{ $cusp['house_id'] ?? '-' }}</strong></td>
                                <td>{{ $cusp['formatted_degree'] ?? (isset($cusp['cusp_full_degree']) ? round((float) $cusp['cusp_full_degree'], 2) . '°' : '-') }}</td>
                                <td>{{ $cusp['sign'] ?? '-' }}</td>
                                <td>{{ $cusp['sign_lord'] ?? '-' }}</td>
                                <td>{{ $cusp['nakshatra'] ?? '-' }}</td>
                                <td>{{ $cusp['nakshatra_lord'] ?? '-' }}</td>
                                <td><strong>{{ $cusp['sub_lord'] ?? '-' }}</strong></td>
                                <td>{{ $cusp['sub_sub_lord'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-muted mb-0">KP House Cusps data is not available for this report.</p>
        @endif
    </div>

    @if (!empty($kpHouseSig) || !empty($kpPlanetSig))
        <div class="col-12 col-md-6 mb-3">
            <div class="table-theme shadow-pink rounded-10-top">
                <div class="bg-pink color-red text-center font-weight-semi-bold py-1 px-3 rounded-10-top">
                    KP House Significators
                </div>
                <table class="table table-bordered border-pink font-14 mb-0 w-100">
                    <tbody>
                        @foreach ($kpHouseSig as $hs)
                            <tr>
                                <td class="font-weight-semi-bold">House {{ $hs['house_id'] ?? '-' }}</td>
                                <td>{{ implode(', ', (array) ($hs['significators'] ?? [])) ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="col-12 col-md-6 mb-3">
            <div class="table-theme shadow-pink rounded-10-top">
                <div class="bg-pink color-red text-center font-weight-semi-bold py-1 px-3 rounded-10-top">
                    KP Planet Significators
                </div>
                <table class="table table-bordered border-pink font-14 mb-0 w-100">
                    <tbody>
                        @foreach ($kpPlanetSig as $ps)
                            <tr>
                                <td class="font-weight-semi-bold">{{ $ps['planet_name'] ?? '-' }}</td>
                                <td>{{ implode(', ', (array) ($ps['significators'] ?? [])) ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if (is_string($kpChalitSvg) && str_contains($kpChalitSvg, '<svg'))
        <div class="col-12 mt-2">
            <div class="chart-card text-center" style="max-width: 420px;">
                <p class="font-16 mb-2"><strong>KP Chalit Chart</strong></p>
                {!! $kpChalitSvg !!}
            </div>
        </div>
    @endif
</div>

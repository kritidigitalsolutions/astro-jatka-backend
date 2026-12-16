<?php

namespace App\Services;

use App\Models\MstControl;
use Carbon\Carbon;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Adapter service for the Navamsha Astrology API (https://api.navamsha.in).
 *
 * Normalizes Navamsha REST payloads into the VedicAstroAPI response contract
 * expected by mobile apps and Blade views, while leaving VedicAstroAPI intact
 * when MstControl::astro_api_call_type != 4.
 */
class NavamshaService
{
    private const SIGN_ORDER = [
        'Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo',
        'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces',
    ];

    private const SIGN_LORDS = [
        'Aries' => 'Mars', 'Taurus' => 'Venus', 'Gemini' => 'Mercury',
        'Cancer' => 'Moon', 'Leo' => 'Sun', 'Virgo' => 'Mercury',
        'Libra' => 'Venus', 'Scorpio' => 'Mars', 'Sagittarius' => 'Jupiter',
        'Capricorn' => 'Saturn', 'Aquarius' => 'Saturn', 'Pisces' => 'Jupiter',
    ];

    private const PLANET_SHORT_NAMES = [
        'Ascendant' => 'As', 'Sun' => 'Su', 'Moon' => 'Mo', 'Mars' => 'Ma',
        'Mercury' => 'Me', 'Jupiter' => 'Ju', 'Venus' => 'Ve', 'Saturn' => 'Sa',
        'Rahu' => 'Ra', 'Ketu' => 'Ke',
    ];

    private string $baseUrl;
    private ?string $apiKey;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) env('NAVAMSHA_API_URL', 'https://api.navamsha.in'), '/');
        $dbKey = DB::table('systemflag')->where('name', 'navamshaApiKey')->value('value');
        $this->apiKey = $dbKey ?: env('NAVAMSHA_API_KEY');
    }

    /**
     * Check whether Navamsha API (call type 4) is currently active in mst_control.
     */
    public static function isActive(): bool
    {
        $type = MstControl::query()->value('astro_api_call_type');
        return (int) $type === 4;
    }

    /**
     * Build Navamsha birth payload from date, time, latitude, longitude, and timezone offset.
     */
    public function buildPayload($birthDate, $birthTime, $latitude, $longitude, $timezone = 5.5): array
    {
        $dateCarbon = Carbon::parse(str_replace('/', '-', (string) $birthDate));
        $timeCarbon = $birthTime ? Carbon::parse((string) $birthTime) : Carbon::createFromTime(12, 0, 0);

        return [
            'year' => (int) $dateCarbon->format('Y'),
            'month' => (int) $dateCarbon->format('n'),
            'date' => (int) $dateCarbon->format('j'),
            'hours' => (int) $timeCarbon->format('G'),
            'minutes' => (int) $timeCarbon->format('i'),
            'seconds' => (int) $timeCarbon->format('s'),
            'latitude' => (float) ($latitude ?: 28.6139),
            'longitude' => (float) ($longitude ?: 77.2090),
            'timezone' => is_numeric($timezone) ? (float) $timezone : 5.5,
        ];
    }

    /**
     * Execute a single POST request against Navamsha API.
     */
    public function post(string $endpoint, array $payload): ?array
    {
        if (empty($this->apiKey)) {
            return null;
        }

        $res = Http::timeout(20)
            ->withHeaders(['X-API-Key' => $this->apiKey])
            ->post($this->baseUrl . $endpoint, $payload);

        if (!$res->successful()) {
            return null;
        }

        return $res->json();
    }

    /**
     * Fetch Panchang and transform into VedicAstroAPI panchang response schema.
     */
    public function getPanchang(string $dateDmy, string $timeHm, $lat, $lon, float $tzOffset): array
    {
        // Convert d/m/Y -> Y-m-d safely for Carbon::parse
        $parts = explode('/', $dateDmy);
        $isoDate = count($parts) === 3 ? "{$parts[2]}-{$parts[1]}-{$parts[0]}" : $dateDmy;
        $payload = $this->buildPayload($isoDate, $timeHm, $lat, $lon, $tzOffset);

        $responses = Http::pool(fn (Pool $pool) => [
            $pool->as('panchang')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/astrology/panchang/advanced', $payload),
            $pool->as('kundali')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/kundali/basic', $payload),
        ]);

        $panOut = $responses['panchang']->successful() ? ($responses['panchang']->json()['output'] ?? []) : [];
        $kunOut = $responses['kundali']->successful() ? ($responses['kundali']->json()['output'] ?? []) : [];

        if (empty($panOut)) {
            return ['status' => 500, 'response' => []];
        }

        $tithi = $panOut['tithi'][0] ?? [];
        $nak = $panOut['nakshatra'][0] ?? [];
        $yoga = $panOut['yoga'][0] ?? [];
        $karana = $panOut['karana'][0] ?? [];
        $moon = $kunOut['planets']['Moon'] ?? [];
        $moonSign = $moon['zodiac_sign_name'] ?? '—';

        $formatClock = fn ($iso) => $iso ? Carbon::parse($iso)->setTimezone($this->offsetToTz($tzOffset))->format('h:i A') : null;
        $findPeriod = function (array $items, string $needle) use ($formatClock) {
            foreach ($items as $item) {
                if (stripos($item['name'] ?? '', $needle) !== false && !empty($item['period'][0])) {
                    $p = $item['period'][0];
                    return [
                        'start' => $formatClock($p['start'] ?? null),
                        'end' => $formatClock($p['end'] ?? null),
                    ];
                }
            }
            return null;
        };

        $auspicious = $panOut['auspicious_period'] ?? [];
        $inauspicious = $panOut['inauspicious_period'] ?? [];
        $rahu = $findPeriod($inauspicious, 'Rahu');
        $gulika = $findPeriod($inauspicious, 'Gulika');
        $yama = $findPeriod($inauspicious, 'Yama');
        $abhijit = $findPeriod($auspicious, 'Abhijit');

        return [
            'status' => 200,
            'response' => [
                'day' => ['name' => $panOut['vaara'] ?? Carbon::parse($isoDate)->format('l')],
                'tithi' => [
                    'name' => trim(($tithi['paksha'] ?? '') . ' ' . ($tithi['name'] ?? '')),
                    'number' => $tithi['index'] ?? null,
                    'type' => $tithi['paksha'] ?? null,
                    'start' => $tithi['start'] ?? null,
                    'end' => $tithi['end'] ?? null,
                ],
                'nakshatra' => [
                    'name' => $nak['name'] ?? null,
                    'lord' => $nak['lord']['name'] ?? null,
                    'pada' => $moon['nakshatra_pada'] ?? null,
                    'start' => $nak['start'] ?? null,
                    'end' => $nak['end'] ?? null,
                ],
                'yoga' => [
                    'name' => $yoga['name'] ?? null,
                    'start' => $yoga['start'] ?? null,
                    'end' => $yoga['end'] ?? null,
                ],
                'karana' => [
                    'name' => $karana['name'] ?? null,
                    'start' => $karana['start'] ?? null,
                    'end' => $karana['end'] ?? null,
                ],
                'rasi' => [
                    'name' => $moonSign,
                    'lord' => self::SIGN_LORDS[$moonSign] ?? ($moon['zodiac_sign_lord'] ?? null),
                ],
                'ayanamsa' => ['name' => 'Lahiri'],
                'rahukaal' => $rahu ? "{$rahu['start']} - {$rahu['end']}" : null,
                'gulika' => $gulika ? "{$gulika['start']} - {$gulika['end']}" : null,
                'yamakanta' => $yama ? "{$yama['start']} - {$yama['end']}" : null,
                'abhijit_muhurta' => $abhijit,
                'advanced_details' => [
                    'sun_rise' => $formatClock($panOut['sunrise'] ?? null),
                    'sun_set' => $formatClock($panOut['sunset'] ?? null),
                    'moon_rise' => $formatClock($panOut['moonrise'] ?? null),
                    'moon_set' => $formatClock($panOut['moonset'] ?? null),
                    'abhijit_muhurta' => $abhijit,
                    'masa' => ['paksha' => $tithi['paksha'] ?? null],
                    'years' => ['kali' => null, 'saka' => null, 'vikram_samvaat' => null],
                ],
            ],
        ];
    }

    /**
     * Fetch Ashtakoot matching + Manglik reports for male and female Kundalis.
     */
    public function getMatchReport($maleRcd, $femaleRcd): array
    {
        $groomPayload = $this->buildPayload($maleRcd->birthDate, $maleRcd->birthTime, $maleRcd->latitude, $maleRcd->longitude, $maleRcd->timezone);
        $bridePayload = $this->buildPayload($femaleRcd->birthDate, $femaleRcd->birthTime, $femaleRcd->latitude, $femaleRcd->longitude, $femaleRcd->timezone);

        $responses = Http::pool(fn (Pool $pool) => [
            $pool->as('ashtakoot')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/compatibility/ashtakoot', [
                'groom' => $groomPayload,
                'bride' => $bridePayload,
            ]),
            $pool->as('boyMangal')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/dosha/mangal', $groomPayload),
            $pool->as('girlMangal')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/dosha/mangal', $bridePayload),
        ]);

        $ash = $responses['ashtakoot']->successful() ? ($responses['ashtakoot']->json()['output'] ?? []) : [];
        $boyDosha = $responses['boyMangal']->successful() ? ($responses['boyMangal']->json()['output'] ?? []) : [];
        $girlDosha = $responses['girlMangal']->successful() ? ($responses['girlMangal']->json()['output'] ?? []) : [];

        $b = $ash['breakdown'] ?? [];
        $groom = $ash['groom'] ?? [];
        $bride = $ash['bride'] ?? [];
        $totalScore = $ash['total_score'] ?? 0;

        $mappedMatch = [
            'status' => !empty($ash) ? 200 : 500,
            'response' => [
                'varna' => [
                    'boy_varna' => $b['varna']['groom_value'] ?? ($groom['varna'] ?? ''),
                    'girl_varna' => $b['varna']['bride_value'] ?? ($bride['varna'] ?? ''),
                    'varna' => $b['varna']['score'] ?? 0,
                    'full_score' => $b['varna']['maximum'] ?? 1,
                    'name' => 'Varna',
                    'description' => 'Work and spiritual compatibility',
                ],
                'vasya' => [
                    'boy_vasya' => $b['vashya']['groom_value'] ?? ($groom['vashya'] ?? ''),
                    'girl_vasya' => $b['vashya']['bride_value'] ?? ($bride['vashya'] ?? ''),
                    'boy_rasi' => $groom['sign'] ?? '',
                    'girl_rasi' => $bride['sign'] ?? '',
                    'vasya' => $b['vashya']['score'] ?? 0,
                    'full_score' => $b['vashya']['maximum'] ?? 2,
                    'name' => 'Vasya',
                    'description' => 'Mutual attraction and control',
                ],
                'tara' => [
                    'boy_tara' => $groom['nakshatra']['name'] ?? (string) ($b['tara']['groom_value'] ?? ''),
                    'girl_tara' => $bride['nakshatra']['name'] ?? (string) ($b['tara']['bride_value'] ?? ''),
                    'tara' => $b['tara']['score'] ?? 0,
                    'full_score' => $b['tara']['maximum'] ?? 3,
                    'name' => 'Tara',
                    'description' => 'Birth star destiny compatibility',
                ],
                'yoni' => [
                    'boy_yoni' => $b['yoni']['groom_value'] ?? ($groom['yoni'] ?? ''),
                    'girl_yoni' => $b['yoni']['bride_value'] ?? ($bride['yoni'] ?? ''),
                    'yoni' => $b['yoni']['score'] ?? 0,
                    'full_score' => $b['yoni']['maximum'] ?? 4,
                    'name' => 'Yoni',
                    'description' => 'Physical and temperamental compatibility',
                ],
                'grahamaitri' => [
                    'boy_lord' => $b['graha_maitri']['groom_value'] ?? ($groom['sign_lord'] ?? ''),
                    'girl_lord' => $b['graha_maitri']['bride_value'] ?? ($bride['sign_lord'] ?? ''),
                    'grahamaitri' => $b['graha_maitri']['score'] ?? 0,
                    'full_score' => $b['graha_maitri']['maximum'] ?? 5,
                    'name' => 'Graha Maitri',
                    'description' => 'Mental compatibility (' . ($b['graha_maitri']['relationship'] ?? 'planetary friendship') . ')',
                ],
                'gana' => [
                    'boy_gana' => $b['gana']['groom_value'] ?? ($groom['gana'] ?? ''),
                    'girl_gana' => $b['gana']['bride_value'] ?? ($bride['gana'] ?? ''),
                    'gana' => $b['gana']['score'] ?? 0,
                    'full_score' => $b['gana']['maximum'] ?? 6,
                    'name' => 'Gana',
                    'description' => 'Temperament and behavior',
                ],
                'bhakoot' => [
                    'boy_rasi_name' => $b['bhakoot']['groom_value'] ?? ($groom['sign'] ?? ''),
                    'girl_rasi_name' => $b['bhakoot']['bride_value'] ?? ($bride['sign'] ?? ''),
                    'bhakoot' => $b['bhakoot']['score'] ?? 0,
                    'full_score' => $b['bhakoot']['maximum'] ?? 7,
                    'name' => 'Bhakoot',
                    'description' => ($b['bhakoot']['has_dosha'] ?? false) ? 'Bhakoot Dosha indicated' : 'No Bhakoot Dosha — favorable emotional flow',
                ],
                'nadi' => [
                    'boy_nadi' => $b['nadi']['groom_value'] ?? ($groom['nadi'] ?? ''),
                    'girl_nadi' => $b['nadi']['bride_value'] ?? ($bride['nadi'] ?? ''),
                    'nadi' => $b['nadi']['score'] ?? 0,
                    'full_score' => $b['nadi']['maximum'] ?? 8,
                    'name' => 'Nadi',
                    'description' => ($b['nadi']['has_dosha'] ?? false) ? 'Nadi Dosha present' : 'No Nadi Dosha — favorable health and progeny',
                ],
                'score' => $totalScore,
                'bot_response' => "Overall Ashtakoot compatibility score is {$totalScore} out of 36.",
            ],
        ];

        return [
            'recordList' => $mappedMatch,
            'boyManaglikRpt' => $this->formatMangalDosha($boyDosha),
            'girlMangalikRpt' => $this->formatMangalDosha($girlDosha),
        ];
    }

    /**
     * Fetch basic kundali & planetary positions in VedicAstroAPI planet-details shape.
     */
    public function getPlanetDetails($kundali): array
    {
        $payload = $this->buildPayload($kundali->birthDate, $kundali->birthTime, $kundali->latitude, $kundali->longitude, $kundali->timezone);

        $responses = Http::pool(fn (Pool $pool) => [
            $pool->as('kundali')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/kundali/basic', $payload),
            $pool->as('panchang')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/astrology/panchang', $payload),
            $pool->as('combustion')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/chart/combustion', $payload),
        ]);

        $kun = $responses['kundali']->successful() ? ($responses['kundali']->json()['output'] ?? []) : [];
        $pan = $responses['panchang']->successful() ? ($responses['panchang']->json()['output'] ?? []) : [];
        $comb = $responses['combustion']->successful() ? ($responses['combustion']->json()['output'] ?? []) : [];

        return $this->formatPlanetDetails($kun, $pan, (float) ($kundali->timezone ?? 5.5), $comb);
    }

    /**
     * Fetch a divisional chart SVG from Navamsha.
     */
    public function getChartSvg($kundali, ?string $div = 'D1', ?string $style = 'north'): string
    {
        $payload = $this->buildPayload($kundali->birthDate, $kundali->birthTime, $kundali->latitude, $kundali->longitude, $kundali->timezone);
        $divKey = strtoupper((string) ($div ?: 'D1'));

        $supportedDivSvgs = ['D1', 'D2', 'D3', 'D4', 'D5', 'D6', 'D7', 'D8', 'D9', 'D10', 'D11', 'D12', 'D16', 'D20', 'D24', 'D27', 'D30', 'D40', 'D45', 'D60'];
        if (in_array($divKey, $supportedDivSvgs, true)) {
            $endpoint = '/api/v1/' . strtolower($divKey) . '-chart-svg-code';
        } elseif (strtolower((string) $div) === 'moon') {
            $endpoint = '/api/v1/d1-chart-svg-code';
        } else {
            $endpoint = '/api/v1/horoscope-chart-svg-code';
        }

        $res = $this->post($endpoint, $payload);
        $svg = $res['output'] ?? '';

        return is_string($svg) && str_contains($svg, '<svg') ? $svg : "No SVG found for div {$divKey}";
    }

    /**
     * Fetch Ashtakvarga & Bhinnashtakvarga in VedicAstroAPI response shape.
     */
    public function getAshtakvarga($kundali): array
    {
        $payload = $this->buildPayload($kundali->birthDate, $kundali->birthTime, $kundali->latitude, $kundali->longitude, $kundali->timezone);
        $raw = $this->post('/api/v1/strength/ashtakavarga', $payload);
        return $this->formatAshtakvarga($raw['output'] ?? []);
    }

    /**
     * Fetch Ascendant report derived from Navamsha Kundali & chart relationship data.
     */
    public function getAscendantReport($kundali): array
    {
        $payload = $this->buildPayload($kundali->birthDate, $kundali->birthTime, $kundali->latitude, $kundali->longitude, $kundali->timezone);
        $responses = Http::pool(fn (Pool $pool) => [
            $pool->as('kundali')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/kundali/basic', $payload),
            $pool->as('rel')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/chart/relationships', $payload),
            $pool->as('avastha')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/chart/baladi-avastha', $payload),
        ]);
        $kun = $responses['kundali']->successful() ? ($responses['kundali']->json()['output'] ?? []) : [];
        $rel = $responses['rel']->successful() ? ($responses['rel']->json()['output'] ?? []) : [];
        $av = $responses['avastha']->successful() ? ($responses['avastha']->json()['output'] ?? []) : [];
        return $this->formatAscendantReport($kun['ascendant'] ?? [], $kun['planets'] ?? [], $rel, $av);
    }

    /**
     * Fetch Planet report for a specific planet derived from Navamsha API data.
     */
    public function getPlanetReport($kundali, string $planet): array
    {
        $payload = $this->buildPayload($kundali->birthDate, $kundali->birthTime, $kundali->latitude, $kundali->longitude, $kundali->timezone);
        $responses = Http::pool(fn (Pool $pool) => [
            $pool->as('kundali')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/kundali/basic', $payload),
            $pool->as('rel')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/chart/relationships', $payload),
            $pool->as('avastha')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/chart/baladi-avastha', $payload),
            $pool->as('comb')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/chart/combustion', $payload),
        ]);
        $planets = $responses['kundali']->successful() ? ($responses['kundali']->json()['output']['planets'] ?? []) : [];
        $rel = $responses['rel']->successful() ? ($responses['rel']->json()['output'] ?? []) : [];
        $av = $responses['avastha']->successful() ? ($responses['avastha']->json()['output'] ?? []) : [];
        $comb = $responses['comb']->successful() ? ($responses['comb']->json()['output'] ?? []) : [];
        return $this->formatPlanetReport($planet, $planets, $rel, $av, $comb);
    }

    /**
     * Fetch Vimshottari (Maha/Antar/Pratyantar) & Yogini Dasha timelines in VedicAstroAPI shape.
     */
    public function getDasha($kundali): array
    {
        $payload = $this->buildPayload($kundali->birthDate, $kundali->birthTime, $kundali->latitude, $kundali->longitude, $kundali->timezone);

        $responses = Http::pool(fn (Pool $pool) => [
            $pool->as('vimshottari')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/astrology/dasha-periods/v2', $payload),
            $pool->as('yogini')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/dasha/yogini', $payload),
        ]);

        $vim = $responses['vimshottari']->successful() ? ($responses['vimshottari']->json()['output'] ?? []) : [];
        $yog = $responses['yogini']->successful() ? ($responses['yogini']->json()['output'] ?? []) : [];

        return $this->formatDashaBundle($vim, $yog);
    }

    /**
     * Fetch all Doshas & Papasamyam in VedicAstroAPI shape.
     */
    public function getDosha($kundali): array
    {
        $payload = $this->buildPayload($kundali->birthDate, $kundali->birthTime, $kundali->latitude, $kundali->longitude, $kundali->timezone);

        $responses = Http::pool(fn (Pool $pool) => [
            $pool->as('doshas')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/dosha/all', $payload),
            $pool->as('papa')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/astrology/papasamyam', $payload),
        ]);

        $doshaOut = $responses['doshas']->successful() ? ($responses['doshas']->json()['output'] ?? []) : [];
        $papaOut = $responses['papa']->successful() ? ($responses['papa']->json()['output'] ?? []) : [];

        return $this->formatDoshaBundle($doshaOut, $papaOut);
    }

    /**
     * Fetch the full Kundali report payload expected by KundaliMatchingController@getKundaliReport.
     */
    public function getFullKundaliReport($kundali, array $divs): array
    {
        $payload = $this->buildPayload($kundali->birthDate, $kundali->birthTime, $kundali->latitude, $kundali->longitude, $kundali->timezone);
        $supportedDivs = ['D1', 'D2', 'D3', 'D4', 'D5', 'D6', 'D7', 'D8', 'D9', 'D10', 'D11', 'D12', 'D16', 'D20', 'D24', 'D27', 'D30', 'D40', 'D45', 'D60'];

        $poolResponses = Http::pool(function (Pool $pool) use ($payload, $divs, $supportedDivs) {
            $reqs = [
                $pool->as('kundali')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/kundali/basic', $payload),
                $pool->as('panchang')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/astrology/panchang', $payload),
                $pool->as('ashtakvarga')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/strength/ashtakavarga', $payload),
                $pool->as('vimshottari')->timeout(25)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/astrology/dasha-periods/v2', $payload),
                $pool->as('yogini')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/dasha/yogini', $payload),
                $pool->as('doshas')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/dosha/all', $payload),
                $pool->as('papa')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/astrology/papasamyam', $payload),
                $pool->as('rel')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/chart/relationships', $payload),
                $pool->as('avastha')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/chart/baladi-avastha', $payload),
                $pool->as('comb')->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . '/api/v1/chart/combustion', $payload),
            ];

            foreach ($divs as $div) {
                $upper = strtoupper($div);
                $endpoint = in_array($upper, $supportedDivs, true)
                    ? '/api/v1/' . strtolower($upper) . '-chart-svg-code'
                    : '/api/v1/horoscope-chart-svg-code';
                $reqs[] = $pool->as('chart_' . $div)->timeout(20)->withHeaders(['X-API-Key' => $this->apiKey])->post($this->baseUrl . $endpoint, $payload);
            }

            return $reqs;
        });

        $kun = $poolResponses['kundali']->successful() ? ($poolResponses['kundali']->json()['output'] ?? []) : [];
        $pan = $poolResponses['panchang']->successful() ? ($poolResponses['panchang']->json()['output'] ?? []) : [];
        $ash = $poolResponses['ashtakvarga']->successful() ? ($poolResponses['ashtakvarga']->json()['output'] ?? []) : [];
        $vim = $poolResponses['vimshottari']->successful() ? ($poolResponses['vimshottari']->json()['output'] ?? []) : [];
        $yog = $poolResponses['yogini']->successful() ? ($poolResponses['yogini']->json()['output'] ?? []) : [];
        $doshaOut = $poolResponses['doshas']->successful() ? ($poolResponses['doshas']->json()['output'] ?? []) : [];
        $papaOut = $poolResponses['papa']->successful() ? ($poolResponses['papa']->json()['output'] ?? []) : [];
        $relOut = $poolResponses['rel']->successful() ? ($poolResponses['rel']->json()['output'] ?? []) : [];
        $avOut = $poolResponses['avastha']->successful() ? ($poolResponses['avastha']->json()['output'] ?? []) : [];
        $combOut = $poolResponses['comb']->successful() ? ($poolResponses['comb']->json()['output'] ?? []) : [];

        $charts = [];
        foreach ($divs as $div) {
            $resp = $poolResponses['chart_' . $div] ?? null;
            $svg = ($resp && $resp->successful()) ? ($resp->json()['output'] ?? '') : '';
            $charts[$div] = (is_string($svg) && str_contains($svg, '<svg')) ? $svg : "No SVG found for div {$div}";
        }

        $ashBundle = $this->formatAshtakvarga($ash);
        $dashaBundle = $this->formatDashaBundle($vim, $yog);
        $doshaBundle = $this->formatDoshaBundle($doshaOut, $papaOut);

        $planetList = ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Saturn', 'Jupiter', 'Rahu', 'Ketu'];
        $planetReports = [];
        foreach ($planetList as $pName) {
            $planetReports[$pName] = $this->formatPlanetReport($pName, $kun['planets'] ?? [], $relOut, $avOut, $combOut);
        }

        $personal = [];
        for ($h = 1; $h <= 12; $h++) {
            $occupants = [];
            foreach ($kun['planets'] ?? [] as $pName => $pData) {
                if ((int) ($pData['house_number'] ?? 0) === $h) {
                    $occupants[] = "{$pName} ({$pData['zodiac_sign_name']})";
                }
            }
            $summary = !empty($occupants)
                ? 'Planets placed in house ' . $h . ': ' . implode(', ', $occupants) . '.'
                : 'House ' . $h . ' has no planetary placement.';
            $personal[] = ['personalised_prediction' => $summary];
        }

        return [
            'message' => 'Kundali Report Fetched Successfully',
            'recordList' => $kundali,
            'personal' => ['status' => 200, 'response' => $personal],
            'ashtakvarga' => $ashBundle['ashtakvarga'],
            'binnashtakvarga' => $ashBundle['binnashtakvarga'],
            'planet' => $this->formatPlanetDetails($kun, $pan, (float) ($kundali->timezone ?? 5.5), $combOut),
            'charts' => $charts,
            'mahaDasha' => $dashaBundle['mahaDasha'],
            'mahaDashaPrediction' => $dashaBundle['mahaDashaPrediction'],
            'antarDasha' => $dashaBundle['antarDasha'],
            'charDashaCurrent' => $dashaBundle['charDashaCurrent'],
            'charDashaMain' => $dashaBundle['charDashaMain'],
            'yoginiDashaMain' => $dashaBundle['yoginiDashaMain'],
            'yoginiDashaSub' => $dashaBundle['yoginiDashaSub'],
            'paryantarDasha' => $dashaBundle['paryantarDasha'],
            'mangalDosh' => $doshaBundle['mangalDosh'],
            'kaalsarpDosh' => $doshaBundle['kaalsarpDosh'],
            'manglikDosh' => $doshaBundle['manglikDosh'],
            'pitraDosh' => $doshaBundle['pitraDosh'],
            'papasamayaDosh' => $doshaBundle['papasamayaDosh'],
            'ascendantReport' => $this->formatAscendantReport($kun['ascendant'] ?? [], $kun['planets'] ?? [], $relOut, $avOut),
            'planetReport' => $planetReports,
            'status' => 200,
        ];
    }

    private function formatPlanetDetails(array $kun, array $pan, float $tzOffset, array $comb = []): array
    {
        $response = [];
        $entries = [];
        if (!empty($kun['ascendant'])) {
            $entries['Ascendant'] = $kun['ascendant'];
        }
        foreach ($kun['planets'] ?? [] as $name => $p) {
            if (in_array($name, ['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn', 'Rahu', 'Ketu'], true)) {
                $entries[$name] = $p;
            }
        }

        $idx = 0;
        foreach ($entries as $name => $p) {
            $response[$idx++] = [
                'name' => self::PLANET_SHORT_NAMES[$name] ?? substr($name, 0, 2),
                'full_name' => $name,
                'local_degree' => round((float) ($p['normDegree'] ?? 0), 4),
                'global_degree' => round((float) ($p['fullDegree'] ?? 0), 4),
                'rasi_no' => $p['current_sign'] ?? null,
                'zodiac' => $p['zodiac_sign_name'] ?? 'N/A',
                'house' => $p['house_number'] ?? null,
                'nakshatra' => $p['nakshatra_name'] ?? 'N/A',
                'nakshatra_lord' => $p['nakshatra_vimsottari_lord'] ?? '',
                'nakshatra_pada' => $p['nakshatra_pada'] ?? null,
                'retro' => ($p['isRetro'] ?? 'false') === 'true' || $p['isRetro'] === true,
                'is_combust' => (bool) ($comb[$name]['is_combust'] ?? false),
            ];
        }

        $tz = $this->offsetToTz($tzOffset);
        $fmt = fn ($iso) => $iso ? Carbon::parse($iso)->setTimezone($tz)->format('h:i A') : 'N/A';

        $moon = $kun['planets']['Moon'] ?? [];
        $tithi = $pan['tithi'][0] ?? [];
        $yoga = $pan['yoga'][0] ?? [];
        $karana = $pan['karana'][0] ?? [];
        $dayName = $pan['vaara'] ?? 'N/A';
        $dayLords = [
            'Sunday' => 'Sun', 'Monday' => 'Moon', 'Tuesday' => 'Mars',
            'Wednesday' => 'Mercury', 'Thursday' => 'Jupiter', 'Friday' => 'Venus', 'Saturday' => 'Saturn',
        ];

        $response['rasi'] = $moon['zodiac_sign_name'] ?? 'N/A';
        $response['nakshatra'] = $moon['nakshatra_name'] ?? 'N/A';
        $response['panchang'] = [
            'tithi' => trim(($tithi['paksha'] ?? '') . ' ' . ($tithi['name'] ?? 'N/A')),
            'yoga' => $yoga['name'] ?? 'N/A',
            'karana' => $karana['name'] ?? 'N/A',
            'sunrise_at_birth' => $fmt($pan['sunrise'] ?? null),
            'sunset_at_birth' => $fmt($pan['sunset'] ?? null),
            'ayanamsa_name' => 'Lahiri',
            'hora_lord' => $dayLords[$dayName] ?? 'N/A',
            'day_lord' => $dayLords[$dayName] ?? 'N/A',
            'day_of_birth' => $dayName,
        ];

        return ['status' => 200, 'response' => $response];
    }

    private function formatAshtakvarga(array $ash): array
    {
        $bav = $ash['bav'] ?? [];
        $order = [];
        $points = [];
        $totals = [];
        $binnaAll = [];

        foreach ($bav as $planet => $signs) {
            $order[] = $planet;
            $row = [];
            foreach (self::SIGN_ORDER as $sign) {
                $row[] = $signs[$sign] ?? 0;
            }
            $points[] = $row;
            $totals[] = $ash['bav_totals'][$planet] ?? array_sum($row);
            $binnaAll[$planet] = $row;
        }

        return [
            'ashtakvarga' => [
                'status' => 200,
                'response' => [
                    'ashtakvarga_order' => $order,
                    'ashtakvarga_points' => $points,
                    'ashtakvarga_total' => $totals,
                ],
            ],
            'binnashtakvarga' => [
                'status' => 200,
                'response' => $binnaAll,
            ],
        ];
    }

    private function formatDashaBundle(array $vim, array $yog): array
    {
        $mahaList = $vim['dasha_periods'] ?? ($vim['mahadashas'] ?? []);
        $mahadasha = [];
        $mahadashaOrder = [];
        $antardashas = [];
        $antardashaOrder = [];
        $paryantardasha = [];
        $paryantardashaOrder = [];
        $predictions = [];

        foreach ($mahaList as $m) {
            $lord = $m['name'] ?? ($m['lord'] ?? '');
            $start = !empty($m['start']) ? Carbon::parse($m['start'])->format('Y-m-d') : '';
            $end = !empty($m['end']) ? Carbon::parse($m['end'])->format('Y-m-d') : '';
            $mahadasha[] = $lord;
            $mahadashaOrder[] = "{$start} to {$end}";
            $predictions[] = [
                'dasha' => $lord,
                'dasha_start_year' => !empty($m['start']) ? Carbon::parse($m['start'])->format('Y') : '',
                'dasha_end_year' => !empty($m['end']) ? Carbon::parse($m['end'])->format('Y') : '',
                'prediction' => "{$lord} Mahadasha period ({$start} to {$end}).",
                'planet_in_zodiac' => $lord,
            ];

            $mAntars = [];
            $mAntarOrders = [];
            $mParys = [];
            $mParyOrders = [];

            foreach ($m['antardasha'] ?? [] as $a) {
                $aLord = $a['name'] ?? ($a['lord'] ?? '');
                $aStart = !empty($a['start']) ? Carbon::parse($a['start'])->format('Y-m-d') : '';
                $aEnd = !empty($a['end']) ? Carbon::parse($a['end'])->format('Y-m-d') : '';
                $mAntars[] = "{$lord}/{$aLord}";
                $mAntarOrders[] = "{$aStart} to {$aEnd}";

                $aParys = [];
                $aParyOrders = [];
                foreach ($a['pratyantardasha'] ?? [] as $p) {
                    $pLord = $p['name'] ?? ($p['lord'] ?? '');
                    $pStart = !empty($p['start']) ? Carbon::parse($p['start'])->format('Y-m-d') : '';
                    $pEnd = !empty($p['end']) ? Carbon::parse($p['end'])->format('Y-m-d') : '';
                    $aParys[] = "{$lord}/{$aLord}/{$pLord}";
                    $aParyOrders[] = "{$pStart} to {$pEnd}";
                }
                $mParys[] = $aParys;
                $mParyOrders[] = $aParyOrders;
            }

            $antardashas[] = $mAntars;
            $antardashaOrder[] = $mAntarOrders;
            $paryantardasha[] = $mParys;
            $paryantardashaOrder[] = $mParyOrders;
        }

        $yogList = $yog['periods'] ?? [];
        $yogNames = [];
        $yogLords = [];
        $yogEnds = [];
        foreach ($yogList as $y) {
            $yogNames[] = $y['lord'] ?? '';
            $yogLords[] = $y['lord'] ?? '';
            $yogEnds[] = !empty($y['end']) ? Carbon::parse($y['end'])->format('Y-m-d') : '';
        }

        return [
            'mahaDasha' => [
                'status' => 200,
                'response' => [
                    'mahadasha' => $mahadasha,
                    'mahadasha_order' => $mahadashaOrder,
                ],
            ],
            'mahaDashaPrediction' => [
                'status' => 200,
                'response' => ['dashas' => $predictions],
            ],
            'antarDasha' => [
                'status' => 200,
                'response' => [
                    'antardashas' => $antardashas,
                    'antardasha_order' => $antardashaOrder,
                ],
            ],
            'charDashaCurrent' => ['status' => 200, 'response' => []],
            'charDashaMain' => ['status' => 200, 'response' => []],
            'yoginiDashaMain' => [
                'status' => 200,
                'response' => [
                    'dasha_list' => $yogNames,
                    'dasha_lord_list' => $yogLords,
                    'dasha_end_dates' => $yogEnds,
                ],
            ],
            'yoginiDashaSub' => ['status' => 200, 'response' => []],
            'paryantarDasha' => [
                'status' => 200,
                'response' => [
                    'paryantardasha' => $paryantardasha,
                    'paryantardasha_order' => $paryantardashaOrder,
                ],
            ],
        ];
    }

    private function formatDoshaBundle(array $doshas, array $papaOut): array
    {
        $mangal = $this->formatMangalDosha($doshas['mangal'] ?? []);

        $ks = $doshas['kaal_sarp'] ?? [];
        $ksPresent = (bool) ($ks['is_present'] ?? false);
        $kaalsarp = [
            'status' => 200,
            'response' => [
                'is_dosha_present' => $ksPresent,
                'bot_response' => $ksPresent ? 'Kaal Sarp Dosha is present in the chart.' : 'No Kaal Sarp Dosha found in the chart.',
                'remedies' => [],
            ],
        ];

        $pitra = $doshas['pitra'] ?? [];
        $pitraPresent = (bool) ($pitra['is_present'] ?? false);
        $pitraDosh = [
            'status' => 200,
            'response' => [
                'is_dosha_present' => $pitraPresent,
                'bot_response' => $pitraPresent ? 'Pitra Dosha is indicated in the chart.' : 'No Pitra Dosha detected (' . ($pitra['rule'] ?? 'Sun-Rahu/Ketu check') . ').',
            ],
        ];

        $papaScores = ['Sun' => 0, 'Mars' => 0, 'Saturn' => 0, 'Rahu' => 0];
        foreach ($papaOut['papa_samyam']['papa_planet'] ?? [] as $item) {
            $pl = $item['planet'] ?? '';
            if (array_key_exists($pl, $papaScores)) {
                $papaScores[$pl] += (float) ($item['points'] ?? 0);
            }
        }

        return [
            'mangalDosh' => $mangal,
            'kaalsarpDosh' => $kaalsarp,
            'manglikDosh' => $mangal,
            'pitraDosh' => $pitraDosh,
            'papasamayaDosh' => [
                'status' => 200,
                'response' => [
                    'rahu_papa' => $papaScores['Rahu'],
                    'sun_papa' => $papaScores['Sun'],
                    'saturn_papa' => $papaScores['Saturn'],
                    'mars_papa' => $papaScores['Mars'],
                ],
            ],
        ];
    }

    private function formatMangalDosha(array $mangal): array
    {
        $present = (bool) ($mangal['is_present'] ?? false);
        $refs = $mangal['triggered_references'] ?? [];
        $houses = $mangal['checked_houses'] ?? [];
        $factors = [];
        foreach ($houses as $ref => $house) {
            $factors[] = "Mars is in house {$house} from {$ref}";
        }

        return [
            'status' => 200,
            'response' => [
                'is_dosha_present' => $present,
                'score' => $present ? 75 : 0,
                'factors' => $factors,
                'aspects' => $refs,
                'bot_response' => $present
                    ? 'Mangal/Manglik Dosha is present (triggered from: ' . implode(', ', $refs) . ').'
                    : 'No Mangal Dosha detected from Lagna.',
            ],
        ];
    }

    private function formatAscendantReport(array $asc, array $planets, array $rel = [], array $av = []): array
    {
        $sign = $asc['zodiac_sign_name'] ?? 'N/A';
        $lord = $asc['zodiac_sign_lord'] ?? (self::SIGN_LORDS[$sign] ?? 'N/A');
        $lordData = $planets[$lord] ?? [];
        $dignityMap = collect($rel['dignities'] ?? [])->pluck('dignity', 'planet')->all();
        $lordDignity = $dignityMap[$lord] ?? null;
        $lordAvastha = $av[$lord]['avastha'] ?? null;
        $strengthParts = array_filter([$lordDignity, $lordAvastha ? "{$lordAvastha} Avastha" : null]);

        return [
            'status' => 200,
            'response' => [[
                'ascendant' => $sign,
                'ascendant_lord' => $lord,
                'ascendant_lord_location' => $lordData['zodiac_sign_name'] ?? 'N/A',
                'ascendant_lord_house_location' => $lordData['house_number'] ?? 'N/A',
                'general_prediction' => "Ascendant in {$sign}, ruled by {$lord}.",
                'personalised_prediction' => "Nakshatra " . ($asc['nakshatra_name'] ?? 'N/A') . " (Pada " . ($asc['nakshatra_pada'] ?? 'N/A') . ").",
                'verbal_location' => ($lordData['zodiac_sign_name'] ?? 'N/A') . ' (House ' . ($lordData['house_number'] ?? 'N/A') . ')',
                'ascendant_lord_strength' => !empty($strengthParts) ? implode(' / ', $strengthParts) : 'N/A',
                'symbol' => $sign,
                'zodiac_characteristics' => "{$sign} ascendant ruled by {$lord}.",
                'lucky_gem' => '-',
                'day_for_fasting' => '-',
                'gayatri_mantra' => '-',
                'flagship_qualities' => '-',
                'spirituality_advice' => '-',
                'good_qualities' => '-',
                'bad_qualities' => '-',
            ]],
        ];
    }

    private function formatPlanetReport(string $planet, array $planets, array $rel = [], array $av = [], array $comb = []): array
    {
        $p = $planets[$planet] ?? null;
        if (!$p) {
            return ['status' => 404, 'response' => []];
        }

        $sign = $p['zodiac_sign_name'] ?? 'N/A';
        $lord = $p['zodiac_sign_lord'] ?? (self::SIGN_LORDS[$sign] ?? 'N/A');
        $lordData = $planets[$lord] ?? [];
        $dignityMap = collect($rel['dignities'] ?? [])->pluck('dignity', 'planet')->all();
        $dignity = $dignityMap[$planet] ?? null;
        $avastha = $av[$planet]['avastha'] ?? null;
        $isCombust = (bool) ($comb[$planet]['is_combust'] ?? false);
        $isRetro = ($p['isRetro'] ?? 'false') === 'true' || $p['isRetro'] === true;

        $afflictions = [];
        if ($isCombust) {
            $afflictions[] = 'Combust';
        }
        if ($isRetro) {
            $afflictions[] = 'Retrograde';
        }
        if ($dignity === 'NEECHA' || $dignity === 'SHATRU') {
            $afflictions[] = $dignity;
        }

        $posKeywords = array_values(array_filter([
            $p['nakshatra_name'] ?? null,
            $dignity ? "Dignity: {$dignity}" : null,
            $avastha ? "Avastha: {$avastha}" : null,
        ]));

        return [
            'status' => 200,
            'response' => [[
                'planet_location' => $sign,
                'planet_native_location' => $p['house_number'] ?? 'N/A',
                'planet_zodiac' => $sign,
                'zodiac_lord' => $lord,
                'zodiac_lord_location' => $lordData['zodiac_sign_name'] ?? 'N/A',
                'zodiac_lord_house_location' => $lordData['house_number'] ?? 'N/A',
                'general_prediction' => "{$planet} is placed in {$sign} (House " . ($p['house_number'] ?? 'N/A') . ") in " . ($p['nakshatra_name'] ?? 'N/A') . " Nakshatra (Pada " . ($p['nakshatra_pada'] ?? 'N/A') . ").",
                'planet_definitions' => "{$planet} degree: " . round((float) ($p['normDegree'] ?? 0), 2) . "°",
                'gayatri_mantra' => '-',
                'qualities_long' => "Nakshatra Lord: " . ($p['nakshatra_vimsottari_lord'] ?? 'N/A') . ($dignity ? " | Dignity: {$dignity}" : '') . ($avastha ? " | Avastha: {$avastha}" : ''),
                'qualities_short' => $isRetro ? 'Retrograde' : 'Direct',
                'affliction' => !empty($afflictions) ? implode(', ', $afflictions) : 'None',
                'personalised_prediction' => '',
                'verbal_location' => $sign . ' (House ' . ($p['house_number'] ?? 'N/A') . ')',
                'planet_zodiac_prediction' => "{$planet} in {$sign}, ruled by {$lord}" . (!empty($rel['aspects_by_planet'][$planet]) ? ', aspects houses ' . implode(', ', $rel['aspects_by_planet'][$planet]) : '') . '.',
                'character_keywords_positive' => $posKeywords,
                'character_keywords_negative' => $afflictions,
            ]],
        ];
    }

    private function offsetToTz(float $offsetHours): string
    {
        $sign = $offsetHours >= 0 ? '+' : '-';
        $abs = abs($offsetHours);
        $hours = (int) floor($abs);
        $mins = (int) round(($abs - $hours) * 60);
        return sprintf('%s%02d:%02d', $sign, $hours, $mins);
    }
}

<?php

namespace App\Services;

use App\Models\MstControl;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Adapter service for AstrologyAPI.com (https://json.astrologyapi.com/v1).
 *
 * Powers Kundali calculations & Horoscope generation when AstrologyApiKey is
 * configured and Navamsha (call_type=4) is not overriding, while leaving
 * Kundali Matching and Panchang on VedicAstroAPI.
 */
class AstrologyApiService
{
    private const BASE_URL = 'https://json.astrologyapi.com/v1';

    private const SIGN_ORDER = [
        'aries', 'taurus', 'gemini', 'cancer', 'leo', 'virgo',
        'libra', 'scorpio', 'sagittarius', 'capricorn', 'aquarius', 'pisces',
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

    private const VIMSHOTTARI_WEIGHTS = [
        'Sun' => 6, 'Moon' => 10, 'Mars' => 7, 'Rahu' => 18, 'Jupiter' => 16,
        'Saturn' => 19, 'Mercury' => 17, 'Ketu' => 7, 'Venus' => 20,
    ];

    private const VIMSHOTTARI_SEQUENCE = [
        'Sun', 'Moon', 'Mars', 'Rahu', 'Jupiter', 'Saturn', 'Mercury', 'Ketu', 'Venus',
    ];

    private const DAY_LORDS = [
        'Sunday' => 'Sun', 'Monday' => 'Moon', 'Tuesday' => 'Mars',
        'Wednesday' => 'Mercury', 'Thursday' => 'Jupiter', 'Friday' => 'Venus', 'Saturday' => 'Saturn',
    ];

    private ?string $apiKey;
    private ?string $userId;

    public function __construct()
    {
        $this->apiKey = trim((string) DB::table('systemflag')->where('name', 'AstrologyApiKey')->value('value'));
        $this->userId = trim((string) DB::table('systemflag')->where('name', 'AstrologyApiUserId')->value('value'));
    }

    /**
     * Active whenever AstrologyApiKey is set and Navamsha (type 4) is not active.
     */
    public static function isActive(): bool
    {
        if (NavamshaService::isActive()) {
            return false;
        }
        $key = trim((string) DB::table('systemflag')->where('name', 'AstrologyApiKey')->value('value'));
        return $key !== '' && $key !== 'Enter your key';
    }

    public function buildPayload($kundali): array
    {
        $d = Carbon::parse(str_replace('/', '-', (string) ($kundali->birthDate ?? 'now')));
        $t = !empty($kundali->birthTime) ? Carbon::parse((string) $kundali->birthTime) : Carbon::createFromTime(12, 0, 0);

        return [
            'day' => (int) $d->format('j'),
            'month' => (int) $d->format('n'),
            'year' => (int) $d->format('Y'),
            'hour' => (int) $t->format('G'),
            'min' => (int) $t->format('i'),
            'lat' => (float) ($kundali->latitude ?: 28.6139),
            'lon' => (float) ($kundali->longitude ?: 77.2090),
            'tzone' => is_numeric($kundali->timezone ?? null) ? (float) $kundali->timezone : 5.5,
        ];
    }

    public function request(string $endpoint, array $payload, string $lang = 'en')
    {
        $url = self::BASE_URL . '/' . ltrim($endpoint, '/');
        try {
            $res = $this->client($lang)->post($url, $payload);
            if ($res->status() === 429) {
                usleep(1200000);
                $res = $this->client($lang)->post($url, $payload);
            }
            return $res;
        } catch (\Throwable $e) {
            Log::warning("AstrologyAPI request failed [{$endpoint}]: " . $e->getMessage());
            return null;
        }
    }

    public function getPlanetDetails($kundali, string $lang = 'en'): array
    {
        $payload = $this->buildPayload($kundali);
        $res = $this->runChunkedPool([
            'planets' => ['planets/extended', $payload, $lang],
            'panchang' => ['basic_panchang', $payload, $lang],
            'astro' => ['astro_details', $payload, $lang],
        ], 6);

        return $this->formatPlanetDetails(
            $this->poolJson($res, 'planets'),
            $this->poolJson($res, 'panchang'),
            $this->poolJson($res, 'astro')
        );
    }

    public function getChartSvg($kundali, ?string $div = 'D1', string $lang = 'en', ?string $style = 'north'): string
    {
        $chartId = $this->mapChartId($div);
        $payload = $this->buildPayload($kundali);
        $payload['chartType'] = strtolower(trim((string) $style)) === 'south' ? 'south' : 'north';
        $res = $this->request("horo_chart_image/{$chartId}", $payload, $lang);
        return $this->extractSvg(($res instanceof Response && $res->successful()) ? $res->body() : '', (string) $div);
    }

    public function getChartsByStyle($kundali, array $divs, string $lang = 'en', string $style = 'north'): array
    {
        $payload = $this->buildPayload($kundali);
        $styleNorm = strtolower(trim($style)) === 'south' ? 'south' : 'north';
        $payload['chartType'] = $styleNorm;
        $specs = [];
        foreach ($divs as $div) {
            $chartId = $this->mapChartId($div);
            $specs["chart_{$div}"] = ["horo_chart_image/{$chartId}", $payload, $lang];
        }
        $pool = $this->runChunkedPool($specs, 4);
        $charts = [];
        foreach ($divs as $div) {
            $charts[$div] = $this->extractSvg($this->poolBody($pool, "chart_{$div}"), (string) $div);
        }

        $rawPlanets = [];
        $kpPlanets = [];
        $hasMissing = false;
        foreach ($charts as $svg) {
            if (!is_string($svg) || !str_contains($svg, '<svg')) {
                $hasMissing = true;
                break;
            }
        }
        if ($hasMissing) {
            $pRes = $this->request('planets/extended', $payload, $lang);
            $rawPlanets = ($pRes instanceof Response && $pRes->successful()) ? ($pRes->json() ?? []) : [];
            $kpRes = $this->request('kp_planets', $payload, $lang);
            $kpPlanets = ($kpRes instanceof Response && $kpRes->successful()) ? ($kpRes->json() ?? []) : [];
        }

        return $this->retryMissingCharts($charts, $payload, $lang, $styleNorm, $rawPlanets, $kpPlanets);
    }

    /**
     * Retry any individual divisional chart SVGs that failed inside a large parallel pool,
     * falling back to mathematically derived Vedic SVGs if AstrologyAPI rate-limits (429).
     */
    private function retryMissingCharts(
        array $charts,
        array $payload,
        string $lang,
        string $style = 'north',
        array $rawPlanets = [],
        array $kpPlanets = []
    ): array {
        $missing = [];
        foreach ($charts as $div => $svg) {
            if (!is_string($svg) || !str_contains($svg, '<svg')) {
                $missing[] = (string) $div;
            }
        }
        if (empty($missing)) {
            return $charts;
        }

        // Wait briefly for AstrologyAPI burst window to recover, then fetch missing charts gently
        sleep(2);
        foreach ($missing as $idx => $div) {
            if ($idx > 0) {
                usleep(250000);
            }
            $res = $this->request("horo_chart_image/" . $this->mapChartId($div), $payload, $lang);
            if ($res instanceof Response && $res->successful()) {
                $retried = $this->extractSvg($res->body(), $div);
                if (str_contains($retried, '<svg')) {
                    $charts[$div] = $retried;
                    continue;
                }
            }
            if (!empty($rawPlanets)) {
                $fallback = $this->buildFallbackChartSvg($div, $rawPlanets, $kpPlanets, $style);
                if (str_contains($fallback, '<svg')) {
                    $charts[$div] = $fallback;
                }
            }
        }

        return $charts;
    }

    public function getKpDetails($kundali, string $lang = 'en'): array
    {
        $payload = $this->buildPayload($kundali);
        $pool = $this->runChunkedPool([
            'kp_planets' => ['kp_planets', $payload, $lang],
            'kp_cusps' => ['kp_house_cusps', $payload, $lang],
            'kp_house_sig' => ['kp_house_significator', $payload, $lang],
            'kp_planet_sig' => ['kp_planet_significator', $payload, $lang],
        ], 6);

        return $this->formatKpBundle(
            $this->poolJson($pool, 'kp_planets'),
            $this->poolJson($pool, 'kp_cusps'),
            $this->poolJson($pool, 'kp_house_sig'),
            $this->poolJson($pool, 'kp_planet_sig')
        );
    }

    public function getAshtakvarga($kundali, string $lang = 'en'): array
    {
        $payload = $this->buildPayload($kundali);
        $res = $this->runChunkedPool([
            'sarv' => ['sarvashtak', $payload, $lang],
            'sun' => ['planet_ashtak/Sun', $payload, $lang],
        ], 6);

        return $this->formatAshtakvarga(
            $this->poolJson($res, 'sarv'),
            $this->poolJson($res, 'sun')
        );
    }

    public function getAscendantReport($kundali, string $lang = 'en'): array
    {
        $payload = $this->buildPayload($kundali);
        $res = $this->runChunkedPool([
            'asc' => ['general_ascendant_report', $payload, $lang],
            'nak' => ['general_nakshatra_report', $payload, $lang],
            'astro' => ['astro_details', $payload, $lang],
            'planets' => ['planets/extended', $payload, $lang],
            'gem' => ['basic_gem_suggestion', $payload, $lang],
            'rudra' => ['rudraksha_suggestion', $payload, $lang],
        ], 6);

        return $this->formatAscendantReport(
            $this->poolJson($res, 'asc'),
            $this->poolJson($res, 'nak'),
            $this->poolJson($res, 'astro'),
            $this->poolJson($res, 'planets'),
            $this->poolJson($res, 'gem'),
            $this->poolJson($res, 'rudra')
        );
    }

    public function getPlanetReport($kundali, string $planet, string $lang = 'en'): array
    {
        $payload = $this->buildPayload($kundali);
        $pName = ucfirst(strtolower(trim($planet)));
        $res = $this->runChunkedPool([
            'planets' => ['planets/extended', $payload, $lang],
            'house' => ["general_house_report/{$pName}", $payload, $lang],
            'rashi' => ["general_rashi_report/{$pName}", $payload, $lang],
        ], 6);

        $planets = $this->indexPlanetsByName($this->poolJson($res, 'planets'));
        return $this->formatPlanetReport(
            $pName,
            $planets,
            $this->poolJson($res, 'house'),
            $this->poolJson($res, 'rashi')
        );
    }

    public function getDasha($kundali, string $lang = 'en'): array
    {
        $payload = $this->buildPayload($kundali);
        $specs = [
            'major_vdasha' => ['major_vdasha', $payload, $lang],
            'yogini' => ['sub_yogini_dasha', $payload, $lang],
            'char_main' => ['major_chardasha', $payload, $lang],
            'char_curr' => ['current_chardasha', $payload, $lang],
        ];
        foreach (self::VIMSHOTTARI_SEQUENCE as $mLord) {
            $specs["sub_{$mLord}"] = ["sub_vdasha/{$mLord}", $payload, $lang];
        }
        $poolRes = $this->runChunkedPool($specs, 8);

        $subByLord = [];
        foreach (self::VIMSHOTTARI_SEQUENCE as $mLord) {
            $subByLord[$mLord] = $this->poolJson($poolRes, "sub_{$mLord}");
        }

        return $this->formatDashaBundle(
            $this->poolJson($poolRes, 'major_vdasha'),
            $subByLord,
            $this->poolJson($poolRes, 'yogini'),
            $this->poolJson($poolRes, 'char_main'),
            $this->poolJson($poolRes, 'char_curr')
        );
    }

    public function getDosha($kundali, string $lang = 'en'): array
    {
        $payload = $this->buildPayload($kundali);
        $res = $this->runChunkedPool([
            'manglik' => ['manglik', $payload, $lang],
            'kalsarpa' => ['kalsarpa_details', $payload, $lang],
            'pitra' => ['pitra_dosha_report', $payload, $lang],
        ], 6);

        return $this->formatDoshaBundle(
            $this->poolJson($res, 'manglik'),
            $this->poolJson($res, 'kalsarpa'),
            $this->poolJson($res, 'pitra')
        );
    }

    /**
     * Fetch complete Kundali report in the exact VedicAstroAPI composite schema.
     */
    public function getFullKundaliReport($kundali, array $divs, string $lang = 'en'): array
    {
        $payload = $this->buildPayload($kundali);
        $planetNames = ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Saturn', 'Jupiter', 'Rahu', 'Ketu'];

        $specs = [
            'planets' => ['planets/extended', $payload, $lang],
            'panchang' => ['basic_panchang', $payload, $lang],
            'astro' => ['astro_details', $payload, $lang],
            'sarv' => ['sarvashtak', $payload, $lang],
            'binna_sun' => ['planet_ashtak/Sun', $payload, $lang],
            'major_vdasha' => ['major_vdasha', $payload, $lang],
            'yogini' => ['sub_yogini_dasha', $payload, $lang],
            'char_main' => ['major_chardasha', $payload, $lang],
            'char_curr' => ['current_chardasha', $payload, $lang],
            'manglik' => ['manglik', $payload, $lang],
            'kalsarpa' => ['kalsarpa_details', $payload, $lang],
            'pitra' => ['pitra_dosha_report', $payload, $lang],
            'asc' => ['general_ascendant_report', $payload, $lang],
            'nak' => ['general_nakshatra_report', $payload, $lang],
            'gem' => ['basic_gem_suggestion', $payload, $lang],
            'rudra' => ['rudraksha_suggestion', $payload, $lang],
            'kp_planets' => ['kp_planets', $payload, $lang],
            'kp_cusps' => ['kp_house_cusps', $payload, $lang],
            'kp_house_sig' => ['kp_house_significator', $payload, $lang],
            'kp_planet_sig' => ['kp_planet_significator', $payload, $lang],
        ];

        foreach (self::VIMSHOTTARI_SEQUENCE as $mLord) {
            $specs["sub_{$mLord}"] = ["sub_vdasha/{$mLord}", $payload, $lang];
        }

        foreach ($planetNames as $pName) {
            $specs["house_{$pName}"] = ["general_house_report/{$pName}", $payload, $lang];
            $specs["rashi_{$pName}"] = ["general_rashi_report/{$pName}", $payload, $lang];
        }

        foreach ($divs as $div) {
            $chartId = $this->mapChartId($div);
            $specs["chart_{$div}"] = ["horo_chart_image/{$chartId}", $payload, $lang];
        }

        $pool = $this->runChunkedPool($specs, 4);

        $rawPlanets = $this->poolJson($pool, 'planets');
        $rawPanchang = $this->poolJson($pool, 'panchang');
        $rawAstro = $this->poolJson($pool, 'astro');
        $rawKpPlanets = $this->poolJson($pool, 'kp_planets');
        $indexedPlanets = $this->indexPlanetsByName($rawPlanets);

        $charts = [];
        foreach ($divs as $div) {
            $charts[$div] = $this->extractSvg($this->poolBody($pool, "chart_{$div}"), $div);
        }
        $charts = $this->retryMissingCharts($charts, $payload, $lang, 'north', $rawPlanets, $rawKpPlanets);

        $ashBundle = $this->formatAshtakvarga(
            $this->poolJson($pool, 'sarv'),
            $this->poolJson($pool, 'binna_sun')
        );

        $subByLord = [];
        foreach (self::VIMSHOTTARI_SEQUENCE as $mLord) {
            $subByLord[$mLord] = $this->poolJson($pool, "sub_{$mLord}");
        }

        $dashaBundle = $this->formatDashaBundle(
            $this->poolJson($pool, 'major_vdasha'),
            $subByLord,
            $this->poolJson($pool, 'yogini'),
            $this->poolJson($pool, 'char_main'),
            $this->poolJson($pool, 'char_curr')
        );

        $doshaBundle = $this->formatDoshaBundle(
            $this->poolJson($pool, 'manglik'),
            $this->poolJson($pool, 'kalsarpa'),
            $this->poolJson($pool, 'pitra')
        );

        $planetReports = [];
        $houseReportsByPlanet = [];
        $rashiReportsByPlanet = [];
        foreach ($planetNames as $pName) {
            $hData = $this->poolJson($pool, "house_{$pName}");
            $rData = $this->poolJson($pool, "rashi_{$pName}");
            $houseReportsByPlanet[$pName] = $hData;
            $rashiReportsByPlanet[$pName] = $rData;
            $planetReports[$pName] = $this->formatPlanetReport($pName, $indexedPlanets, $hData, $rData);
        }

        $personal = $this->buildHousePredictions(
            $indexedPlanets,
            $rawAstro,
            $this->poolJson($pool, 'asc'),
            $houseReportsByPlanet,
            $rashiReportsByPlanet
        );

        $kpBundle = $this->formatKpBundle(
            $this->poolJson($pool, 'kp_planets'),
            $this->poolJson($pool, 'kp_cusps'),
            $this->poolJson($pool, 'kp_house_sig'),
            $this->poolJson($pool, 'kp_planet_sig')
        );

        return [
            'message' => 'Kundali Report Fetched Successfully',
            'recordList' => $kundali,
            'personal' => ['status' => 200, 'response' => $personal],
            'ashtakvarga' => $ashBundle['ashtakvarga'],
            'binnashtakvarga' => $ashBundle['binnashtakvarga'],
            'planet' => $this->formatPlanetDetails($rawPlanets, $rawPanchang, $rawAstro),
            'charts' => $charts,
            'kpPlanets' => $kpBundle['kpPlanets'],
            'kpHouseCusps' => $kpBundle['kpHouseCusps'],
            'kpHouseSignificator' => $kpBundle['kpHouseSignificator'],
            'kpPlanetSignificator' => $kpBundle['kpPlanetSignificator'],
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
            'ascendantReport' => $this->formatAscendantReport(
                $this->poolJson($pool, 'asc'),
                $this->poolJson($pool, 'nak'),
                $rawAstro,
                $rawPlanets,
                $this->poolJson($pool, 'gem'),
                $this->poolJson($pool, 'rudra')
            ),
            'planetReport' => $planetReports,
            'status' => 200,
        ];
    }

    /**
     * Fetch horoscope rows (daily, weekly, monthly-as-yearly) mapped to the horoscopes DB schema.
     */
    public function fetchHoroscopeBatch(string $period, array $zodiacMap, array $langs, ?array $weekRange = null): array
    {
        $specs = [];
        foreach ($zodiacMap as $idx => $signName) {
            $slug = strtolower($signName);
            $ep = match ($period) {
                'daily' => "sun_sign_prediction/daily/{$slug}",
                'weekly' => "horoscope_prediction/weekly/{$slug}",
                default => "horoscope_prediction/monthly/{$slug}",
            };
            foreach ($langs as $lang) {
                $specs["{$idx}_{$lang}"] = [$ep, ['timezone' => 5.5], $lang];
            }
        }

        $responses = $this->runChunkedPool($specs, 6);

        $rows = [];
        $today = date('Y-m-d');

        foreach ($zodiacMap as $idx => $signName) {
            foreach ($langs as $lang) {
                $resp = $responses["{$idx}_{$lang}"] ?? null;
                if (!$resp || !$resp instanceof \Illuminate\Http\Client\Response || !$resp->successful()) {
                    continue;
                }
                $json = $resp->json();
                if (empty($json['status']) || empty($json['prediction'])) {
                    continue;
                }

                $pred = $json['prediction'];
                if ($period === 'daily' && is_array($pred)) {
                    $summary = implode("\n\n", array_filter([
                        !empty($pred['personal_life']) ? 'Personal Life: ' . $pred['personal_life'] : null,
                        !empty($pred['profession']) ? 'Profession: ' . $pred['profession'] : null,
                        !empty($pred['health']) ? 'Health: ' . $pred['health'] : null,
                        !empty($pred['emotions']) ? 'Emotions: ' . $pred['emotions'] : null,
                        !empty($pred['travel']) ? 'Travel: ' . $pred['travel'] : null,
                        !empty($pred['luck']) ? 'Luck: ' . $pred['luck'] : null,
                    ]));
                    $rows[] = $this->buildHoroscopeRow($signName, $lang, $summary, config('constants.DAILY_HORSCOPE'), $today, null, null, null, $pred);
                } elseif ($period === 'weekly') {
                    $summary = is_array($pred) ? implode("\n\n", $pred) : (string) $pred;
                    $rows[] = $this->buildHoroscopeRow(
                        $signName,
                        $lang,
                        $summary,
                        config('constants.WEEKLY_HORSCOPE'),
                        $today,
                        $weekRange['startdate'] ?? null,
                        $weekRange['enddate'] ?? null
                    );
                } else {
                    $summary = is_array($pred) ? implode("\n\n", $pred) : (string) $pred;
                    $monthLabel = $json['prediction_month'] ?? date('F Y');
                    $rows[] = $this->buildHoroscopeRow(
                        $signName,
                        $lang,
                        $summary,
                        config('constants.YEARLY_HORSCOPE'),
                        $today,
                        date('Y-01-01'),
                        date('Y-12-31'),
                        $monthLabel
                    );
                }
            }
        }

        return $rows;
    }

    private function buildHoroscopeRow(
        string $signName,
        string $lang,
        string $botResponse,
        $type,
        string $date,
        ?string $startDate,
        ?string $endDate,
        ?string $monthRange = null,
        array $dailyPred = []
    ): array {
        $row = [
            'zodiac' => $signName,
            'total_score' => 0,
            'lucky_color' => '',
            'lucky_color_code' => '',
            'lucky_number' => $monthRange !== null ? '' : '[]',
            'physique' => 0,
            'status' => 0,
            'finances' => 0,
            'relationship' => 0,
            'career' => 0,
            'travel' => 0,
            'family' => 0,
            'friends' => 0,
            'health' => 0,
            'bot_response' => $botResponse,
            'date' => $date,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'type' => $type,
            'langcode' => $lang,
            'created_at' => now(),
            'updated_at' => now(),
        ];

        $row['health_remark'] = $dailyPred['health'] ?? '';
        $row['career_remark'] = $dailyPred['profession'] ?? '';
        $row['relationship_remark'] = $dailyPred['personal_life'] ?? '';
        $row['travel_remark'] = $dailyPred['travel'] ?? '';
        $row['family_remark'] = $dailyPred['emotions'] ?? '';
        $row['friends_remark'] = '';
        $row['finances_remark'] = '';
        $row['status_remark'] = $dailyPred['luck'] ?? '';

        if ($monthRange !== null) {
            $row['month_range'] = $monthRange;
        }

        return $row;
    }

    private function formatPlanetDetails(array $planets, array $pan, array $astro): array
    {
        $idMap = [
            0 => 'Sun', 1 => 'Moon', 2 => 'Mars', 3 => 'Mercury',
            4 => 'Jupiter', 5 => 'Venus', 6 => 'Saturn', 7 => 'Rahu',
            8 => 'Ketu', 9 => 'Ascendant',
        ];
        $response = [];
        $idx = 0;
        foreach ($planets as $p) {
            $id = isset($p['id']) ? (int) $p['id'] : null;
            $rawName = (string) ($p['name'] ?? '');
            $enName = ($id !== null && isset($idMap[$id])) ? $idMap[$id] : ucfirst(strtolower($rawName));
            $displayName = $rawName !== '' ? trim($rawName) : $enName;
            $response[$idx++] = [
                'name' => self::PLANET_SHORT_NAMES[$enName] ?? mb_substr($displayName, 0, 2, 'UTF-8'),
                'full_name' => $displayName,
                'local_degree' => round((float) ($p['normDegree'] ?? 0), 4),
                'global_degree' => round((float) ($p['fullDegree'] ?? 0), 4),
                'rasi_no' => $p['sign_id'] ?? (array_search(strtolower((string) ($p['sign'] ?? '')), self::SIGN_ORDER, true) + 1 ?: null),
                'zodiac' => $p['sign'] ?? 'N/A',
                'house' => $p['house'] ?? null,
                'nakshatra' => $p['nakshatra'] ?? 'N/A',
                'nakshatra_lord' => $p['nakshatraLord'] ?? '',
                'nakshatra_pada' => $p['nakshatra_pad'] ?? null,
                'retro' => ($p['isRetro'] ?? 'false') === 'true' || $p['isRetro'] === true,
                'is_combust' => (bool) ($p['is_planet_set'] ?? false),
            ];
        }

        $dayName = $pan['day'] ?? 'N/A';
        $moonData = $this->indexPlanetsByName($planets)['Moon'] ?? [];
        $rasi = $astro['sign'] ?? ($moonData['sign'] ?? 'N/A');
        $nakshatra = $astro['Naksahtra'] ?? ($pan['nakshatra'] ?? ($moonData['nakshatra'] ?? 'N/A'));
        $response['rasi'] = $rasi;
        $response['nakshatra'] = $nakshatra;
        $response['avakhada'] = [
            'varna' => $astro['Varna'] ?? '-',
            'vashya' => $astro['Vashya'] ?? '-',
            'yoni' => $astro['Yoni'] ?? '-',
            'gan' => $astro['Gan'] ?? '-',
            'nadi' => $astro['Nadi'] ?? '-',
            'sign' => $rasi ?: '-',
            'sign_lord' => $astro['SignLord'] ?? (self::SIGN_LORDS[$rasi] ?? '-'),
            'nakshatra' => $nakshatra ?: '-',
            'nakshatra_lord' => $astro['NaksahtraLord'] ?? ($moonData['nakshatraLord'] ?? '-'),
            'charan' => $astro['Charan'] ?? ($moonData['nakshatra_pad'] ?? '-'),
            'yog' => $astro['Yog'] ?? ($pan['yog'] ?? '-'),
            'karan' => $astro['Karan'] ?? ($pan['karan'] ?? '-'),
            'tithi' => $astro['Tithi'] ?? ($pan['tithi'] ?? '-'),
            'yunja' => $astro['yunja'] ?? '-',
            'tatva' => $astro['tatva'] ?? '-',
            'name_alphabet' => $astro['name_alphabet'] ?? '-',
            'paya' => $astro['paya'] ?? '-',
            'ascendant' => $astro['ascendant'] ?? '-',
            'ascendant_lord' => $astro['ascendant_lord'] ?? '-',
        ];
        $response['panchang'] = [
            'tithi' => $pan['tithi'] ?? ($astro['Tithi'] ?? 'N/A'),
            'yoga' => $pan['yog'] ?? ($astro['Yog'] ?? 'N/A'),
            'karana' => $pan['karan'] ?? ($astro['Karan'] ?? 'N/A'),
            'sunrise_at_birth' => $pan['vedic_sunrise'] ?? ($pan['sunrise'] ?? 'N/A'),
            'sunset_at_birth' => $pan['vedic_sunset'] ?? ($pan['sunset'] ?? 'N/A'),
            'ayanamsa_name' => 'Lahiri',
            'hora_lord' => self::DAY_LORDS[$dayName] ?? 'N/A',
            'day_lord' => self::DAY_LORDS[$dayName] ?? 'N/A',
            'day_of_birth' => $dayName,
        ];

        return ['status' => 200, 'response' => $response];
    }

    private function formatAshtakvarga(array $sarv, array $binnaSun): array
    {
        $sarvPts = $sarv['ashtak_points'] ?? [];
        $planetCols = ['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn'];
        $points = [];
        $totals = [];

        foreach ($planetCols as $pl) {
            $k = strtolower($pl);
            $row = [];
            foreach (self::SIGN_ORDER as $sign) {
                $row[] = (int) ($sarvPts[$sign][$k] ?? 0);
            }
            $points[] = $row;
        }
        foreach (self::SIGN_ORDER as $sign) {
            $totals[] = (int) ($sarvPts[$sign]['total'] ?? 0);
        }

        $binnaPts = $binnaSun['ashtak_points'] ?? [];
        $binnaResp = [];
        foreach (array_merge($planetCols, ['Ascendant']) as $col) {
            $k = strtolower($col);
            $colRows = [];
            foreach (self::SIGN_ORDER as $sign) {
                $colRows[] = (int) ($binnaPts[$sign][$k] ?? 0);
            }
            $binnaResp[$col] = $colRows;
        }

        return [
            'ashtakvarga' => [
                'status' => !empty($sarvPts) ? 200 : 502,
                'response' => [
                    'ashtakvarga_order' => $planetCols,
                    'ashtakvarga_points' => $points,
                    'ashtakvarga_total' => $totals,
                ],
            ],
            'binnashtakvarga' => [
                'status' => !empty($binnaPts) ? 200 : 502,
                'response' => $binnaResp,
            ],
        ];
    }

    private function formatDashaBundle(array $majors, array $subByLord, array $yogini, array $charMain, array $charCurr): array
    {
        $mahadasha = [];
        $mahadashaOrder = [];
        $predictions = [];
        $antardashas = [];
        $antardashaOrder = [];
        $paryantardasha = [];
        $paryantardashaOrder = [];

        foreach ($majors as $m) {
            $lord = $m['planet'] ?? '';
            $start = trim((string) ($m['start'] ?? ''));
            $end = trim((string) ($m['end'] ?? ''));
            $mahadasha[] = $lord;
            $mahadashaOrder[] = "{$start} to {$end}";
            $predictions[] = [
                'dasha' => $lord,
                'dasha_start_year' => $this->extractYear($start),
                'dasha_end_year' => $this->extractYear($end),
                'prediction' => "{$lord} Mahadasha runs from {$start} to {$end}.",
                'planet_in_zodiac' => $lord,
            ];

            $mAntars = [];
            $mAntarOrders = [];
            $mParys = [];
            $mParyOrders = [];

            foreach ($subByLord[$lord] ?? [] as $a) {
                $aLord = $a['planet'] ?? '';
                $aStart = trim((string) ($a['start'] ?? ''));
                $aEnd = trim((string) ($a['end'] ?? ''));
                $mAntars[] = "{$lord}/{$aLord}";
                $mAntarOrders[] = "{$aStart} to {$aEnd}";

                [$pNames, $pDates] = $this->computePratyantardasha($lord, $aLord, $aStart, $aEnd);
                $mParys[] = $pNames;
                $mParyOrders[] = $pDates;
            }

            $antardashas[] = $mAntars;
            $antardashaOrder[] = $mAntarOrders;
            $paryantardasha[] = $mParys;
            $paryantardashaOrder[] = $mParyOrders;
        }

        $yogList = [];
        $yogLords = [];
        $yogEnds = [];
        $yogSub = [];

        foreach ($yogini as $y) {
            $maj = $y['major_dasha'] ?? [];
            $yName = $maj['dasha_name'] ?? '';
            $yogList[] = $yName;
            $yogLords[] = $yName;
            $yogEnds[] = $maj['end_date'] ?? '';

            $subNames = [];
            $subEnds = [];
            foreach ($y['sub_dasha'] ?? [] as $sd) {
                $subNames[] = $sd['dasha_name'] ?? '';
                $subEnds[] = $sd['end_date'] ?? '';
            }
            $yogSub[] = [
                'main_dasha' => $yName,
                'main_dasha_lord' => $yName,
                'sub_dasha_start_date' => $maj['start_date'] ?? '',
                'sub_dasha_list' => $subNames,
                'sub_dasha_end_dates' => $subEnds,
            ];
        }

        $charMainSigns = array_map(fn ($c) => $c['sign_name'] ?? '', $charMain);
        $charMainStart = array_map(fn ($c) => $c['start_date'] ?? '', $charMain);
        $charMainEnd = array_map(fn ($c) => $c['end_date'] ?? '', $charMain);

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
            'charDashaCurrent' => [
                'status' => 200,
                'response' => [
                    'main_dasha' => $charCurr['major_dasha']['sign_name'] ?? '',
                    'sub_dasha' => $charCurr['sub_dasha']['sign_name'] ?? '',
                    'sub_sub_dasha' => $charCurr['sub_sub_dasha']['sign_name'] ?? '',
                    'start_date' => $charCurr['sub_sub_dasha']['start_date'] ?? '',
                    'end_date' => $charCurr['sub_sub_dasha']['end_date'] ?? '',
                ],
            ],
            'charDashaMain' => [
                'status' => 200,
                'response' => [
                    'dasha_list' => $charMainSigns,
                    'start_date' => $charMainStart,
                    'end_date' => $charMainEnd,
                ],
            ],
            'yoginiDashaMain' => [
                'status' => 200,
                'response' => [
                    'dasha_list' => $yogList,
                    'dasha_lord_list' => $yogLords,
                    'dasha_end_dates' => $yogEnds,
                ],
            ],
            'yoginiDashaSub' => [
                'status' => 200,
                'response' => $yogSub,
            ],
            'paryantarDasha' => [
                'status' => 200,
                'response' => [
                    'paryantardasha' => $paryantardasha,
                    'paryantardasha_order' => $paryantardashaOrder,
                ],
            ],
        ];
    }

    private function formatDoshaBundle(array $manglik, array $kalsarpa, array $pitra): array
    {
        $isMangal = (bool) ($manglik['is_present'] ?? false);
        $pct = (float) ($manglik['percentage_manglik_present'] ?? 0);
        $aspects = array_values(array_merge(
            $manglik['manglik_present_rule']['based_on_house'] ?? [],
            $manglik['manglik_present_rule']['based_on_aspect'] ?? [],
            $manglik['manglik_cancel_rule'] ?? []
        ));
        $mangalMsg = $manglik['manglik_report'] ?? ($isMangal ? "Manglik Dosha ({$pct}%)" : 'No Manglik Dosha present.');

        $mangalPayload = [
            'status' => 200,
            'response' => [
                'is_dosha_present' => $isMangal,
                'factors' => $aspects,
                'aspects' => $aspects,
                'percentage_present' => $pct,
                'bot_response' => $mangalMsg,
            ],
        ];

        $ksPresent = (bool) ($kalsarpa['present'] ?? false);
        $kaalsarp = [
            'status' => 200,
            'response' => [
                'is_dosha_present' => $ksPresent,
                'bot_response' => $kalsarpa['one_line'] ?? ($ksPresent ? 'Kaal Sarp Dosha is present.' : 'No Kaal Sarp Dosha detected.'),
                'remedies' => $kalsarpa['report']['remedies'] ?? [],
            ],
        ];

        $pitraPresent = (bool) ($pitra['is_pitri_dosha_present'] ?? false);
        $pitraDosh = [
            'status' => 200,
            'response' => [
                'is_dosha_present' => $pitraPresent,
                'bot_response' => $pitra['conclusion'] ?? ($pitraPresent ? 'Pitra Dosha detected.' : 'No Pitra Dosha detected.'),
            ],
        ];

        return [
            'mangalDosh' => $mangalPayload,
            'kaalsarpDosh' => $kaalsarp,
            'manglikDosh' => $mangalPayload,
            'pitraDosh' => $pitraDosh,
            'papasamayaDosh' => [
                'status' => 200,
                'response' => ['rahu_papa' => 0, 'sun_papa' => 0, 'saturn_papa' => 0, 'mars_papa' => 0],
            ],
        ];
    }

    private function formatAscendantReport(array $asc, array $nak, array $astro, array $rawPlanets, array $gem = [], array $rudra = []): array
    {
        $planets = $this->indexPlanetsByName($rawPlanets);
        $sign = $asc['asc_report']['ascendant'] ?? ($astro['ascendant'] ?? 'N/A');
        $lord = $astro['ascendant_lord'] ?? (self::SIGN_LORDS[$sign] ?? 'N/A');
        $lordData = $planets[$lord] ?? [];

        $lifeGem = $gem['LIFE']['name'] ?? null;
        $luckyGem = $gem['LUCKY']['name'] ?? null;
        $gemsText = implode(' / ', array_filter([$lifeGem, $luckyGem]));
        $fastDay = $gem['LIFE']['wear_day'] ?? '';
        $rudraText = $rudra['recommend'] ?? ($rudra['name'] ?? '');
        $familyNak = !empty($nak['family']) ? implode(' ', (array) $nak['family']) : '';

        return [
            'status' => 200,
            'response' => [[
                'ascendant' => $sign,
                'ascendant_lord' => $lord,
                'ascendant_lord_location' => $lordData['sign'] ?? 'N/A',
                'ascendant_lord_house_location' => $lordData['house'] ?? 'N/A',
                'general_prediction' => $asc['asc_report']['report'] ?? '',
                'personalised_prediction' => !empty($nak['character']) ? implode(' ', (array) $nak['character']) : '',
                'verbal_location' => ($lordData['sign'] ?? 'N/A') . ' (House ' . ($lordData['house'] ?? 'N/A') . ')',
                'ascendant_lord_strength' => $lordData['planet_awastha'] ?? '',
                'symbol' => $sign,
                'zodiac_characteristics' => !empty($nak['physical']) ? implode(' ', (array) $nak['physical']) : '',
                'lucky_gem' => $gemsText ?: '-',
                'day_for_fasting' => $fastDay ?: '-',
                'gayatri_mantra' => !empty($gem['LIFE']['gem_deity']) ? ('Deity: ' . $gem['LIFE']['gem_deity']) : '-',
                'flagship_qualities' => trim(($astro['Varna'] ?? '') . (!empty($astro['Gan']) ? ' / ' . $astro['Gan'] : '')) ?: '-',
                'spirituality_advice' => $rudraText ?: ($familyNak ?: '-'),
                'good_qualities' => !empty($nak['education']) ? implode(' ', (array) $nak['education']) : '-',
                'bad_qualities' => !empty($nak['health']) ? implode(' ', (array) $nak['health']) : '-',
            ]],
        ];
    }

    private function formatPlanetReport(string $planet, array $planets, array $house, array $rashi): array
    {
        $p = $planets[$planet] ?? null;
        if (!$p) {
            return ['status' => 404, 'response' => []];
        }

        $sign = $p['sign'] ?? 'N/A';
        $lord = $p['signLord'] ?? (self::SIGN_LORDS[$sign] ?? 'N/A');
        $lordData = $planets[$lord] ?? [];
        $isCombust = (bool) ($p['is_planet_set'] ?? false);
        $isRetro = ($p['isRetro'] ?? 'false') === 'true' || $p['isRetro'] === true;

        $afflictions = [];
        if ($isCombust) {
            $afflictions[] = 'Combust';
        }
        if ($isRetro) {
            $afflictions[] = 'Retrograde';
        }

        $rawHouse = isset($house['house_report']) ? trim(strip_tags((string) $house['house_report'])) : '';
        $isMissingHouse = $rawHouse === '' || strcasecmp($rawHouse, 'Not available') === 0;
        $houseText = !$isMissingHouse
            ? $rawHouse
            : "{$planet} is placed in {$sign} (House " . ($p['house'] ?? 'N/A') . '), Nakshatra ' . ($p['nakshatra'] ?? 'N/A') . ' (Pada ' . ($p['nakshatra_pad'] ?? '-') . '), ruled by ' . ($p['nakshatraLord'] ?? $lord) . '.';

        $rawRashi = isset($rashi['rashi_report']) ? trim(strip_tags((string) $rashi['rashi_report'])) : '';
        $rashiText = $rawRashi !== ''
            ? $rawRashi
            : "{$planet} in {$sign}, sign lord {$lord} placed in " . ($lordData['sign'] ?? 'N/A') . ' (House ' . ($lordData['house'] ?? 'N/A') . ').';

        $personalSummary = "{$planet} in House " . ($p['house'] ?? 'N/A') . " ({$sign}), Awastha: " . ($p['planet_awastha'] ?? 'Normal') . ', Nakshatra: ' . ($p['nakshatra'] ?? 'N/A') . ' (' . ($p['nakshatraLord'] ?? 'N/A') . ').';

        return [
            'status' => 200,
            'response' => [[
                'planet_considered' => $planet,
                'planet_location' => (int) ($p['house'] ?? 0),
                'planet_native_location' => (int) ($p['house'] ?? 0),
                'planet_zodiac' => $sign,
                'zodiac_lord' => $lord,
                'zodiac_lord_location' => $lordData['sign'] ?? 'N/A',
                'zodiac_lord_house_location' => (int) ($lordData['house'] ?? 0),
                'general_prediction' => $houseText,
                'zodiac_lord_strength' => $lordData['planet_awastha'] ?? 'Normal',
                'planet_strength' => $p['planet_awastha'] ?? 'Normal',
                'planet_definitions' => "{$planet} degree: " . round((float) ($p['normDegree'] ?? 0), 2) . '° | Nakshatra: ' . ($p['nakshatra'] ?? 'N/A'),
                'gayatri_mantra' => '-',
                'qualities_long' => 'Awastha: ' . ($p['planet_awastha'] ?? 'Normal') . ' | Nakshatra Lord: ' . ($p['nakshatraLord'] ?? 'N/A'),
                'qualities_short' => $isRetro ? 'Retrograde' : 'Direct',
                'affliction' => !empty($afflictions) ? implode(', ', $afflictions) : 'None',
                'personalised_prediction' => $personalSummary,
                'verbal_location' => $sign . ' (House ' . ($p['house'] ?? 'N/A') . ')',
                'planet_zodiac_prediction' => $rashiText,
                'character_keywords_positive' => array_values(array_filter([
                    $p['nakshatra'] ?? null,
                    $p['planet_awastha'] ?? null,
                ])),
                'character_keywords_negative' => $afflictions,
            ]],
        ];
    }

    /**
     * Build dynamic, chart-specific 12-house predictions using AstrologyAPI
     * ascendant, house, and rashi reports plus exact house-sign lordships.
     */
    private function buildHousePredictions(
        array $indexedPlanets,
        array $rawAstro,
        array $ascReport,
        array $houseReportsByPlanet,
        array $rashiReportsByPlanet
    ): array {
        $houseFocusMap = [
            1 => 'Self, Personality, Vitality & Life Direction',
            2 => 'Wealth, Family, Speech & Accumulated Resources',
            3 => 'Courage, Siblings, Communication & Short Journeys',
            4 => 'Home, Mother, Emotional Peace & Property',
            5 => 'Intelligence, Creativity, Children & Romance',
            6 => 'Health, Daily Work, Service & Overcoming Obstacles',
            7 => 'Marriage, Partnerships, Spouse & Public Dealings',
            8 => 'Transformation, Longevity, Research & Shared Assets',
            9 => 'Fortune, Dharma, Higher Learning & Long Travels',
            10 => 'Career, Karma, Authority & Public Reputation',
            11 => 'Gains, Fulfillment of Desires, Network & Income',
            12 => 'Expenses, Spirituality, Solitude & Foreign Connections',
        ];

        $zodiacNames = array_keys(self::SIGN_LORDS);
        $ascSign = (string) ($indexedPlanets['Ascendant']['sign'] ?? ($rawAstro['ascendant'] ?? ''));
        $ascIdx = array_search(strtolower(trim($ascSign)), self::SIGN_ORDER, true);

        $cleanReport = static function (?array $payload, string $key): string {
            if (empty($payload[$key])) {
                return '';
            }
            $text = trim(strip_tags((string) $payload[$key]));
            if ($text === '' || strcasecmp($text, 'Not available') === 0) {
                return '';
            }
            return $text;
        };

        $vedicPlanets = ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Saturn', 'Jupiter', 'Rahu', 'Ketu'];

        $personal = [];
        for ($h = 1; $h <= 12; $h++) {
            $paragraphs = [];
            $houseSign = ($ascIdx !== false) ? ($zodiacNames[($ascIdx + $h - 1) % 12] ?? null) : null;
            $houseLord = $houseSign ? (self::SIGN_LORDS[$houseSign] ?? null) : null;
            $focus = $houseFocusMap[$h] ?? "House {$h}";

            $occupants = [];
            foreach ($vedicPlanets as $name) {
                $pData = $indexedPlanets[$name] ?? null;
                if ($pData && (int) ($pData['house'] ?? 0) === $h) {
                    $occupants[$name] = $pData;
                }
            }

            if ($houseSign && $houseLord) {
                $lordData = $indexedPlanets[$houseLord] ?? [];
                $lordHouse = $lordData['house'] ?? null;
                $lordSign = $lordData['sign'] ?? null;
                $lordPlacement = ($lordHouse && $lordSign)
                    ? "{$houseLord} is placed in House {$lordHouse} ({$lordSign})"
                    : "ruled by {$houseLord}";

                $occupantNames = !empty($occupants)
                    ? implode(', ', array_keys($occupants))
                    : 'No occupying planets';

                $paragraphs[] = "House {$h} ({$houseSign} | Focus: {$focus}) — Lord {$lordPlacement}. Occupants: {$occupantNames}.";
            }

            if ($h === 1) {
                $ascText = trim(strip_tags((string) ($ascReport['asc_report']['report'] ?? '')));
                if ($ascText !== '' && strcasecmp($ascText, 'Not available') !== 0) {
                    $paragraphs[] = $ascText;
                }
            }

            $hasDetailedPlanetReport = false;
            if (!empty($occupants)) {
                foreach ($occupants as $pName => $pData) {
                    $hText = $cleanReport($houseReportsByPlanet[$pName] ?? [], 'house_report');
                    $rText = $cleanReport($rashiReportsByPlanet[$pName] ?? [], 'rashi_report');

                    if ($hText !== '') {
                        $paragraphs[] = "{$pName} in House {$h}: {$hText}";
                        $hasDetailedPlanetReport = true;
                    } elseif ($rText !== '') {
                        $paragraphs[] = "{$pName} in {$pData['sign']} (House {$h}): {$rText}";
                        $hasDetailedPlanetReport = true;
                    } else {
                        $nak = $pData['nakshatra'] ?? 'N/A';
                        $awastha = $pData['planet_awastha'] ?? 'Normal';
                        $paragraphs[] = "{$pName} is positioned in House {$h} in {$pData['sign']} (Nakshatra: {$nak}, Awastha: {$awastha}).";
                    }
                }
            }

            if (!$hasDetailedPlanetReport && $houseLord && isset($indexedPlanets[$houseLord])) {
                $lordData = $indexedPlanets[$houseLord];
                $lordHouse = $lordData['house'] ?? null;
                $lordSign = $lordData['sign'] ?? null;
                $lordAwastha = $lordData['planet_awastha'] ?? 'Normal';
                $lordNak = $lordData['nakshatra'] ?? 'N/A';

                $paragraphs[] = empty($occupants)
                    ? "Because no planet sits directly in House {$h}, its results are channeled through its lord {$houseLord} in House {$lordHouse} ({$lordSign}, Nakshatra {$lordNak}, Awastha: {$lordAwastha}), connecting {$focus} with House {$lordHouse} matters."
                    : "The House {$h} lord {$houseLord} sits in House {$lordHouse} ({$lordSign}, Nakshatra {$lordNak}, Awastha: {$lordAwastha}), shaping the expression of {$focus} through House {$lordHouse}.";

                $lordHouseText = $cleanReport($houseReportsByPlanet[$houseLord] ?? [], 'house_report');
                $lordRashiText = $cleanReport($rashiReportsByPlanet[$houseLord] ?? [], 'rashi_report');
                if ($lordHouseText !== '') {
                    $paragraphs[] = "{$houseLord} (Lord of House {$h}) in House {$lordHouse}: {$lordHouseText}";
                } elseif ($lordRashiText !== '') {
                    $paragraphs[] = "{$houseLord} (Lord of House {$h}) in {$lordSign}: {$lordRashiText}";
                }
            }

            if (empty($paragraphs)) {
                $paragraphs[] = "House {$h} governs {$focus} in your birth chart.";
            }

            $personal[] = [
                'personalised_prediction' => implode("\n\n", $paragraphs),
            ];
        }

        return $personal;
    }

    private function formatKpBundle(array $kpPlanets, array $kpCusps, array $kpHouseSig, array $kpPlanetSig): array
    {
        $mapKpRow = function (array $row): array {
            $signLord = $row['sign_lord'] ?? ($row['signLord'] ?? null);
            $nakshatraLord = $row['nakshatra_lord'] ?? ($row['nakshatraLord'] ?? null);
            $subLord = $row['sub_lord'] ?? ($row['subLord'] ?? null);
            $subSubLord = $row['sub_sub_lord'] ?? ($row['subSubLord'] ?? null);
            $planetName = $row['planet_name'] ?? ($row['name'] ?? ($row['full_name'] ?? null));

            if ($signLord !== null) {
                $row['sign_lord'] = $signLord;
                $row['signLord'] = $signLord;
            }
            if ($nakshatraLord !== null) {
                $row['nakshatra_lord'] = $nakshatraLord;
                $row['nakshatraLord'] = $nakshatraLord;
            }
            if ($subLord !== null) {
                $row['sub_lord'] = $subLord;
                $row['subLord'] = $subLord;
            }
            if ($subSubLord !== null) {
                $row['sub_sub_lord'] = $subSubLord;
                $row['subSubLord'] = $subSubLord;
            }
            if ($planetName !== null) {
                $row['planet_name'] = $planetName;
                $row['name'] = $row['name'] ?? $planetName;
                $row['full_name'] = $row['full_name'] ?? $planetName;
            }
            if (isset($row['degree'])) {
                $row['global_degree'] = $row['global_degree'] ?? $row['degree'];
            }
            if (isset($row['norm_degree'])) {
                $row['local_degree'] = $row['local_degree'] ?? $row['norm_degree'];
            }
            if (isset($row['house_id'])) {
                $row['house'] = $row['house'] ?? $row['house_id'];
            }
            if (isset($row['cusp_full_degree'])) {
                $row['global_degree'] = $row['global_degree'] ?? $row['cusp_full_degree'];
                $row['degree'] = $row['degree'] ?? $row['cusp_full_degree'];
            }
            return $row;
        };

        $planetsOut = array_map(fn ($item) => is_array($item) ? $mapKpRow($item) : $item, array_values($kpPlanets));
        $cuspsOut = array_map(fn ($item) => is_array($item) ? $mapKpRow($item) : $item, array_values($kpCusps));

        return [
            'kpPlanets' => [
                'status' => !empty($planetsOut) ? 200 : 404,
                'response' => $planetsOut,
            ],
            'kpHouseCusps' => [
                'status' => !empty($cuspsOut) ? 200 : 404,
                'response' => $cuspsOut,
            ],
            'kpHouseSignificator' => [
                'status' => !empty($kpHouseSig) ? 200 : 404,
                'response' => array_values($kpHouseSig),
            ],
            'kpPlanetSignificator' => [
                'status' => !empty($kpPlanetSig) ? 200 : 404,
                'response' => array_values($kpPlanetSig),
            ],
        ];
    }

    private function computePratyantardasha(string $mLord, string $aLord, string $startStr, string $endStr): array
    {
        $names = [];
        $orders = [];
        $startTs = $this->parseDashaTimestamp($startStr);
        $endTs = $this->parseDashaTimestamp($endStr);
        $idx = array_search($aLord, self::VIMSHOTTARI_SEQUENCE, true);
        if ($idx === false) {
            $idx = 0;
        }

        $cursor = $startTs;
        $span = max(0, $endTs - $startTs);
        $count = count(self::VIMSHOTTARI_SEQUENCE);

        for ($i = 0; $i < $count; $i++) {
            $pLord = self::VIMSHOTTARI_SEQUENCE[($idx + $i) % $count];
            $weight = (self::VIMSHOTTARI_WEIGHTS[$pLord] ?? 10) / 120;
            $next = ($i === $count - 1) ? $endTs : (int) round($cursor + ($span * $weight));
            $names[] = "{$mLord}/{$aLord}/{$pLord}";
            $orders[] = date('d-m-Y', $cursor) . ' to ' . date('d-m-Y', $next);
            $cursor = $next;
        }

        return [$names, $orders];
    }

    private function parseDashaTimestamp(string $raw): int
    {
        $normalized = preg_replace('/\s+/', ' ', trim($raw));
        $ts = strtotime((string) $normalized);
        return $ts !== false ? $ts : time();
    }

    private function extractYear(string $raw): string
    {
        if (preg_match('/(\d{4})/', $raw, $m)) {
            return $m[1];
        }
        return '';
    }

    private function indexPlanetsByName(array $planets): array
    {
        $idMap = [
            0 => 'Sun', 1 => 'Moon', 2 => 'Mars', 3 => 'Mercury',
            4 => 'Jupiter', 5 => 'Venus', 6 => 'Saturn', 7 => 'Rahu',
            8 => 'Ketu', 9 => 'Ascendant',
        ];
        $out = [];
        foreach ($planets as $p) {
            $id = isset($p['id']) ? (int) $p['id'] : null;
            $name = ($id !== null && isset($idMap[$id]))
                ? $idMap[$id]
                : ucfirst(strtolower((string) ($p['name'] ?? '')));
            if ($name !== '') {
                $out[$name] = $p;
            }
        }
        return $out;
    }

    private function mapChartId(?string $div): string
    {
        $d = strtoupper(trim((string) ($div ?: 'D1')));
        return match ($d) {
            'CHALIT' => 'chalit',
            'KP_CHALIT' => 'kp_chalit',
            'SUN' => 'SUN',
            'MOON' => 'MOON',
            default => $d,
        };
    }

    private function extractSvg(string $body, string $div): string
    {
        $decoded = json_decode($body, true);
        $candidate = is_array($decoded) ? ($decoded['svg'] ?? '') : (is_string($decoded) ? $decoded : $body);
        if (is_string($candidate) && preg_match('/<svg.*?<\/svg>/s', $candidate, $m)) {
            $svg = $m[0];
            if (stripos($svg, 'viewBox') === false && preg_match('/<svg\b([^>]*)>/i', $svg, $tag)) {
                $attrs = $tag[1];
                $w = preg_match('/\bwidth=["\']?(\d+(?:\.\d+)?)["\']?/i', $attrs, $wm) ? $wm[1] : '350';
                $h = preg_match('/\bheight=["\']?(\d+(?:\.\d+)?)["\']?/i', $attrs, $hm) ? $hm[1] : '350';
                $svg = preg_replace('/<svg\b/i', '<svg viewBox="0 0 ' . $w . ' ' . $h . '"', $svg, 1);
            }
            return $svg;
        }
        return "No SVG found for div {$div}";
    }

    /**
     * Render an accurate North or South Indian SVG chart from live planets/KP data
     * when horo_chart_image hits API rate limiting (429).
     */
    private function buildFallbackChartSvg(
        string $div,
        array $rawPlanets,
        array $kpPlanets = [],
        string $style = 'north'
    ): string {
        $indexed = $this->indexPlanetsByName($rawPlanets);
        $vedicOrder = ['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn', 'Rahu', 'Ketu'];
        $upperDiv = strtoupper(trim($div));

        $signNumFor = function (string $signName): int {
            $idx = array_search(strtolower(trim($signName)), self::SIGN_ORDER, true);
            return ($idx === false) ? 1 : ($idx + 1); // 1..12
        };

        $vargaSign = function (float $fullDeg, int $n) use ($signNumFor): int {
            $fullDeg = fmod(fmod($fullDeg, 360.0) + 360.0, 360.0);
            $rasi = (int) floor($fullDeg / 30.0) + 1; // 1..12
            $degInSign = fmod($fullDeg, 30.0);
            $isOdd = ($rasi % 2) === 1;
            $modality = ($rasi - 1) % 3; // 0=movable, 1=fixed, 2=dual

            switch ($n) {
                case 1:
                    return $rasi;
                case 2: // Hora
                    return ($isOdd ? ($degInSign < 15.0 ? 5 : 4) : ($degInSign < 15.0 ? 4 : 5));
                case 3: // Drekkana
                    $part = min(2, (int) floor($degInSign / 10.0));
                    return (($rasi - 1 + $part * 4) % 12) + 1;
                case 4: // Chaturthamsa
                    $part = min(3, (int) floor($degInSign / 7.5));
                    return (($rasi - 1 + $part * 3) % 12) + 1;
                case 7: // Saptamsa
                    $part = min(6, (int) floor($degInSign / (30.0 / 7.0)));
                    $start = $isOdd ? $rasi : (($rasi + 5) % 12) + 1;
                    return (($start - 1 + $part) % 12) + 1;
                case 9: // Navamsa
                    $part = min(8, (int) floor($degInSign / (30.0 / 9.0)));
                    $navStart = [1, 10, 7, 4, 1, 10, 7, 4, 1, 10, 7, 4][$rasi - 1];
                    return (($navStart - 1 + $part) % 12) + 1;
                case 10: // Dasamsa
                    $part = min(9, (int) floor($degInSign / 3.0));
                    $start = $isOdd ? $rasi : (($rasi + 8) % 12) + 1;
                    return (($start - 1 + $part) % 12) + 1;
                case 12: // Dwadasamsa
                    $part = min(11, (int) floor($degInSign / 2.5));
                    return (($rasi - 1 + $part) % 12) + 1;
                case 16: // Shodasamsa
                    $part = min(15, (int) floor($degInSign / (30.0 / 16.0)));
                    $start = [1, 5, 9][$modality];
                    return (($start - 1 + $part) % 12) + 1;
                case 20: // Vimsamsa
                    $part = min(19, (int) floor($degInSign / 1.5));
                    $start = [1, 9, 5][$modality];
                    return (($start - 1 + $part) % 12) + 1;
                case 24: // Chaturvimsamsa
                    $part = min(23, (int) floor($degInSign / 1.25));
                    $start = $isOdd ? 5 : 4;
                    return (($start - 1 + $part) % 12) + 1;
                case 27: // Nakshatramsa
                    $part = min(26, (int) floor($degInSign / (30.0 / 27.0)));
                    $el = ($rasi - 1) % 4;
                    $start = [1, 4, 7, 10][$el];
                    return (($start - 1 + $part) % 12) + 1;
                case 30: // Trimsamsa
                    $tableOdd = [[5, 1], [10, 11], [18, 9], [25, 3], [30, 7]];
                    $tableEven = [[5, 2], [12, 6], [20, 12], [25, 10], [30, 8]];
                    foreach (($isOdd ? $tableOdd : $tableEven) as [$lim, $s]) {
                        if ($degInSign <= $lim) return $s;
                    }
                    return $rasi;
                case 40: // Khavedamsa
                    $part = min(39, (int) floor($degInSign / 0.75));
                    $start = $isOdd ? 1 : 7;
                    return (($start - 1 + $part) % 12) + 1;
                case 45: // Akshavedamsa
                    $part = min(44, (int) floor($degInSign / (30.0 / 45.0)));
                    $start = [1, 5, 9][$modality];
                    return (($start - 1 + $part) % 12) + 1;
                case 60: // Shastyamsa
                    $part = min(59, (int) floor($degInSign / 0.5));
                    return (($rasi - 1 + $part) % 12) + 1;
                default: // Generic Parashari (D5, D6, D8, D11, etc.)
                    $part = (int) floor($degInSign / (30.0 / max(1, $n)));
                    return (($rasi - 1 + $part) % 12) + 1;
            }
        };

        $ascData = $indexed['Ascendant'] ?? null;
        if (!$ascData) {
            return "No SVG found for div {$div}";
        }
        $ascDeg = (float) ($ascData['fullDegree'] ?? (($signNumFor($ascData['sign'] ?? 'Aries') - 1) * 30.0));
        $ascSign = $signNumFor($ascData['sign'] ?? 'Aries');

        // Determine house 1..12 sign numbers & planet placement per house/sign
        $houseSigns = [];
        $housePlanets = array_fill(1, 12, []);

        if ($upperDiv === 'MOON') {
            $moonSign = $signNumFor($indexed['Moon']['sign'] ?? $ascData['sign'] ?? 'Aries');
            $ascSign = $moonSign;
            for ($h = 1; $h <= 12; $h++) {
                $houseSigns[$h] = (($moonSign - 1 + $h - 1) % 12) + 1;
            }
            foreach ($vedicOrder as $pName) {
                if (isset($indexed[$pName])) {
                    $pSign = $signNumFor($indexed[$pName]['sign'] ?? 'Aries');
                    $h = (($pSign - $moonSign + 12) % 12) + 1;
                    $housePlanets[$h][] = self::PLANET_SHORT_NAMES[$pName] ?? substr($pName, 0, 2);
                }
            }
        } elseif ($upperDiv === 'SUN') {
            $sunSign = $signNumFor($indexed['Sun']['sign'] ?? $ascData['sign'] ?? 'Aries');
            $ascSign = $sunSign;
            for ($h = 1; $h <= 12; $h++) {
                $houseSigns[$h] = (($sunSign - 1 + $h - 1) % 12) + 1;
            }
            foreach ($vedicOrder as $pName) {
                if (isset($indexed[$pName])) {
                    $pSign = $signNumFor($indexed[$pName]['sign'] ?? 'Aries');
                    $h = (($pSign - $sunSign + 12) % 12) + 1;
                    $housePlanets[$h][] = self::PLANET_SHORT_NAMES[$pName] ?? substr($pName, 0, 2);
                }
            }
        } elseif ($upperDiv === 'KP_CHALIT' && !empty($kpPlanets)) {
            for ($h = 1; $h <= 12; $h++) {
                $houseSigns[$h] = (($ascSign - 1 + $h - 1) % 12) + 1;
            }
            foreach ($kpPlanets as $kp) {
                if (!is_array($kp)) continue;
                $name = ucfirst(strtolower(trim((string) ($kp['planet_name'] ?? ($kp['name'] ?? '')))));
                if ($name === 'Ascendant' || !isset(self::PLANET_SHORT_NAMES[$name])) continue;
                $h = (int) ($kp['house'] ?? ($kp['house_id'] ?? 1));
                $h = max(1, min(12, $h));
                $housePlanets[$h][] = self::PLANET_SHORT_NAMES[$name];
            }
        } elseif ($upperDiv === 'CHALIT') {
            for ($h = 1; $h <= 12; $h++) {
                $houseSigns[$h] = (($ascSign - 1 + $h - 1) % 12) + 1;
            }
            foreach ($vedicOrder as $pName) {
                if (!isset($indexed[$pName])) continue;
                $pDeg = (float) ($indexed[$pName]['fullDegree'] ?? 0);
                $diff = fmod(($pDeg - $ascDeg + 360.0 + 15.0), 360.0);
                $h = ((int) floor($diff / 30.0)) + 1;
                $h = max(1, min(12, $h));
                $housePlanets[$h][] = self::PLANET_SHORT_NAMES[$pName];
            }
        } else {
            $n = 1;
            if (preg_match('/^D(\d+)$/', $upperDiv, $dm)) {
                $n = (int) $dm[1];
            }
            $ascVargaSign = $vargaSign($ascDeg, $n);
            $ascSign = $ascVargaSign;
            for ($h = 1; $h <= 12; $h++) {
                $houseSigns[$h] = (($ascVargaSign - 1 + $h - 1) % 12) + 1;
            }
            foreach ($vedicOrder as $pName) {
                if (!isset($indexed[$pName])) continue;
                $pDeg = (float) ($indexed[$pName]['fullDegree'] ?? (($signNumFor($indexed[$pName]['sign'] ?? 'Aries') - 1) * 30.0));
                $pVargaSign = $vargaSign($pDeg, $n);
                $h = (($pVargaSign - $ascVargaSign + 12) % 12) + 1;
                $housePlanets[$h][] = self::PLANET_SHORT_NAMES[$pName];
            }
        }

        if ($style === 'south') {
            // South Indian 4x4 grid mapping sign number 1..12 -> box bounds
            $southBoxes = [
                12 => [0, 0], 1 => [87.5, 0], 2 => [175, 0], 3 => [262.5, 0],
                11 => [0, 87.5], 4 => [262.5, 87.5],
                10 => [0, 175], 5 => [262.5, 175],
                9 => [0, 262.5], 8 => [87.5, 262.5], 7 => [175, 262.5], 6 => [262.5, 262.5],
            ];
            $svg = '<svg viewBox="0 0 350 350" width="350" height="350" id="chartSvg" xmlns="http://www.w3.org/2000/svg">'
                . '<rect x="0" y="0" width="350" height="350" stroke="black" stroke-width="3" fill="none"></rect>'
                . '<line x1="87.5" y1="0" x2="87.5" y2="350" stroke-width="2" stroke="black"></line>'
                . '<line x1="262.5" y1="0" x2="262.5" y2="350" stroke-width="2" stroke="black"></line>'
                . '<line x1="0" y1="87.5" x2="350" y2="87.5" stroke-width="2" stroke="black"></line>'
                . '<line x1="0" y1="262.5" x2="350" y2="262.5" stroke-width="2" stroke="black"></line>'
                . '<line x1="0" y1="175" x2="87.5" y2="175" stroke-width="2" stroke="black"></line>'
                . '<line x1="262.5" y1="175" x2="350" y2="175" stroke-width="2" stroke="black"></line>'
                . '<line x1="175" y1="0" x2="175" y2="87.5" stroke-width="2" stroke="black"></line>'
                . '<line x1="175" y1="262.5" x2="175" y2="350" stroke-width="2" stroke="black"></line>';

            for ($h = 1; $h <= 12; $h++) {
                $sNum = $houseSigns[$h];
                [$bx, $by] = $southBoxes[$sNum];
                foreach ($housePlanets[$h] as $idx => $short) {
                    $col = $idx % 2;
                    $row = intdiv($idx, 2);
                    $tx = $bx + 10 + ($col * 36);
                    $ty = $by + 24 + ($row * 18);
                    $svg .= '<text font-size="13.5" x="' . $tx . '" y="' . $ty . '" style="fill: black;">' . htmlspecialchars($short, ENT_XML1) . '</text>';
                }
                if ($h === 1) {
                    $svg .= '<text font-size="14" x="' . ($bx + 80) . '" y="' . ($by + 80) . '" text-anchor="end" style="fill: blue;">Asc</text>';
                }
            }
            return $svg . '</svg>';
        }

        // North Indian 12-house diamond SVG (exact AstrologyAPI coordinates)
        $houseSignCoords = [
            1 => [175, 160], 2 => [92.5, 76], 3 => [67.75, 99.1], 4 => [147.5, 179.95],
            5 => [64.4, 265.75], 6 => [82.6, 282.3], 7 => [168.4, 199.8], 8 => [249.25, 277.3],
            9 => [274, 257.5], 10 => [190.55, 179.95], 11 => [274, 97.45], 12 => [249.25, 76],
        ];
        $housePlanetCenters = [
            1 => [175, 92], 2 => [92.5, 36], 3 => [36, 92.5], 4 => [92.5, 175],
            5 => [36, 257.5], 6 => [92.5, 314], 7 => [175, 257.5], 8 => [257.5, 314],
            9 => [314, 257.5], 10 => [257.5, 175], 11 => [314, 92.5], 12 => [257.5, 36],
        ];

        $svg = '<svg viewBox="0 0 350 350" width="350" height="350" id="chartSvg" xmlns="http://www.w3.org/2000/svg"><g class="slice">'
            . '<path d="M10,10L175,10L92.5,92.5L10,10" stroke="black" stroke-width="1" fill="none"></path>'
            . '<path d="M175,10L340,10L257.5,92.5L175,10" stroke="black" stroke-width="1" fill="none"></path>'
            . '<path d="M92.5,92.5L10,175L10,10" stroke="black" stroke-width="1" fill="none"></path>'
            . '<path d="M92.5,92.5L175,175L257.5,92.5L175,10" stroke="black" stroke-width="1" fill="none"></path>'
            . '<path d="M257.5,92.5L340,175L340,10" stroke="black" stroke-width="1" fill="none"></path>'
            . '<path d="M92.5,92.5L175,175L92.5,257.5L10,175" stroke="black" stroke-width="1" fill="none"></path>'
            . '<path d="M257.5,92.5L340,175L257.5,257.5L175,175" stroke="black" stroke-width="1" fill="none"></path>'
            . '<path d="M92.5,257.5L10,340L10,175" stroke="black" stroke-width="1" fill="none"></path>'
            . '<path d="M175,175L257.5,257.5L175,340L92.5,257.5" stroke="black" stroke-width="1" fill="none"></path>'
            . '<path d="M340,175L340,340L257.5,257.5" stroke="black" stroke-width="1" fill="none"></path>'
            . '<path d="M92.5,257.5L175,340L10,340" stroke="black" stroke-width="1" fill="none"></path>'
            . '<path d="M257.5,257.5L340,340L175,340" stroke="black" stroke-width="1" fill="none"></path>';

        for ($h = 1; $h <= 12; $h++) {
            [$sx, $sy] = $houseSignCoords[$h];
            $svg .= '<text font-size="14" text-anchor="middle" x="' . $sx . '" y="' . $sy . '" style="fill: black;">' . $houseSigns[$h] . '</text>';

            $pList = $housePlanets[$h];
            if (!empty($pList)) {
                [$cx, $cy] = $housePlanetCenters[$h];
                $lines = array_chunk($pList, 3);
                $startY = $cy - ((count($lines) - 1) * 9);
                foreach ($lines as $lIdx => $chunk) {
                    $svg .= '<text font-size="13" text-anchor="middle" x="' . $cx . '" y="' . ($startY + $lIdx * 17) . '" style="fill: black;">' . htmlspecialchars(implode(' ', $chunk), ENT_XML1) . '</text>';
                }
            }
        }

        return $svg . '</g></svg>';
    }

    private function normalizeLanguage(string $lang): string
    {
        return match (strtolower(trim($lang))) {
            'mr', 'marathi' => 'ma',
            'ka', 'kannada' => 'kn',
            'be', 'bengali' => 'bn',
            'sp', 'spanish' => 'es',
            '' => 'en',
            default => strtolower(trim($lang)),
        };
    }

    private function poolJson(array $pool, string $key): array
    {
        $resp = $pool[$key] ?? null;
        return ($resp instanceof Response && $resp->successful()) ? ($resp->json() ?? []) : [];
    }

    private function poolBody(array $pool, string $key): string
    {
        $resp = $pool[$key] ?? null;
        return ($resp instanceof Response && $resp->successful()) ? $resp->body() : '';
    }

    private function client(string $lang): PendingRequest
    {
        $req = Http::connectTimeout(5)
            ->timeout(15)
            ->withOptions(['force_ip_resolve' => 'v4'])
            ->withHeaders(['Accept-Language' => $this->normalizeLanguage($lang)]);
        if (str_starts_with((string) $this->apiKey, 'ak-')) {
            return $req->withHeaders(['x-astrologyapi-key' => $this->apiKey]);
        }
        return $req->withBasicAuth((string) $this->userId, (string) $this->apiKey);
    }

    /**
     * Execute keyed endpoint specs in rate-limit-safe chunks with parallel 429 & transient connect retry.
     */
    private function runChunkedPool(array $specs, int $chunkSize = 4): array
    {
        $results = [];
        $keys = array_keys($specs);
        $retryKeys = [];

        $needsRetry = static function ($resp): bool {
            if (!($resp instanceof Response)) {
                return true;
            }
            $status = $resp->status();
            return $status === 429 || $status >= 500;
        };

        foreach (array_chunk($keys, $chunkSize) as $chunkIdx => $chunkKeys) {
            if ($chunkIdx > 0) {
                usleep(350000);
            }

            $pool = Http::pool(function (Pool $p) use ($chunkKeys, $specs) {
                $reqs = [];
                foreach ($chunkKeys as $key) {
                    [$ep, $body, $lang] = $specs[$key];
                    $reqs[] = $this->poolRequest($p, $key, $lang)->post(self::BASE_URL . '/' . ltrim($ep, '/'), $body);
                }
                return $reqs;
            });

            foreach ($chunkKeys as $key) {
                $resp = $pool[$key] ?? null;
                if ($needsRetry($resp)) {
                    $retryKeys[] = $key;
                } else {
                    $results[$key] = $resp;
                }
            }
        }

        $attempt = 0;
        while (!empty($retryKeys) && $attempt < 3) {
            $attempt++;
            usleep(1200000 * $attempt);
            $nextRetry = [];

            foreach (array_chunk($retryKeys, 4) as $rIdx => $rChunk) {
                if ($rIdx > 0) {
                    usleep(400000);
                }
                $retryPool = Http::pool(function (Pool $p) use ($rChunk, $specs) {
                    $reqs = [];
                    foreach ($rChunk as $key) {
                        [$ep, $body, $lang] = $specs[$key];
                        $reqs[] = $this->poolRequest($p, $key, $lang)->post(self::BASE_URL . '/' . ltrim($ep, '/'), $body);
                    }
                    return $reqs;
                });
                foreach ($rChunk as $key) {
                    $resp = $retryPool[$key] ?? null;
                    $results[$key] = $resp;
                    if ($needsRetry($resp)) {
                        $nextRetry[] = $key;
                    }
                }
            }
            $retryKeys = $nextRetry;
        }

        return $results;
    }

    private function poolRequest(Pool $pool, string $as, string $lang): PendingRequest
    {
        $req = $pool->as($as)
            ->connectTimeout(5)
            ->timeout(12)
            ->withOptions(['force_ip_resolve' => 'v4'])
            ->withHeaders(['Accept-Language' => $this->normalizeLanguage($lang)]);
        if (str_starts_with((string) $this->apiKey, 'ak-')) {
            return $req->withHeaders(['x-astrologyapi-key' => $this->apiKey]);
        }
        return $req->withBasicAuth((string) $this->userId, (string) $this->apiKey);
    }
}

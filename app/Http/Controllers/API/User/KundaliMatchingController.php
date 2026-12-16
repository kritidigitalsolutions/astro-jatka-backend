<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\UserModel\Kundali;
use App\Models\UserModel\KundaliMatching;
use App\Services\AstroCacheService;
use App\Services\AstrologyApiService;
use App\Services\NavamshaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class KundaliMatchingController extends Controller
{
    public function addKundaliMatching(Request $req)
    {
        try {
            // Get a id of user
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }

            $data = $req->only(
                'boyName',
                'boyBirthDate',
                'boyBirthTime',
                'boyBirthPlace',
                'girlName',
                'girlBirthDate',
                'girlBirthTime',
                'girlBirthPlace',
            );

            // Validate the data
            $validator = Validator::make($data, [
                'boyName' => 'required',
                'boyBirthDate' => 'required',
                'boyBirthTime' => 'required',
                'boyBirthPlace' => 'required',
                'girlName' => 'required',
                'girlBirthDate' => 'required',
                'girlBirthTime' => 'required',
                'girlBirthPlace' => 'required',
            ]);

            // Send failed response if request is not valid
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            // Create kundali
            $kundaliMatching = KundaliMatching::create([
                'boyName' => $req->boyName,
                'boyBirthDate' => $req->boyBirthDate,
                'boyBirthTime' => $req->boyBirthTime ?? '12:00',
                'boyBirthPlace' => $req->boyBirthPlace,
                'girlName' => $req->girlName,
                'girlBirthDate' => $req->girlBirthDate,
                'girlBirthTime' => $req->girlBirthTime ?? '12:00',
                'girlBirthPlace' => $req->girlBirthPlace,
                'createdBy' => $id,
                'modifiedBy' => $id,
            ]);

            return response()->json([
                'message' => 'Boys and girls details add sucessfully',
                'recordList' => $kundaliMatching,
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getMatchReport(Request $req)
    {
        try {
            $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();
            $lang = $req->lang ?? ($req->language ?? 'en');

            $maleKundliId = $req->male_kundli_id;
            $femaleKundliId = $req->female_kundli_id;
            $maleRcd = $maleKundliId ? Kundali::where('id', $maleKundliId)->first() : null;
            $femaleRcd = $femaleKundliId ? Kundali::where('id', $femaleKundliId)->first() : null;

            if (!$maleRcd || !$femaleRcd) {
                return response()->json([
                    'message' => 'No Kundali Match Found',
                    'recordList' => ['status' => 400, 'response' => []],
                    'status' => 400,
                ], 200);
            }

            if (!$api_key || empty($api_key->value)) {
                return response()->json([
                    'message' => 'Vedic Astro API key is not configured',
                    'recordList' => ['status' => 400, 'response' => []],
                    'status' => 400,
                ], 200);
            }

            $rawType = strtolower(trim((string) ($req->match_type ?? ($femaleRcd->match_type ?: ($maleRcd->match_type ?: 'north')))));
            $matchType = $rawType === 'south' ? 'south' : 'north';

            $matchCacheKey = 'v2|'
                . AstroCacheService::kundaliSignature($maleRcd)
                . '::' . AstroCacheService::kundaliSignature($femaleRcd)
                . "::{$matchType}::{$lang}";

            $matchResult = AstroCacheService::remember('match', $matchCacheKey, function () use ($maleRcd, $femaleRcd, $api_key, $matchType, $lang) {
                if (NavamshaService::isActive()) {
                    $nav = app(NavamshaService::class)->getMatchReport($maleRcd, $femaleRcd);
                    return [
                        'message' => 'Boys and girls matching details fetched sucessfully',
                        'recordList' => $nav['recordList'],
                        'girlMangalikRpt' => $nav['girlMangalikRpt'],
                        'boyManaglikRpt' => $nav['boyManaglikRpt'],
                        'status' => 200,
                    ];
                }

                $boyDob = date('d/m/Y', strtotime((string) $maleRcd->birthDate));
                $boyTob = !empty($maleRcd->birthTime) ? date('H:i', strtotime((string) $maleRcd->birthTime)) : '12:00';
                $boyTz = is_numeric($maleRcd->timezone ?? null) ? $maleRcd->timezone : 5.5;
                $boyLat = $maleRcd->latitude ?: 28.6139;
                $boyLon = $maleRcd->longitude ?: 77.2090;

                $girlDob = date('d/m/Y', strtotime((string) $femaleRcd->birthDate));
                $girlTob = !empty($femaleRcd->birthTime) ? date('H:i', strtotime((string) $femaleRcd->birthTime)) : '12:00';
                $girlTz = is_numeric($femaleRcd->timezone ?? null) ? $femaleRcd->timezone : 5.5;
                $girlLat = $femaleRcd->latitude ?: 28.6139;
                $girlLon = $femaleRcd->longitude ?: 77.2090;

                $matchEndpoint = $matchType === 'south'
                    ? 'https://api.vedicastroapi.com/v3-json/matching/dashakoot'
                    : 'https://api.vedicastroapi.com/v3-json/matching/ashtakoot';

                $responses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use (
                    $boyDob, $boyTob, $boyTz, $boyLat, $boyLon,
                    $girlDob, $girlTob, $girlTz, $girlLat, $girlLon,
                    $api_key, $lang, $matchEndpoint
                ) {
                    return [
                        $pool->as('boyManaglikRpt')->timeout(15)->get('https://api.vedicastroapi.com/v3-json/dosha/manglik-dosh', [
                            'dob' => $boyDob,
                            'tob' => $boyTob,
                            'tz' => $boyTz,
                            'lat' => $boyLat,
                            'lon' => $boyLon,
                            'api_key' => $api_key->value,
                            'lang' => $lang,
                        ]),
                        $pool->as('girlMangalikRpt')->timeout(15)->get('https://api.vedicastroapi.com/v3-json/dosha/manglik-dosh', [
                            'dob' => $girlDob,
                            'tob' => $girlTob,
                            'tz' => $girlTz,
                            'lat' => $girlLat,
                            'lon' => $girlLon,
                            'api_key' => $api_key->value,
                            'lang' => $lang,
                        ]),
                        $pool->as('dailyHorscope')->timeout(15)->get($matchEndpoint, [
                            'boy_dob' => $boyDob,
                            'boy_tob' => $boyTob,
                            'boy_tz' => $boyTz,
                            'boy_lat' => $boyLat,
                            'boy_lon' => $boyLon,
                            'girl_dob' => $girlDob,
                            'girl_tob' => $girlTob,
                            'girl_tz' => $girlTz,
                            'girl_lat' => $girlLat,
                            'girl_lon' => $girlLon,
                            'api_key' => $api_key->value,
                            'lang' => $lang,
                        ]),
                    ];
                });

                $poolJson = static fn (array $pool, string $k): array => (
                    (($pool[$k] ?? null) instanceof \Illuminate\Http\Client\Response && $pool[$k]->successful())
                        ? ($pool[$k]->json() ?? [])
                        : []
                );

                return [
                    'message' => 'Boys and girls matching details fetched sucessfully',
                    'recordList' => $poolJson($responses, 'dailyHorscope'),
                    'girlMangalikRpt' => $poolJson($responses, 'girlMangalikRpt'),
                    'boyManaglikRpt' => $poolJson($responses, 'boyManaglikRpt'),
                    'status' => 200,
                ];
            }, null, fn ($d) => is_array($d)
                && (int) ($d['recordList']['status'] ?? 0) === 200
                && isset($d['recordList']['response']['score'])
                && (int) ($d['girlMangalikRpt']['status'] ?? 0) === 200
                && (int) ($d['boyManaglikRpt']['status'] ?? 0) === 200);

            return response()->json($matchResult, 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    // Get Kundali Report

    public function getKundaliReport(Request $req)
    {
        try {
            $lang = $req->lang ?? ($req->language ?? 'en');

            // Fetching API key from the database
            $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();

            // Fetching the user's kundali details
            $maleRcd = Kundali::where('id', $req->kundali_id)->first();

            $intakeForm = DB::table('intakeform')->where('userId', $req->userId)->latest()->first();

            if ($intakeForm && $intakeForm->latitude && $intakeForm->longitude && $intakeForm->timezone) {
                $maleRcd = (object) [
                    'name' => $intakeForm->name,
                    'gender' => $intakeForm->gender,
                    'birthDate' => $intakeForm->birthDate,
                    'birthTime' => date('H:i', strtotime($intakeForm->birthTime)),
                    'latitude' => $intakeForm->latitude,
                    'longitude' => $intakeForm->longitude,
                    'birthPlace' => $intakeForm->birthPlace,
                    'timezone' => $intakeForm->timezone,
                ];
            }

            if (!$maleRcd) {
                return response()->json([
                    'message' => 'No Kundali Found',
                    'status' => 400,
                ], 200);
            }

            // List of divisional charts to retrieve
            $divs = [
                'D1', 'D2', 'D3', 'D4', 'D5', 'D7', 'D8', 'D9', 'D10',
                'D12', 'D16', 'D20', 'D24', 'D27', 'D40', 'D45', 'D60', 'D30',
                'chalit', 'sun', 'moon', 'kp_chalit'
            ];

            $reportCacheKey = AstroCacheService::kundaliSignature($maleRcd) . '|' . $lang;

            $responseData = AstroCacheService::remember('kundali_report', $reportCacheKey, function () use ($maleRcd, $divs, $api_key, $lang) {
                if (NavamshaService::isActive()) {
                    return app(NavamshaService::class)->getFullKundaliReport($maleRcd, $divs);
                }
                if (AstrologyApiService::isActive()) {
                    return app(AstrologyApiService::class)->getFullKundaliReport($maleRcd, $divs, $lang);
                }

                $chartsPool = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($divs, $maleRcd, $api_key, $lang) {
                    $requests = [];
                    foreach ($divs as $div) {
                        $requests[] = $pool->as($div)->get('https://api.vedicastroapi.com/v3-json/horoscope/chart-image', [
                            'name' => $maleRcd->name,
                            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
                            'tob' => date('H:i', strtotime($maleRcd->birthTime)),
                            'lat' => $maleRcd->latitude,
                            'lon' => $maleRcd->longitude,
                            'tz' => $maleRcd->timezone,
                            'div' => $div,
                            'api_key' => $api_key->value,
                            'lang' => $lang,
                            'font_size' => 14,
                            'font_style' => 'roboto',
                            'style' => 'north',
                            'color' => '#F0D08D',
                            'size' => '300',
                            'stroke' => 2,
                            'colorful_planets' => 1
                        ]);
                    }
                    return $requests;
                });

                $results = [];
                foreach ($divs as $div) {
                    $response = $chartsPool[$div] ?? null;
                    if ($response instanceof \Illuminate\Http\Client\Response && $response->successful()) {
                        if (preg_match('/<svg.*?<\/svg>/s', $response->body(), $matches)) {
                            $results[$div] = $matches[0];
                        } else {
                            $results[$div] = "No SVG found for div $div";
                        }
                    } else {
                        $results[$div] = "Error fetching chart for div $div";
                    }
                }

                // Fetch other horoscope details
                $reportPool = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($maleRcd, $api_key, $lang) {
                    $dob = date('d/m/Y', strtotime($maleRcd->birthDate));
                    $tob = date('H:i', strtotime($maleRcd->birthTime));
                    $tobCarbon = \Carbon\Carbon::parse($maleRcd->birthTime)->format('H:i');

                    $baseParams = [
                        'dob' => $dob, 'tob' => $tob, 'tz' => $maleRcd->timezone,
                        'lat' => $maleRcd->latitude, 'lon' => $maleRcd->longitude,
                        'api_key' => $api_key->value, 'lang' => $lang
                    ];
                    $baseParamsCarbon = array_merge($baseParams, ['tob' => $tobCarbon]);

                    return [
                        $pool->as('personal')->get('https://api.vedicastroapi.com/v3-json/horoscope/personal-characteristics', $baseParams),
                        $pool->as('ascendant')->get('https://api.vedicastroapi.com/v3-json/horoscope/ascendant-report', $baseParams),
                        $pool->as('ashtakvarga')->get('https://api.vedicastroapi.com/v3-json/horoscope/ashtakvarga', $baseParams),
                        $pool->as('binnashtakvarga')->get('https://api.vedicastroapi.com/v3-json/horoscope/binnashtakvarga', array_merge($baseParamsCarbon, ['planet' => 'Sun'])),
                        $pool->as('planet')->get('https://api.vedicastroapi.com/v3-json/horoscope/planet-details', $baseParamsCarbon),
                        $pool->as('maha_dasha')->get('https://api.vedicastroapi.com/v3-json/dashas/maha-dasha', $baseParamsCarbon),
                        $pool->as('maha_dasha_predictions')->get('https://api.vedicastroapi.com/v3-json/dashas/maha-dasha-predictions', $baseParamsCarbon),
                        $pool->as('antar_dasha')->get('https://api.vedicastroapi.com/v3-json/dashas/antar-dasha', $baseParamsCarbon),
                        $pool->as('char_dasha')->get('https://api.vedicastroapi.com/v3-json/dashas/char-dasha-current', $baseParamsCarbon),
                        $pool->as('char_dasha_main')->get('https://api.vedicastroapi.com/v3-json/dashas/char-dasha-main', $baseParamsCarbon),
                        $pool->as('yogini_dasha_main')->get('https://api.vedicastroapi.com/v3-json/dashas/yogini-dasha-main', $baseParamsCarbon),
                        $pool->as('yogini_dasha_sub')->get('https://api.vedicastroapi.com/v3-json/dashas/yogini-dasha-sub', $baseParamsCarbon),
                        $pool->as('paryantar_dasha')->get('https://api.vedicastroapi.com/v3-json/dashas/paryantar-dasha', $baseParamsCarbon),
                        $pool->as('mangal_dosh')->get('https://api.vedicastroapi.com/v3-json/dosha/mangal-dosh', $baseParamsCarbon),
                        $pool->as('kaalsarp_dosh')->get('https://api.vedicastroapi.com/v3-json/dosha/kaalsarp-dosh', $baseParamsCarbon),
                        $pool->as('manglik_dosh')->get('https://api.vedicastroapi.com/v3-json/dosha/manglik-dosh', $baseParamsCarbon),
                        $pool->as('pitra_dosh')->get('https://api.vedicastroapi.com/v3-json/dosha/pitra-dosh', $baseParamsCarbon),
                        $pool->as('papasamaya')->get('https://api.vedicastroapi.com/v3-json/dosha/papasamaya', $baseParamsCarbon),
                    ];
                });

                $planetss = ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Saturn', 'Jupiter', 'Rahu', 'Ketu'];
                $planetPool = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($planetss, $maleRcd, $api_key, $lang) {
                    $requests = [];
                    $baseParamsCarbon = [
                        'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
                        'tob' => \Carbon\Carbon::parse($maleRcd->birthTime)->format('H:i'),
                        'tz' => $maleRcd->timezone,
                        'lat' => $maleRcd->latitude,
                        'lon' => $maleRcd->longitude,
                        'api_key' => $api_key->value,
                        'lang' => $lang,
                    ];
                    foreach ($planetss as $planet) {
                        $requests[] = $pool->as($planet)->get('https://api.vedicastroapi.com/v3-json/horoscope/planet-report', array_merge($baseParamsCarbon, ['planet' => $planet]));
                    }
                    return $requests;
                });

                $poolJson = static fn (array $pool, string $k): array => (
                    (($pool[$k] ?? null) instanceof \Illuminate\Http\Client\Response && $pool[$k]->successful())
                        ? ($pool[$k]->json() ?? [])
                        : []
                );

                $planet_reports = [];
                foreach ($planetss as $planet) {
                    $planet_reports[$planet] = $poolJson($planetPool, $planet);
                }

                return [
                    'message' => 'Kundali Report Fetched Successfully',
                    'recordList' => $maleRcd,
                    'personal' => $poolJson($reportPool, 'personal'),
                    'ashtakvarga' => $poolJson($reportPool, 'ashtakvarga'),
                    'binnashtakvarga' => $poolJson($reportPool, 'binnashtakvarga'),
                    'planet' => $poolJson($reportPool, 'planet'),
                    'charts' => $results,
                    'mahaDasha' => $poolJson($reportPool, 'maha_dasha'),
                    'mahaDashaPrediction' => $poolJson($reportPool, 'maha_dasha_predictions'),
                    'antarDasha' => $poolJson($reportPool, 'antar_dasha'),
                    'charDashaCurrent' => $poolJson($reportPool, 'char_dasha'),
                    'charDashaMain' => $poolJson($reportPool, 'char_dasha_main'),
                    'yoginiDashaMain' => $poolJson($reportPool, 'yogini_dasha_main'),
                    'yoginiDashaSub' => $poolJson($reportPool, 'yogini_dasha_sub'),
                    'paryantarDasha' => $poolJson($reportPool, 'paryantar_dasha'),
                    'mangalDosh' => $poolJson($reportPool, 'mangal_dosh'),
                    'kaalsarpDosh' => $poolJson($reportPool, 'kaalsarp_dosh'),
                    'manglikDosh' => $poolJson($reportPool, 'manglik_dosh'),
                    'pitraDosh' => $poolJson($reportPool, 'pitra_dosh'),
                    'papasamayaDosh' => $poolJson($reportPool, 'papasamaya'),
                    'ascendantReport' => $poolJson($reportPool, 'ascendant'),
                    'planetReport' => $planet_reports,
                    'status' => 200,
                ];
            }, null, fn ($d) => AstroCacheService::isHealthyKundaliReport($d));

            $responseData['recordList'] = $maleRcd;

            return response()->json($responseData, 200);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }
}

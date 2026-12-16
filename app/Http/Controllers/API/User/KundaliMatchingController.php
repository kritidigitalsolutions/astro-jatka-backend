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
            $data = $req->only(
                'male_kundli_id',
                'female_kundli_id'
            );

            $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();

            $maleKundliId = $req->male_kundli_id;
            $femaleKundliId = $req->female_kundli_id;
            $maleRcd = Kundali::where('id', $maleKundliId)->first();
            $femaleRcd = Kundali::where('id', $femaleKundliId)->first();

            $matchCacheKey = AstroCacheService::kundaliSignature($maleRcd)
                . '::' . AstroCacheService::kundaliSignature($femaleRcd)
                . '::' . strtolower((string) ($femaleRcd->match_type ?? ''));

            $matchResult = AstroCacheService::remember('match', $matchCacheKey, function () use ($maleRcd, $femaleRcd, $api_key) {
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

                $responses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($maleRcd, $femaleRcd, $api_key) {
                    $poolArray = [
                        $pool->as('girlMangalikRpt')->get('https://api.vedicastroapi.com/v3-json/dosha/manglik-dosh', [
                            'dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
                            'tob' => date('H:i', strtotime($maleRcd->birthTime)),
                            'tz' => $maleRcd->timezone,
                            'lat' => $maleRcd->latitude,
                            'lon' => $maleRcd->longitude,
                            'api_key' => $api_key->value,
                            'lang' => 'en'
                        ]),
                        $pool->as('boyManaglikRpt')->get('https://api.vedicastroapi.com/v3-json/dosha/manglik-dosh', [
                            'dob' => date('d/m/Y', strtotime($femaleRcd->birthDate)),
                            'tob' => date('H:i', strtotime($femaleRcd->birthTime)),
                            'tz' => $femaleRcd->timezone,
                            'lat' => $femaleRcd->latitude,
                            'lon' => $femaleRcd->longitude,
                            'api_key' => $api_key->value,
                            'lang' => 'en'
                        ])
                    ];

                    if (strtolower($femaleRcd->match_type) == strtolower('North')) {
                        $poolArray[] = $pool->as('dailyHorscope')->get('https://api.vedicastroapi.com/v3-json/matching/ashtakoot', [
                            'boy_dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
                            'boy_tob' => date('H:i', strtotime($maleRcd->birthTime)),
                            'boy_tz' => $maleRcd->timezone,
                            'boy_lat' => $maleRcd->latitude,
                            'boy_lon' => $maleRcd->longitude,
                            'girl_dob' => date('d/m/Y', strtotime($femaleRcd->birthDate)),
                            'girl_tob' => date('H:i', strtotime($femaleRcd->birthTime)),
                            'girl_tz' => $femaleRcd->timezone,
                            'girl_lat' => $femaleRcd->latitude,
                            'girl_lon' => $femaleRcd->longitude,
                            'api_key' => $api_key->value,
                            'lang' => 'en'
                        ]);
                    } else {
                        $poolArray[] = $pool->as('dailyHorscope')->get('https://api.vedicastroapi.com/v3-json/matching/dashakoot', [
                            'boy_dob' => date('d/m/Y', strtotime($maleRcd->birthDate)),
                            'boy_tob' => date('H:i', strtotime($maleRcd->birthTime)),
                            'boy_tz' => $maleRcd->timezone,
                            'boy_lat' => $maleRcd->latitude,
                            'boy_lon' => $maleRcd->longitude,
                            'girl_dob' => date('d/m/Y', strtotime($femaleRcd->birthDate)),
                            'girl_tob' => date('H:i', strtotime($femaleRcd->birthTime)),
                            'girl_tz' => $femaleRcd->timezone,
                            'girl_lat' => $femaleRcd->latitude,
                            'girl_lon' => $femaleRcd->longitude,
                            'api_key' => $api_key->value,
                            'lang' => 'en'
                        ]);
                    }

                    return $poolArray;
                });

                return [
                    'message' => 'Boys and girls matching details fetched sucessfully',
                    'recordList' => $responses['dailyHorscope']->json(),
                    'girlMangalikRpt' => $responses['girlMangalikRpt']->json(),
                    'boyManaglikRpt' => $responses['boyManaglikRpt']->json(),
                    'status' => 200,
                ];
            }, null, fn ($d) => is_array($d) && (int) ($d['recordList']['status'] ?? 0) === 200);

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

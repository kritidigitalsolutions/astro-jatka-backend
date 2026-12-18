<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use App\Models\AdminModel\SystemFlag;
use App\Models\UserModel\Kundali;
use App\Models\UserModel\User;
use App\Models\KundaliPrice;
use App\Services\AstroCacheService;
use App\Services\AstrologyApiService;
use App\Services\NavamshaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Stevebauman\Location\Facades\Location;
use Symfony\Component\HttpFoundation\Session\Session;

class KundaliController extends Controller
{
    public function addKundali(Request $req)
    {
        DB::beginTransaction();

        try {
            // Get user id
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }

            $company_name = SystemFlag::where('name', 'AppName')->first();
            $company_email = SystemFlag::where('name', 'siteemail')->first();
            $company_address = SystemFlag::where('name', 'siteaddress')->first();
            $company_number = SystemFlag::where('name', 'sitenumber')->first();
            $company_website = env('APP_URL');

            $data = $req->only('kundali', 'amount', 'is_match');

            // Validate the data
            $validator = Validator::make($data, [
                'kundali' => 'required|array',
                'kundali.*.name' => 'required',
                'kundali.*.birthDate' => 'required',
                'kundali.*.birthPlace' => 'required',
                'kundali.*.latitude' => 'required',
                'kundali.*.longitude' => 'required',
            ]);

            // Send a failed response if the request is not valid
            if ($validator->fails()) {
                return response()->json(['error' => $validator->messages(), 'status' => 400], 400);
            }

            $kundali2 = [];

            if ($req->is_match == 'false') {
                $req->is_match = 0;
            }

            // Create or update Kundali
            foreach ($req->kundali as $kundali) {
                if ($kundali['pdf_type'] == 'basic') {
                    $newKundali = Kundali::create([
                        'name' => $kundali['name'],
                        'gender' => $kundali['gender'],
                        'birthDate' => date('Y-m-d', strtotime($kundali['birthDate'])),
                        'birthTime' => !empty($kundali['birthTime']) ? $kundali['birthTime'] : '12:00',
                        'birthPlace' => $kundali['birthPlace'],
                        'createdBy' => $id,
                        'modifiedBy' => $id,
                        'latitude' => $kundali['latitude'],
                        'longitude' => $kundali['longitude'],
                        'timezone' => $kundali['timezone'],
                        'pdf_type' => isset($kundali['pdf_type']) ? $kundali['pdf_type'] : '',
                        'match_type' => isset($kundali['match_type']) ? $kundali['match_type'] : '',
                        'forMatch' => isset($kundali['forMatch']) ? $kundali['forMatch'] : 0,
                        'pdf_link' => isset($kundaliList) ? $kundaliList : '',
                    ]);

                    $kundali2[] = $newKundali;
                } else {
                    if (isset($kundali['id'])) {
                        $kundalis = Kundali::find($kundali['id']);

                        if ($kundalis) {
                            try {
                                $kundaliList = $this->getKundliViaVedic(
                                    $kundali['lang'],
                                    $kundali['name'],
                                    $kundali['latitude'],
                                    $kundali['longitude'],
                                    $kundali['birthDate'],
                                    $kundali['birthTime'],
                                    $kundali['timezone'],
                                    $kundali['birthPlace'],
                                    $kundali['pdf_type'],
                                    $match_type = 'north',
                                    $company_name->value,
                                    $company_address->value,
                                    $company_website,
                                    $company_email->value,
                                    $company_number->value
                                );
                            } catch (\Exception $e) {
                                $kundaliList = null;
                            }

                            $kundalis->name = $kundali['name'];
                            $kundalis->gender = $kundali['gender'];
                            $kundalis->birthDate = date('Y-m-d', strtotime($kundali['birthDate']));
                            $kundalis->birthTime = $kundali['birthTime'];
                            $kundalis->birthPlace = $kundali['birthPlace'];
                            $kundalis->latitude = $kundali['latitude'];
                            $kundalis->longitude = $kundali['longitude'];
                            $kundalis->timezone = $kundali['timezone'];
                            $kundalis->pdf_type = isset($kundali['pdf_type']) ? $kundali['pdf_type'] : '';
                            $kundalis->match_type = isset($kundali['match_type']) ? $kundali['match_type'] : '';
                            $kundalis->forMatch = isset($kundali['forMatch']) ? $kundali['forMatch'] : 0;
                            $kundalis->pdf_link = $kundaliList ?? '';
                            $kundalis->update();
                            $kundali2[] = $kundalis;
                        }
                    } else {
                        $kundalicount = Kundali::where('createdBy', '=', $id)->count();
                        if (!$req->is_match && $kundalicount > 0) {
                            $wallet = DB::table('user_wallets')
                                ->where('userId', '=', $id)
                                ->first();

                            // $user_country=User::where('id',$id)->where('country','India')->first();  // commented by bhushan borse on 04 june 2025
                            $user_country = User::where('id', $id)->where('countryCode', '+91')->first();  // added by bhushan borse on 04 june 2025
                            $inr_usd_conv_rate = DB::table('systemflag')->where('name', 'UsdtoInr')->select('value')->first();

                            $requiredAmount = $req->amount;

                            if ($wallet && $wallet->amount >= $requiredAmount) {
                                // if($user_country){
                                //     $requiredAmount=convertinrtousd($requiredAmount);
                                // }
                                $requiredAmount = $user_country ? $requiredAmount : convertusdtoinr($requiredAmount);

                                // $updatedAmount = $wallet->amount - ($user_country ? ($requiredAmount * $inr_usd_conv_rate->value) : $requiredAmount);
                                $updatedAmount = $wallet->amount - $requiredAmount;

                                DB::table('user_wallets')
                                    ->where('userId', $id)
                                    ->update(['amount' => $updatedAmount]);

                                try {
                                    $kundaliList = $this->getKundliViaVedic(
                                        $kundali['lang'],
                                        $kundali['name'],
                                        $kundali['latitude'],
                                        $kundali['longitude'],
                                        $kundali['birthDate'],
                                        $kundali['birthTime'],
                                        $kundali['timezone'],
                                        $kundali['birthPlace'],
                                        $kundali['pdf_type'],
                                        $match_type = 'north',
                                        $company_name->value,
                                        $company_address->value,
                                        $company_website,
                                        $company_email->value,
                                        $company_number->value
                                    );
                                } catch (\Exception $e) {
                                    $kundaliList = null;
                                }

                                $newKundali = Kundali::create([
                                    'name' => $kundali['name'],
                                    'gender' => $kundali['gender'],
                                    'birthDate' => date('Y-m-d', strtotime($kundali['birthDate'])),
                                    'birthTime' => !empty($kundali['birthTime']) ? $kundali['birthTime'] : '12:00',
                                    'birthPlace' => $kundali['birthPlace'],
                                    'createdBy' => $id,
                                    'modifiedBy' => $id,
                                    'latitude' => $kundali['latitude'],
                                    'longitude' => $kundali['longitude'],
                                    'timezone' => $kundali['timezone'],
                                    'pdf_type' => isset($kundali['pdf_type']) ? $kundali['pdf_type'] : '',
                                    'match_type' => isset($kundali['match_type']) ? $kundali['match_type'] : '',
                                    'forMatch' => isset($kundali['forMatch']) ? $kundali['forMatch'] : 0,
                                    'pdf_link' => $kundaliList ?? '',
                                ]);

                                $kundali2[] = $newKundali;

                                // Add wallet transaction entry
                                $transaction = [
                                    'userId' => $id,
                                    'amount' => $requiredAmount,
                                    'isCredit' => false,
                                    'transactionType' => 'KundliView',
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                    'inr_usd_conversion_rate' => $inr_usd_conv_rate->value,
                                ];
                                if ($requiredAmount > 0) {
                                    DB::table('wallettransaction')->insert($transaction);
                                }
                            } else {
                                // Insufficient funds in the wallet
                                return response()->json([
                                    'error' => true,
                                    'message' => 'Insufficient funds in the wallet.',
                                    'status' => 400,
                                ], 400);
                            }
                        } else {
                            if (!$req->is_match && $kundalicount == 0) {
                                try {
                                    $kundaliList = $this->getKundliViaVedic(
                                        $kundali['lang'],
                                        $kundali['name'],
                                        $kundali['latitude'],
                                        $kundali['longitude'],
                                        $kundali['birthDate'],
                                        $kundali['birthTime'],
                                        $kundali['timezone'],
                                        $kundali['birthPlace'],
                                        $kundali['pdf_type'],
                                        $match_type = 'north',
                                        $company_name->value,
                                        $company_address->value,
                                        $company_website,
                                        $company_email->value,
                                        $company_number->value
                                    );
                                } catch (\Exception $e) {
                                    $kundaliList = null;
                                }

                                $newKundali = Kundali::create([
                                    'name' => $kundali['name'],
                                    'gender' => $kundali['gender'],
                                    'birthDate' => date('Y-m-d', strtotime($kundali['birthDate'])),
                                    'birthTime' => !empty($kundali['birthTime']) ? $kundali['birthTime'] : '12:00',
                                    'birthPlace' => $kundali['birthPlace'],
                                    'createdBy' => $id,
                                    'modifiedBy' => $id,
                                    'latitude' => $kundali['latitude'],
                                    'longitude' => $kundali['longitude'],
                                    'timezone' => $kundali['timezone'],
                                    'pdf_type' => isset($kundali['pdf_type']) ? $kundali['pdf_type'] : '',
                                    'match_type' => isset($kundali['match_type']) ? $kundali['match_type'] : '',
                                    'forMatch' => isset($kundali['forMatch']) ? $kundali['forMatch'] : 0,
                                    'pdf_link' => $kundaliList ?? '',
                                ]);

                                $kundali2[] = $newKundali;
                            } else {
                                $newKundali = Kundali::create([
                                    'name' => $kundali['name'],
                                    'gender' => $kundali['gender'],
                                    'birthDate' => date('Y-m-d', strtotime($kundali['birthDate'])),
                                    'birthTime' => !empty($kundali['birthTime']) ? $kundali['birthTime'] : '12:00',
                                    'birthPlace' => $kundali['birthPlace'],
                                    'createdBy' => $id,
                                    'modifiedBy' => $id,
                                    'latitude' => $kundali['latitude'],
                                    'longitude' => $kundali['longitude'],
                                    'timezone' => $kundali['timezone'],
                                    'pdf_type' => isset($kundali['pdf_type']) ? $kundali['pdf_type'] : '',
                                    'match_type' => isset($kundali['match_type']) ? $kundali['match_type'] : '',
                                    'forMatch' => isset($kundali['forMatch']) ? $kundali['forMatch'] : 0,
                                    'pdf_link' => isset($kundaliList) ? $kundaliList : '',
                                ]);

                                $kundali2[] = $newKundali;
                            }
                        }
                    }
                }
            }

            DB::commit();
            return response()->json([
                'message' => 'Kundali updated successfully',
                'recordList' => $kundali2,
                'status' => 200,
            ], 200);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function getPanchang(Request $req)
    {
        $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();

        $ip = $req->ip() ? $req->ip() : $req->ip;
        if ($ip === '127.0.0.1' || $ip === '::1' || !$ip) {
            $ip = '103.238.108.209';
        }

        $date = $req->panchangDate ? date('d/m/Y', strtotime($req->panchangDate)) : date('d/m/Y');

        try {
            $position = Location::get($ip);
            if (!$position) {
                $position = (object) [
                    'latitude' => '28.6139',
                    'longitude' => '77.2090',
                    'cityName' => 'New Delhi',
                    'regionName' => 'Delhi',
                    'countryName' => 'India',
                    'timezone' => 'Asia/Kolkata',
                ];
            }

            $geoData = [
                'ip' => $ip,
                'lat' => $position->latitude,
                'lon' => $position->longitude,
                'city' => $position->cityName,
                'region' => $position->regionName,
                'country' => $position->countryName,
                'timezone' => $position->timezone,
            ];

            $latitude = $geoData['lat'];
            $longitude = $geoData['lon'];
            $timezone = $geoData['timezone'];

            $time = now($timezone)->format('H:i');
            $lang = $req->lang ?? 'en';
            $panchangCacheKey = "{$date}|" . round((float) $latitude, 2) . '|' . round((float) $longitude, 2) . "|{$lang}";

            $panchangData = AstroCacheService::remember('panchang', $panchangCacheKey, function () use ($api_key, $date, $time, $latitude, $longitude, $timezone, $lang) {
                if (NavamshaService::isActive()) {
                    return app(NavamshaService::class)->getPanchang($date, $time, $latitude, $longitude, $this->getTimezoneOffset($timezone));
                }

                $curl = curl_init();
                curl_setopt_array($curl, [
                    CURLOPT_URL => 'https://api.vedicastroapi.com/v3-json/panchang/panchang?api_key=' . $api_key->value . '&date=' . $date . '&tz=' . $this->getTimezoneOffset($timezone) . '&lat=' . $latitude . '&lon=' . $longitude . '&time=' . $time . '&lang=' . $lang,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING => '',
                    CURLOPT_MAXREDIRS => 10,
                    CURLOPT_TIMEOUT => 0,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                    CURLOPT_CUSTOMREQUEST => 'GET',
                ]);
                $response = curl_exec($curl);
                curl_close($curl);

                return json_decode($response, true);
            }, 43200, fn ($d) => is_array($d) && !empty($d['response']) && (int) ($d['status'] ?? 200) === 200);

            return response()->json([
                'recordList' => $panchangData,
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

    private function getTimezoneOffset($timezone)
    {
        $time = new \DateTime('now', new \DateTimeZone($timezone));
        return $time->getOffset() / 3600;  // Convert seconds to hours
    }

    public function getKundaliPrice(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }
            $kundali = Kundali::where('createdBy', '=', $id)->count();

            $kundali_price = KundaliPrice::all();

            return response()->json([
                'recordList' => $kundali_price,
                'isFreeSession' => $kundali > 0 ? false : true,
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

    // Dynamic part
    public function getKundliViaVedic($lang = 'en', $name, $lat, $long, $dob, $tob, $timezone, $pob, $pdfType = 'small', $match_type = 'north', $company_name, $company_address, $company_website, $company_email, $company_number)
    {
        $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();

        $formattedBirthDate = date('d/m/Y', strtotime($dob));
        $apiUrl = 'https://api.vedicastroapi.com/v3-json/pdf/horoscope-queue?';

        $queryParams = http_build_query([
            'name' => $name,
            'dob' => $formattedBirthDate,
            'tob' => $tob,
            'lat' => $lat,
            'lon' => $long,
            'tz' => $timezone,
            'pob' => $pob,
            'api_key' => $api_key->value,
            'lang' => $lang,
            'style' => $match_type,
            'color' => '140',
            'pdf_type' => $pdfType,
            'company_name' => $company_name,
            'address' => $company_address,
            'website' => $company_website,
            'email' => $company_email,
            'phone' => $company_number,
        ]);

        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $apiUrl . $queryParams,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
        ));
        $response = curl_exec($curl);

        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($httpCode == 200) {
            $response = json_decode($response);
            // Return the PDF URL directly from the API response
            return $response->response;
        } else {
            // Handle error (e.g., log or return an error message)
            return false;
        }
    }

    // Get kundali
    public function getKundalis(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }

            $kundali = Kundali::query();
            $kundali->where('createdBy', '=', $id)->where('forMatch', 0)->orderByDesc('created_at');
            $kundaliCount = Kundali::query();
            $kundaliCount
                ->where('createdBy', '=', $id)
                ->where('forMatch', 0)
                ->count();
            if ($s = $req->input(key: 's')) {
                $kundali->whereRaw(sql: "name LIKE '%" . $s . "%' ");
            }

            return response()->json([
                'recordList' => $kundali->get(),
                'status' => 200,
                'totalRecords' => $id,
                'kundliList' => []
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    // dynamic part
    public function getKundali(Request $req, $id)
    {
        try {
            $kundali = Kundali::where('id', $id)->first();
            $dob = date('d/m/Y', strtotime($kundali->birthDate));
            return response()->json([
                'message' => 'Kundali update sucessfully',
                'recordList' => ['status' => 200, 'response' => url('public/' . $kundali->pdf_link)],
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

    // Update kundali
    public function updateKundali(Request $req, $id)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $req->validate = ([
                'name',
                'gender',
                'birthDate',
                'birthTime',
                'birthPlace',
            ]);

            $kundali = Kundali::find($id);
            if ($kundali) {
                $kundali->name = $req->name;
                $kundali->gender = $req->gender;
                $kundali->birthDate = $req->birthDate;
                $kundali->birthTime = $req->birthTime;
                $kundali->birthPlace = $req->birthPlace;
                $kundali->latitude = $req->latitude;
                $kundali->longitude = $req->longitude;
                $kundali->timezone = $req->timezone;
                $kundali->update();
                return response()->json([
                    'message' => 'Kundali update sucessfully',
                    'recordList' => $kundali,
                    'status' => 200,
                ], 200);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    // Delete kundali
    public function deleteKundali(Request $req)
    {
        try {
            $user = Auth::guard('api')->user();
            if (!$user) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }

            $ids = array_values(array_filter(array_map('intval', array_merge(
                (array) ($req->input('ids') ?? []),
                [$req->input('id'), $req->input('female_id')]
            ))));

            if (empty($ids)) {
                return response()->json(['message' => 'Kundali ID is required', 'status' => 400], 400);
            }

            $deleted = Kundali::whereIn('id', $ids)
                ->where('createdBy', $user->id)
                ->delete();

            if ($deleted > 0) {
                return response()->json([
                    'message' => 'Kundali delete Sucessfully',
                    'status' => 200,
                ], 200);
            }

            return response()->json([
                'message' => 'Kundali not found',
                'status' => 404,
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    // Show single kundali
    public function kundaliShow($id)
    {
        try {
            $kundali = Kundali::find($id);
            if ($kundali) {
                return response()->json([
                    'recordList' => $kundali,
                    'status' => 200,
                ], 200);
            } else {
                return response()->json([
                    'message' => 'Kundali is not found',
                    'status' => 404,
                ], 404);
            }
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function removeFromTrackPlanet(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }
            $data = array(
                'isForTrackPlanet' => false,
            );
            DB::table('kundalis')->where('createdBy', '=', $id)->where('isForTrackPlanet', '=', true)->update($data);
            return response()->json([
                'message' => 'Remove Kundali Successfully',
                'status' => 200,
                'id' => $id,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => false,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }

    public function addForTrackPlanet(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            }
            $data = array(
                'isForTrackPlanet' => true,
            );
            DB::table('kundalis')->where('id', '=', $req->id)->update($data);
            return response()->json([
                'message' => 'Kundali Add Successfully',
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

    public function getForTrackPlanet(Request $req)
    {
        try {
            if (!Auth::guard('api')->user()) {
                return response()->json(['error' => 'Unauthorized', 'status' => 401], 401);
            } else {
                $id = Auth::guard('api')->user()->id;
            }
            $trackPlanetKundali = DB::table('kundalis')->where('createdBy', '=', $id)->where('isForTrackPlanet', '=', true)->get();

            return response()->json([
                'recordList' => $trackPlanetKundali,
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

    private function resolveKundaliInput(Request $request)
    {
        $kundaliId = $request->id ?? $request->kundali_id;
        $kundali = $kundaliId ? Kundali::where('id', $kundaliId)->first() : null;

        if ($request->userId) {
            $intakeForm = DB::table('intakeform')->where('userId', $request->userId)->latest()->first();
            if ($intakeForm && $intakeForm->latitude && $intakeForm->longitude && $intakeForm->timezone) {
                $kundali = (object) [
                    'name' => $intakeForm->name,
                    'gender' => $intakeForm->gender,
                    'birthDate' => $intakeForm->birthDate,
                    'birthTime' => $intakeForm->birthTime,
                    'latitude' => $intakeForm->latitude,
                    'longitude' => $intakeForm->longitude,
                    'birthPlace' => $intakeForm->birthPlace,
                    'timezone' => $intakeForm->timezone,
                ];
            }
        }

        return $kundali;
    }

    public function getBasicKundali(Request $request)
    {
        $kundali = $this->resolveKundaliInput($request);
        if (!$kundali) {
            return response()->json(['message' => 'Kundali not found', 'status' => 404], 404);
        }
        $lang = $request->language ?? ($request->lang ?? 'en');
        $sig = AstroCacheService::kundaliSignature($kundali) . '|' . $lang;

        $planetData = AstroCacheService::remember('kundali_basic', $sig, function () use ($kundali, $lang, $sig) {
            $cachedReport = AstroCacheService::getIfValid('kundali_report', $sig, null, fn ($d) => AstroCacheService::isHealthyKundaliReport($d));
            if (!empty($cachedReport['planet'])) {
                return $cachedReport['planet'];
            }
            if (NavamshaService::isActive()) {
                return app(NavamshaService::class)->getPlanetDetails($kundali);
            }
            if (AstrologyApiService::isActive()) {
                return app(AstrologyApiService::class)->getPlanetDetails($kundali, $lang);
            }

            $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();
            return Http::get('https://api.vedicastroapi.com/v3-json/horoscope/planet-details', [
                'dob' => date('d/m/Y', strtotime($kundali->birthDate)),
                'tob' => Carbon::parse($kundali->birthTime)->format('H:i'),
                'tz' => $kundali->timezone,
                'lat' => $kundali->latitude,
                'lon' => $kundali->longitude,
                'api_key' => $api_key->value,
                'lang' => $lang,
            ])->json();
        }, null, function ($data) {
            if (!AstroCacheService::isHealthyResponse($data)) {
                return false;
            }
            if (AstrologyApiService::isActive() && empty($data['response']['avakhada'])) {
                return false;
            }
            return true;
        });

        return response()->json([
            'message' => 'Kundali Report Fetched Successfully',
            'recordList' => $kundali,
            'planetDetails' => $planetData,
            'avakhada' => $planetData['response']['avakhada'] ?? [],
            'status' => 200,
        ], 200);
    }

    // Get Chart
    public function getChartKundali(Request $request)
    {
        $kundali = $this->resolveKundaliInput($request);
        if (!$kundali) {
            return response()->json(['message' => 'Kundali not found', 'status' => 404], 404);
        }
        $lang = $request->language ?? ($request->lang ?? 'en');
        $div = $request->div ?? 'D1';
        $style = strtolower(trim((string) ($request->style ?? 'north'))) === 'south' ? 'south' : 'north';
        $sig = AstroCacheService::kundaliSignature($kundali) . "|{$div}|{$style}|{$lang}";

        $chartBody = AstroCacheService::remember('kundali_chart', $sig, function () use ($kundali, $div, $style, $lang) {
            if (NavamshaService::isActive()) {
                return app(NavamshaService::class)->getChartSvg($kundali, $div, $style);
            }
            if (AstrologyApiService::isActive()) {
                return app(AstrologyApiService::class)->getChartSvg($kundali, $div, $lang, $style);
            }

            $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();
            return Http::get('https://api.vedicastroapi.com/v3-json/horoscope/chart-image', [
                'dob' => date('d/m/Y', strtotime($kundali->birthDate)),
                'tob' => Carbon::parse($kundali->birthTime)->format('H:i'),
                'tz' => $kundali->timezone,
                'lat' => $kundali->latitude,
                'lon' => $kundali->longitude,
                'api_key' => $api_key->value,
                'lang' => $lang,
                'div' => $div,
                'font_size' => 24,
                'font_style' => 'roboto',
                'style' => $style,
                'color' => '#F0D08D',
                'stroke' => 2,
                'colorful_planets' => 1
            ])->body();
        }, null, fn ($body) => is_string($body) && str_contains($body, '<svg'));

        return response()->json([
            'message' => 'Kundali Report Fetched Successfully',
            'chartDetails' => $chartBody,
            'style' => $style,
            'status' => 200,
        ], 200);
    }

    // Batch Divisional Charts by Style (north | south)
    public function getChartsByStyle(Request $request)
    {
        $kundali = $this->resolveKundaliInput($request);
        if (!$kundali) {
            return response()->json(['message' => 'Kundali not found', 'status' => 404], 404);
        }
        $lang = $request->language ?? ($request->lang ?? 'en');
        $style = strtolower(trim((string) ($request->style ?? 'south'))) === 'north' ? 'north' : 'south';
        $divs = [
            'D1', 'D2', 'D3', 'D4', 'D5', 'D7', 'D8', 'D9', 'D10',
            'D12', 'D16', 'D20', 'D24', 'D27', 'D40', 'D45', 'D60', 'D30',
            'chalit', 'sun', 'moon', 'kp_chalit'
        ];
        $sig = AstroCacheService::kundaliSignature($kundali) . "|{$style}|{$lang}";

        $charts = AstroCacheService::remember("kundali_charts_{$style}", $sig, function () use ($kundali, $divs, $style, $lang) {
            if ($style === 'north') {
                $cachedReport = AstroCacheService::getIfValid('kundali_report', AstroCacheService::kundaliSignature($kundali) . '|' . $lang, null, fn ($d) => AstroCacheService::isHealthyKundaliReport($d));
                if (!empty($cachedReport['charts'])) {
                    return $cachedReport['charts'];
                }
            }
            if (NavamshaService::isActive()) {
                $out = [];
                foreach ($divs as $div) {
                    $out[$div] = app(NavamshaService::class)->getChartSvg($kundali, $div, $style);
                }
                return $out;
            }
            if (AstrologyApiService::isActive()) {
                return app(AstrologyApiService::class)->getChartsByStyle($kundali, $divs, $lang, $style);
            }

            $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();
            $chartsPool = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($divs, $kundali, $api_key, $lang, $style) {
                $requests = [];
                foreach ($divs as $div) {
                    $requests[] = $pool->as($div)->get('https://api.vedicastroapi.com/v3-json/horoscope/chart-image', [
                        'name' => $kundali->name,
                        'dob' => date('d/m/Y', strtotime($kundali->birthDate)),
                        'tob' => Carbon::parse($kundali->birthTime)->format('H:i'),
                        'lat' => $kundali->latitude,
                        'lon' => $kundali->longitude,
                        'tz' => $kundali->timezone,
                        'div' => $div,
                        'api_key' => $api_key->value,
                        'lang' => $lang,
                        'font_size' => 14,
                        'font_style' => 'roboto',
                        'style' => $style,
                        'color' => '#F0D08D',
                        'size' => '300',
                        'stroke' => 2,
                        'colorful_planets' => 1,
                    ]);
                }
                return $requests;
            });

            $out = [];
            foreach ($divs as $div) {
                $resp = $chartsPool[$div] ?? null;
                if ($resp instanceof \Illuminate\Http\Client\Response && $resp->successful() && preg_match('/<svg.*?<\/svg>/s', $resp->body(), $m)) {
                    $out[$div] = $m[0];
                } else {
                    $out[$div] = "No SVG found for div {$div}";
                }
            }
            return $out;
        }, null, fn ($c) => is_array($c) && is_string($c['D1'] ?? null) && str_contains($c['D1'], '<svg'));

        return response()->json([
            'message' => 'Kundali Charts Fetched Successfully',
            'style' => $style,
            'charts' => $charts,
            'status' => 200,
        ], 200);
    }

    // KP Details (Planets, House Cusps, Significators)
    public function getKpKundali(Request $request)
    {
        $kundali = $this->resolveKundaliInput($request);
        if (!$kundali) {
            return response()->json(['message' => 'Kundali not found', 'status' => 404], 404);
        }
        $lang = $request->language ?? ($request->lang ?? 'en');
        $sig = AstroCacheService::kundaliSignature($kundali) . '|' . $lang;

        $kpData = AstroCacheService::remember('kundali_kp', $sig, function () use ($kundali, $lang, $sig) {
            $cachedReport = AstroCacheService::getIfValid('kundali_report', $sig, null, fn ($d) => AstroCacheService::isHealthyKundaliReport($d));
            if (!empty($cachedReport['kpPlanets']['response'])) {
                return [
                    'kpPlanets' => $cachedReport['kpPlanets'],
                    'kpHouseCusps' => $cachedReport['kpHouseCusps'] ?? ['status' => 404, 'response' => []],
                    'kpHouseSignificator' => $cachedReport['kpHouseSignificator'] ?? ['status' => 404, 'response' => []],
                    'kpPlanetSignificator' => $cachedReport['kpPlanetSignificator'] ?? ['status' => 404, 'response' => []],
                ];
            }
            if (AstrologyApiService::isActive()) {
                return app(AstrologyApiService::class)->getKpDetails($kundali, $lang);
            }
            return [
                'kpPlanets' => ['status' => 404, 'response' => []],
                'kpHouseCusps' => ['status' => 404, 'response' => []],
                'kpHouseSignificator' => ['status' => 404, 'response' => []],
                'kpPlanetSignificator' => ['status' => 404, 'response' => []],
            ];
        }, null, fn ($d) => is_array($d) && !empty($d['kpPlanets']['response']));

        return response()->json([
            'message' => 'KP Details Fetched Successfully',
            'kpPlanets' => $kpData['kpPlanets'] ?? ['status' => 404, 'response' => []],
            'kpHouseCusps' => $kpData['kpHouseCusps'] ?? ['status' => 404, 'response' => []],
            'kpHouseSignificator' => $kpData['kpHouseSignificator'] ?? ['status' => 404, 'response' => []],
            'kpPlanetSignificator' => $kpData['kpPlanetSignificator'] ?? ['status' => 404, 'response' => []],
            'status' => 200,
        ], 200);
    }

    // Get Ashtak Varga And Binastakvarga
    public function getAstakvargaKundali(Request $request)
    {
        $kundali = $this->resolveKundaliInput($request);
        if (!$kundali) {
            return response()->json(['message' => 'Kundali not found', 'status' => 404], 404);
        }
        $lang = $request->language ?? 'en';
        $sig = AstroCacheService::kundaliSignature($kundali) . '|' . $lang;

        $responseData = AstroCacheService::remember('kundali_ashtakvarga', $sig, function () use ($kundali, $lang, $sig) {
            $cachedReport = AstroCacheService::getIfValid('kundali_report', $sig, null, fn ($d) => AstroCacheService::isHealthyKundaliReport($d));
            if (!empty($cachedReport['ashtakvarga']) && !empty($cachedReport['binnashtakvarga'])) {
                return [
                    'message' => 'Kundali Report Fetched Successfully',
                    'ashtakvarga' => $cachedReport['ashtakvarga'],
                    'binnashtakvarga' => $cachedReport['binnashtakvarga'],
                    'status' => 200,
                ];
            }
            if (NavamshaService::isActive()) {
                $ashData = app(NavamshaService::class)->getAshtakvarga($kundali);
                return [
                    'message' => 'Kundali Report Fetched Successfully',
                    'ashtakvarga' => $ashData['ashtakvarga'],
                    'binnashtakvarga' => $ashData['binnashtakvarga'],
                    'status' => 200,
                ];
            }
            if (AstrologyApiService::isActive()) {
                $ashData = app(AstrologyApiService::class)->getAshtakvarga($kundali, $lang);
                return [
                    'message' => 'Kundali Report Fetched Successfully',
                    'ashtakvarga' => $ashData['ashtakvarga'],
                    'binnashtakvarga' => $ashData['binnashtakvarga'],
                    'status' => 200,
                ];
            }

            $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();
            $params = [
                'dob' => date('d/m/Y', strtotime($kundali->birthDate)),
                'tob' => Carbon::parse($kundali->birthTime)->format('H:i'),
                'tz' => $kundali->timezone,
                'lat' => $kundali->latitude,
                'lon' => $kundali->longitude,
                'api_key' => $api_key->value,
                'lang' => $lang,
            ];

            $responses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($params) {
                return [
                    $pool->as('ashtakvarga')->get('https://api.vedicastroapi.com/v3-json/horoscope/ashtakvarga', $params),
                    $pool->as('binnashtakvarga')->get('https://api.vedicastroapi.com/v3-json/horoscope/binnashtakvarga', array_merge($params, ['planet' => 'Sun'])),
                ];
            });

            return [
                'message' => 'Kundali Report Fetched Successfully',
                'ashtakvarga' => $responses['ashtakvarga']->json(),
                'binnashtakvarga' => $responses['binnashtakvarga']->json(),
                'status' => 200,
            ];
        }, null, fn ($d) => is_array($d)
            && (int) ($d['ashtakvarga']['status'] ?? 0) === 200
            && array_sum($d['ashtakvarga']['response']['ashtakvarga_total'] ?? []) > 0);

        return response()->json($responseData, 200);
    }

    // Ascendenat Report
    public function getAscendantKundali(Request $request)
    {
        $kundali = $this->resolveKundaliInput($request);
        if (!$kundali) {
            return response()->json(['message' => 'Kundali not found', 'status' => 404], 404);
        }
        $lang = $request->language ?? ($request->lang ?? 'en');
        $sig = AstroCacheService::kundaliSignature($kundali) . '|' . $lang;

        $ascendantData = AstroCacheService::remember('kundali_ascendant', $sig, function () use ($kundali, $lang, $sig) {
            $cachedReport = AstroCacheService::getIfValid('kundali_report', $sig, null, fn ($d) => AstroCacheService::isHealthyKundaliReport($d));
            if (!empty($cachedReport['ascendantReport'])) {
                return $cachedReport['ascendantReport'];
            }
            if (NavamshaService::isActive()) {
                return app(NavamshaService::class)->getAscendantReport($kundali);
            }
            if (AstrologyApiService::isActive()) {
                return app(AstrologyApiService::class)->getAscendantReport($kundali, $lang);
            }

            $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();
            return Http::get('https://api.vedicastroapi.com/v3-json/horoscope/ascendant-report', [
                'dob' => date('d/m/Y', strtotime($kundali->birthDate)),
                'tob' => Carbon::parse($kundali->birthTime)->format('H:i'),
                'tz' => $kundali->timezone,
                'lat' => $kundali->latitude,
                'lon' => $kundali->longitude,
                'api_key' => $api_key->value,
                'lang' => $lang,
            ])->json();
        }, null, fn ($d) => AstroCacheService::isHealthyResponse($d) && ($d['response'][0]['ascendant'] ?? 'N/A') !== 'N/A');

        return response()->json([
            'message' => 'Kundali Report Fetched Successfully',
            'ascendant' => $ascendantData,
            'status' => 200,
        ], 200);
    }

    // Planet Report
    public function getPlanetKundali(Request $request)
    {
        $kundali = $this->resolveKundaliInput($request);
        if (!$kundali) {
            return response()->json(['message' => 'Kundali not found', 'status' => 404], 404);
        }
        $lang = $request->language ?? ($request->lang ?? 'en');
        $planet = trim((string) ($request->planet ?? ($request->planet_name ?? '')));
        $reportSig = AstroCacheService::kundaliSignature($kundali) . '|' . $lang;

        if ($planet === '') {
            $cachedReport = AstroCacheService::getIfValid('kundali_report', $reportSig, null, fn ($d) => AstroCacheService::isHealthyKundaliReport($d));
            if (!empty($cachedReport['planetReport'])) {
                return response()->json([
                    'message' => 'Kundali Report Fetched Successfully',
                    'planetReport' => $cachedReport['planetReport'],
                    'status' => 200,
                ], 200);
            }
            $allPlanets = ['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn', 'Rahu', 'Ketu'];
            $allReports = [];
            foreach ($allPlanets as $pName) {
                $pSig = AstroCacheService::kundaliSignature($kundali) . '|' . strtolower($pName) . '|' . $lang;
                $allReports[$pName] = AstroCacheService::remember('kundali_planet', $pSig, function () use ($kundali, $pName, $lang) {
                    if (NavamshaService::isActive()) {
                        return app(NavamshaService::class)->getPlanetReport($kundali, $pName);
                    }
                    if (AstrologyApiService::isActive()) {
                        return app(AstrologyApiService::class)->getPlanetReport($kundali, $pName, $lang);
                    }
                    $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();
                    return Http::get('https://api.vedicastroapi.com/v3-json/horoscope/planet-report', [
                        'dob' => date('d/m/Y', strtotime($kundali->birthDate)),
                        'tob' => Carbon::parse($kundali->birthTime)->format('H:i'),
                        'tz' => $kundali->timezone,
                        'lat' => $kundali->latitude,
                        'lon' => $kundali->longitude,
                        'api_key' => $api_key->value,
                        'lang' => $lang,
                        'planet' => $pName,
                    ])->json();
                }, null, fn ($d) => AstroCacheService::isHealthyPlanetReport($d));
            }
            return response()->json([
                'message' => 'Kundali Report Fetched Successfully',
                'planetReport' => $allReports,
                'status' => 200,
            ], 200);
        }

        $sig = AstroCacheService::kundaliSignature($kundali) . '|' . strtolower($planet) . '|' . $lang;

        $planetReportData = AstroCacheService::remember('kundali_planet', $sig, function () use ($kundali, $planet, $lang, $reportSig) {
            $cachedReport = AstroCacheService::getIfValid('kundali_report', $reportSig, null, fn ($d) => AstroCacheService::isHealthyKundaliReport($d));
            $planetKey = ucfirst(strtolower($planet));
            if (!empty($cachedReport['planetReport'][$planetKey]) && AstroCacheService::isHealthyPlanetReport($cachedReport['planetReport'][$planetKey])) {
                return $cachedReport['planetReport'][$planetKey];
            }
            if (NavamshaService::isActive()) {
                return app(NavamshaService::class)->getPlanetReport($kundali, $planet);
            }
            if (AstrologyApiService::isActive()) {
                return app(AstrologyApiService::class)->getPlanetReport($kundali, $planet, $lang);
            }

            $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();
            return Http::get('https://api.vedicastroapi.com/v3-json/horoscope/planet-report', [
                'dob' => date('d/m/Y', strtotime($kundali->birthDate)),
                'tob' => Carbon::parse($kundali->birthTime)->format('H:i'),
                'tz' => $kundali->timezone,
                'lat' => $kundali->latitude,
                'lon' => $kundali->longitude,
                'api_key' => $api_key->value,
                'lang' => $lang,
                'planet' => $planet,
            ])->json();
        }, null, fn ($d) => AstroCacheService::isHealthyPlanetReport($d));

        return response()->json([
            'message' => 'Kundali Report Fetched Successfully',
            'planetReport' => $planetReportData,
            'status' => 200,
        ], 200);
    }

    // Dasha
    public function getDashaKundali(Request $request)
    {
        $kundali = $this->resolveKundaliInput($request);
        if (!$kundali) {
            return response()->json(['message' => 'Kundali not found', 'status' => 404], 404);
        }
        $lang = $request->language ?? 'en';
        $sig = AstroCacheService::kundaliSignature($kundali) . '|' . $lang;

        $responseData = AstroCacheService::remember('kundali_dasha', $sig, function () use ($kundali, $lang, $sig) {
            $cachedReport = AstroCacheService::getIfValid('kundali_report', $sig, null, fn ($d) => AstroCacheService::isHealthyKundaliReport($d));
            if (!empty($cachedReport['mahaDasha']) && !empty($cachedReport['antarDasha'])) {
                return [
                    'message' => 'Kundali Report Fetched Successfully',
                    'mahaDasha' => $cachedReport['mahaDasha'],
                    'mahaDashaPrediction' => $cachedReport['mahaDashaPrediction'] ?? [],
                    'antarDasha' => $cachedReport['antarDasha'],
                    'charDashaCurrent' => $cachedReport['charDashaCurrent'] ?? [],
                    'charDashaMain' => $cachedReport['charDashaMain'] ?? [],
                    'yoginiDashaMain' => $cachedReport['yoginiDashaMain'] ?? [],
                    'yoginiDashaSub' => $cachedReport['yoginiDashaSub'] ?? [],
                    'paryantarDasha' => $cachedReport['paryantarDasha'] ?? [],
                    'status' => 200,
                ];
            }
            if (NavamshaService::isActive()) {
                $dashaData = app(NavamshaService::class)->getDasha($kundali);
                return array_merge(['message' => 'Kundali Report Fetched Successfully'], $dashaData, ['status' => 200]);
            }
            if (AstrologyApiService::isActive()) {
                $dashaData = app(AstrologyApiService::class)->getDasha($kundali, $lang);
                return array_merge(['message' => 'Kundali Report Fetched Successfully'], $dashaData, ['status' => 200]);
            }

            $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();
            $commonParams = [
                'dob' => date('d/m/Y', strtotime($kundali->birthDate)),
                'tob' => Carbon::parse($kundali->birthTime)->format('H:i'),
                'tz' => $kundali->timezone,
                'lat' => $kundali->latitude,
                'lon' => $kundali->longitude,
                'api_key' => $api_key->value,
                'lang' => $lang,
            ];

            $responses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($commonParams) {
                return [
                    $pool->as('maha_dasha')->get('https://api.vedicastroapi.com/v3-json/dashas/maha-dasha', $commonParams),
                    $pool->as('maha_dasha_predictions')->get('https://api.vedicastroapi.com/v3-json/dashas/maha-dasha-predictions', $commonParams),
                    $pool->as('antar_dasha')->get('https://api.vedicastroapi.com/v3-json/dashas/antar-dasha', $commonParams),
                    $pool->as('char_dasha')->get('https://api.vedicastroapi.com/v3-json/dashas/char-dasha-current', $commonParams),
                    $pool->as('char_dasha_main')->get('https://api.vedicastroapi.com/v3-json/dashas/char-dasha-main', $commonParams),
                    $pool->as('yogini_dasha_main')->get('https://api.vedicastroapi.com/v3-json/dashas/yogini-dasha-main', $commonParams),
                    $pool->as('yogini_dasha_sub')->get('https://api.vedicastroapi.com/v3-json/dashas/yogini-dasha-sub', $commonParams),
                    $pool->as('paryantar_dasha')->get('https://api.vedicastroapi.com/v3-json/dashas/paryantar-dasha', $commonParams),
                ];
            });

            return [
                'message' => 'Kundali Report Fetched Successfully',
                'mahaDasha' => $responses['maha_dasha']->json(),
                'mahaDashaPrediction' => $responses['maha_dasha_predictions']->json(),
                'antarDasha' => $responses['antar_dasha']->json(),
                'charDashaCurrent' => $responses['char_dasha']->json(),
                'charDashaMain' => $responses['char_dasha_main']->json(),
                'yoginiDashaMain' => $responses['yogini_dasha_main']->json(),
                'yoginiDashaSub' => $responses['yogini_dasha_sub']->json(),
                'paryantarDasha' => $responses['paryantar_dasha']->json(),
                'status' => 200,
            ];
        }, null, fn ($d) => is_array($d) && (int) ($d['mahaDasha']['status'] ?? 0) === 200);

        return response()->json($responseData, 200);
    }

    // Dosha
    public function getDoshaKundali(Request $request)
    {
        $kundali = $this->resolveKundaliInput($request);
        if (!$kundali) {
            return response()->json(['message' => 'Kundali not found', 'status' => 404], 404);
        }
        $lang = $request->language ?? 'en';
        $sig = AstroCacheService::kundaliSignature($kundali) . '|' . $lang;

        $responseData = AstroCacheService::remember('kundali_dosha', $sig, function () use ($kundali, $lang, $sig) {
            $cachedReport = AstroCacheService::getIfValid('kundali_report', $sig, null, fn ($d) => AstroCacheService::isHealthyKundaliReport($d));
            if (!empty($cachedReport['mangalDosh'])) {
                return [
                    'message' => 'Kundali Report Fetched Successfully',
                    'mangalDosh' => $cachedReport['mangalDosh'],
                    'kaalsarpDosh' => $cachedReport['kaalsarpDosh'] ?? [],
                    'manglikDosh' => $cachedReport['manglikDosh'] ?? [],
                    'pitraDosh' => $cachedReport['pitraDosh'] ?? [],
                    'papasamayaDosh' => $cachedReport['papasamayaDosh'] ?? [],
                    'status' => 200,
                ];
            }
            if (NavamshaService::isActive()) {
                $doshaData = app(NavamshaService::class)->getDosha($kundali);
                return array_merge(['message' => 'Kundali Report Fetched Successfully'], $doshaData, ['status' => 200]);
            }
            if (AstrologyApiService::isActive()) {
                $doshaData = app(AstrologyApiService::class)->getDosha($kundali, $lang);
                return array_merge(['message' => 'Kundali Report Fetched Successfully'], $doshaData, ['status' => 200]);
            }

            $api_key = DB::table('systemflag')->where('name', 'vedicAstroAPI')->first();
            $params = [
                'dob' => date('d/m/Y', strtotime($kundali->birthDate)),
                'tob' => Carbon::parse($kundali->birthTime)->format('H:i'),
                'tz' => $kundali->timezone,
                'lat' => $kundali->latitude,
                'lon' => $kundali->longitude,
                'api_key' => $api_key->value,
                'lang' => $lang,
            ];

            $responses = Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($params) {
                return [
                    $pool->as('mangal_dosh')->get('https://api.vedicastroapi.com/v3-json/dosha/mangal-dosh', $params),
                    $pool->as('kaalsarp_dosh')->get('https://api.vedicastroapi.com/v3-json/dosha/kaalsarp-dosh', $params),
                    $pool->as('manglik_dosh')->get('https://api.vedicastroapi.com/v3-json/dosha/manglik-dosh', $params),
                    $pool->as('pitra_dosh')->get('https://api.vedicastroapi.com/v3-json/dosha/pitra-dosh', $params),
                    $pool->as('papasamaya')->get('https://api.vedicastroapi.com/v3-json/dosha/papasamaya', $params),
                ];
            });

            return [
                'message' => 'Kundali Report Fetched Successfully',
                'mangalDosh' => $responses['mangal_dosh']->json(),
                'kaalsarpDosh' => $responses['kaalsarp_dosh']->json(),
                'manglikDosh' => $responses['manglik_dosh']->json(),
                'pitraDosh' => $responses['pitra_dosh']->json(),
                'papasamayaDosh' => $responses['papasamaya']->json(),
                'status' => 200,
            ];
        }, null, fn ($d) => is_array($d) && (int) ($d['mangalDosh']['status'] ?? 0) === 200);

        return response()->json($responseData, 200);
    }
}

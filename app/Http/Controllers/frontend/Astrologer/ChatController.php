<?php

namespace App\Http\Controllers\frontend\Astrologer;

use App\Http\Controllers\Controller;
use App\Models\Puja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use App\Models\UserModel\AstromallProduct;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Session\Session;

class ChatController extends Controller
{
    public function astrologerchat(Request $request)
    {

        if(!astroauthcheck())
            return redirect()->route('front.astrologerlogin');

        $chatrequest=DB::table('chatrequest')->where('userId',$request->partnerId)->where('id',$request->chatId)->first();
        if (empty($chatrequest)) {
            return redirect()->route('front.astrologerindex');
        }


            $session = new Session();
            $token = $session->get('astrotoken');

        Artisan::call('cache:clear');

        $getUser = Http::withoutVerifying()->post(url('/') . '/api/getUserById', [
            'userId' => $request->partnerId,
        ])->json();

        $astromallProduct = AstromallProduct::query();
        $astromallProduct->where('isActive', '=', true);
        $astromallProduct->where('isDelete', '=', false);
        if ($s = $request->input(key:'s')) {
            $astromallProduct->whereRaw(sql:"name LIKE '%" . $s . "%' ");
        }
        $astromallProduct= $astromallProduct->get();


        $getsystemflag = DB::table('systemflag')
        ->get();
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();

        $currentDatetime = \Carbon\Carbon::now();
        $astroIdForPuja = astroauthcheck()['astrologerId'] ?? null;
        $basePujaQuery = function () use ($astroIdForPuja) {
            return Puja::where('puja_status', 1)
                ->where('isAdminApproved', 'Approved')
                ->where(function ($q) use ($astroIdForPuja) {
                    $q->where('created_by', 'admin')
                        ->orWhere(function ($q2) use ($astroIdForPuja) {
                            $q2->where('created_by', 'astrologer');
                            if ($astroIdForPuja) {
                                $q2->where('astrologerId', $astroIdForPuja);
                            }
                        });
                });
        };

        $pujalists = $basePujaQuery()
            ->where(function ($q) use ($currentDatetime) {
                $q->where('puja_start_datetime', '>', $currentDatetime)
                    ->orWhereNull('puja_start_datetime');
            })
            ->orderBy('id', 'DESC')
            ->get();

        if ($pujalists->isEmpty()) {
            $pujalists = $basePujaQuery()->orderBy('id', 'DESC')->get();
        }


        return view('frontend.astrologers.pages.astrologer-chatpage', [
            // 'getAstrologer' => $getAstrologer,
            'chatrequest' => $chatrequest,
            // 'getUserNotification' => $getUserNotification,
            'getUser' => $getUser,
            'astromallProduct'=>$astromallProduct,
            'currency'=>$currency,
            'pujalists'=>$pujalists,
        ]);
    }

    public function chatStatus(Request $request)
    {
        $chatId = $request->query('chatId');
        $chat =DB::table('chatrequest')->where('id',$chatId)->first();
        return response()->json(['chatStatus' => $chat->chatStatus ?? null]);
    }
}

<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\AdminModel\SystemFlag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Session\Session;

class WalletController extends Controller
{
    public function getMyWallet(Request $request)
    {
        Artisan::call('cache:clear');

        if(!authcheck())
            return redirect()->route('front.home');

        $session = new Session();
        $token = $session->get('token');

        $getUserById = Http::withoutVerifying()->post(url('/') . '/api/getUserById',[
            'userId' => authcheck()['id'],
            'token' => $token,
        ])->json();



        $getProfile = Http::withoutVerifying()->post(url('/') . '/api/getProfile',[
            'token' => $token,
        ])->json();


        $getsystemflag = SystemFlag::all();
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();

        $perPage = 20;
        $paymentPage = max(1, (int) $request->input('payment_page', 1));
        $transPage = max(1, (int) $request->input('trans_page', 1));

        $payments = $getUserById['recordList'][0]['paymentLogs']['payment'] ?? [];
        if (isset($getUserById['recordList'][0]['paymentLogs'])) {
            $getUserById['recordList'][0]['paymentLogs']['totalCount'] = $getUserById['recordList'][0]['paymentLogs']['totalCount'] ?? count($payments);
            $getUserById['recordList'][0]['paymentLogs']['payment'] = array_slice($payments, ($paymentPage - 1) * $perPage, $perPage);
        }

        $wallets = $getUserById['recordList'][0]['walletTransaction']['wallet'] ?? [];
        if (isset($getUserById['recordList'][0]['walletTransaction'])) {
            $getUserById['recordList'][0]['walletTransaction']['totalCount'] = $getUserById['recordList'][0]['walletTransaction']['totalCount'] ?? count($wallets);
            $getUserById['recordList'][0]['walletTransaction']['wallet'] = array_slice($wallets, ($transPage - 1) * $perPage, $perPage);
        }

        return view('frontend.pages.my-wallet', [
            'getUserById' => $getUserById,
            'getProfile' => $getProfile,
            'currency' => $currency,
            'paymentPage' => $paymentPage,
            'transPage' => $transPage,
            'perPage' => $perPage,
        ]);
    }
    public function walletRecharge(Request $request)
    {
        Artisan::call('cache:clear');

        if(!authcheck())
            return redirect()->route('front.home');

        $session = new Session();
        $token = $session->get('token');


        $getRechargeAmount = Http::withoutVerifying()->post(url('/') . '/api/getRechargeAmount',['token' => $token])->json();
        $getsystemflag = SystemFlag::all();


        $gstvalue = $getsystemflag->where('name', 'Gst')->first();
        $currency = $getsystemflag->where('name', 'currencySymbol')->first();

        $getamount = collect($getRechargeAmount['recordList']);
        $selectedamount = $getamount->first();

        $getProfile = Http::withoutVerifying()->post(url('/') . '/api/getProfile',[
            'token' => $token,
        ])->json();


        return view('frontend.pages.wallet-recharge', [
            'getRechargeAmount' => $getRechargeAmount,
            'gstvalue' => $gstvalue,
            'currency' => $currency,
            'selectedamount' => $selectedamount,
            'getProfile' => $getProfile,

        ]);
    }


}

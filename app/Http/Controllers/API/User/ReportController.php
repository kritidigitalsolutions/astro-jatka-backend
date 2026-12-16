<?php

namespace App\Http\Controllers\API\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function getCallHistory(Request $request)
    {
        return response()->json(['status' => 200, 'data' => []]);
    }

    public function getChatHistory(Request $request)
    {
        return response()->json(['status' => 200, 'data' => []]);
    }

    public function partnerWiseEarning(Request $request)
    {
        return response()->json(['status' => 200, 'data' => []]);
    }

    public function getAstrologerEarning(Request $request)
    {
        return response()->json(['status' => 200, 'data' => []]);
    }

    public function orderRequest(Request $request)
    {
        return response()->json(['status' => 200, 'data' => []]);
    }
}


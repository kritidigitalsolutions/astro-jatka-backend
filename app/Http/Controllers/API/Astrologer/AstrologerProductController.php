<?php

namespace App\Http\Controllers\API\Astrologer;

use App\Http\Controllers\Controller;
use App\Models\AstrologerModel\AstrologerProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AstrologerProductController extends Controller
{
    public function getAstrologerForProduct(Request $req)
    {
        try {
            $query = AstrologerProduct::query();
            if ($req->productId) {
                $query->where('productId', $req->productId);
            }
            if ($req->astrologerId) {
                $query->where('astrologerId', $req->astrologerId);
            }
            $products = $query->get();
            return response()->json([
                'recordList' => $products,
                'status' => 200,
                'message' => 'Success',
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'status' => 500,
            ], 500);
        }
    }
}


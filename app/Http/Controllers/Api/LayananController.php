<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class LayananController extends Controller
{
    public function index(): JsonResponse
    {
        $layanan = DB::table('layanan')
            ->select('id', 'nama_layanan', 'harga', 'deskripsi')
            ->orderBy('id')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $layanan,
        ]);
    }
}

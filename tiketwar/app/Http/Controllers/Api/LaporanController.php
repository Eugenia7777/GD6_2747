<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index(): JsonResponse
    {
        $jumlahPesanan = Pesanan::count();

        $totalPendapatan = Pesanan::where('status', Pesanan::LUNAS)
            ->sum('total');

        $perStatus = Pesanan::selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        return response()->json([
            'data' => [
                'jumlah_pesanan' => $jumlahPesanan,
                'total_pendapatan' => (int) $totalPendapatan,
                'per_status' => $perStatus,
            ],
        ]);
    }
}
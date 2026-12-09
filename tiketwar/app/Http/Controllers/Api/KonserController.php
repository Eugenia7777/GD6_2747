<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\KonserResource;
use App\Models\Konser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class KonserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Konser::with('promotor');

        if ($request->filled('kota')) {
            $query->where('kota', $request->kota);
        }

        $daftarKonser = $query->orderBy('tanggal')->get();

        return KonserResource::collection($daftarKonser);
    }

    public function show(Konser $konser): KonserResource
    {
        return new KonserResource($konser->load('promotor'));
    }
}

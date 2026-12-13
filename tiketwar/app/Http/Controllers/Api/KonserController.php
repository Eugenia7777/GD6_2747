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

    private function aturan(): array
    {
        return [
            'promotor_id' => ['required', 'exists:promotors,id'],
            'nama'        => ['required', 'string', 'max:255'],
            'kota'        => ['required', 'string', 'max:100'],
            'harga'       => ['required', 'integer', 'min:0'],
            'sisa'        => ['required', 'integer', 'min:0'],
            'tanggal'     => ['required', 'date'],
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->aturan());

        $konser = Konser::create($data);

        return (new KonserResource($konser->load('promotor')))
            ->response()
            ->setStatusCode(201);
    }

    public function update(Request $request, Konser $konser): KonserResource
    {
        $data = $request->validate($this->aturan());

        $konser->update($data);

        return new KonserResource($konser->load('promotor'));
    }

    public function destroy(Konser $konser)
    {
        if ($konser->pesanans()->exists()) {
            return response()->json([
                'message' => 'Konser tidak dapat dihapus karena sudah memiliki pesanan.',
            ], 409);
        }

        $konser->delete();

        return response()->noContent();
    }
}


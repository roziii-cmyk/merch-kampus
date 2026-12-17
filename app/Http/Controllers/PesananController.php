<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

class PesananController extends Controller
{
    private string $baseUrl = 'https://emsifa.github.io/api-wilayah-indonesia/api';

    public function create(): View
    {
        try {
            $res = Http::timeout(5)->get("{$this->baseUrl}/provinces.json");
            $provinsi = $res->successful() ? ($res->json() ?? []) : [];
        } catch (Throwable) {
            $provinsi = [];
        }

        return view('pesan', compact('provinsi'));
    }

    public function kota(string $idProvinsi): JsonResponse
    {
        if (! ctype_digit($idProvinsi)) {
            return response()->json([]);
        }

        try {
            $res = Http::timeout(5)->get("{$this->baseUrl}/regencies/{$idProvinsi}.json");
            $kota = $res->successful() ? ($res->json() ?? []) : [];
        } catch (Throwable) {
            $kota = [];
        }

        return response()->json($kota);
    }
}

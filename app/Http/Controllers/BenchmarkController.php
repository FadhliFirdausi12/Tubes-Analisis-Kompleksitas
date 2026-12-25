<?php

namespace App\Http\Controllers;

use App\Services\PopulationDataReader;
use App\Services\PopulationProjection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;


class BenchmarkController extends Controller
{
    private const REPS = 1000;

    public function index(PopulationDataReader $reader)
    {
        $wilayah = $reader->all();

        return view('analisis', [
            'wilayah' => $wilayah,
            'default' => $wilayah[0], 
        ]);
    }

    public function run(Request $request, PopulationDataReader $reader, PopulationProjection $projection): JsonResponse
    {

        $data = $request->validate([
            'wilayah'  => 'required|string',
            'sizes'    => 'required|array|min:1|max:12',
            'sizes.*'  => 'integer|min:1|max:10000',
            'iteratif' => 'required|boolean',
            'rekursif' => 'required|boolean',
        ]);

        if (! $data['iteratif'] && ! $data['rekursif']) {
            return response()->json(['message' => 'Pilih minimal satu algoritma.'], 422);
        }


        $w = $reader->find($data['wilayah']);
        if (! $w) {
            return response()->json(['message' => 'Wilayah tidak ditemukan.'], 422);
        }


        $r = $w['laju'] / 100;


        $rows = array_map(
            fn ($t) => $projection->benchmark($w['populasi'], $r, (int) $t, $data['iteratif'], $data['rekursif'], self::REPS),
            $data['sizes']
        );

        return response()->json(['wilayah' => $w, 'reps' => self::REPS, 'rows' => $rows]);
    }
}
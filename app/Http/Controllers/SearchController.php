<?php

namespace App\Http\Controllers;

use App\Models\Farmer;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function searchByNik(Request $request)
    {
        // Validasi input NIK
        $request->validate([
            'nik' => 'required|numeric',
        ]);

        // Query pencarian ke database berdasarkan NIK
        $data = Farmer::with(['subdistrict.district', 'dataHelps.program'])
            ->where('nik', $request->nik)
            ->first();

        if ($data) {
            $bantuan = $data->dataHelps->map(function ($dataHelp) {
                return $dataHelp->program ? $dataHelp->program->name : '-';
            })->filter(fn($val) => $val !== '-')->values();

            return response()->json([
                'success'      => true,
                'name'         => $data->name,
                'farmer_group' => $data->farmer_group,
                'subdistricts' => optional($data->subdistrict)->name,
                'districts'    => optional(optional($data->subdistrict)->district)->name,
                'land_area'    => $data->land_area,
                'bantuan'      => $bantuan,
            ]);
        } else {
            return response()->json(['success' => false]);
        }
    }
}

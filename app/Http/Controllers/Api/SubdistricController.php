<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Subdistrict;
use Illuminate\Http\Request;

class SubdistricController extends Controller
{
    /**
     * Display a listing of subdistricts.
     * Menerima filter:
     * - id_district        : single ID kecamatan
     * - id_districts       : koma-separated (multiple) ID kecamatan
     */
    public function index(Request $request)
    {
        $query = Subdistrict::query();

        // 1. Filter baru: id_districts (multiple) mis. "1,2,3"
        if ($request->has('id_districts') && $request->id_districts != '') {
            $ids = array_filter(array_map('intval', explode(',', $request->id_districts)));
            if (!empty($ids)) {
                $query->whereIn('id_district', $ids);
            }
        }
        // 2. Filter lama: single id_district
        elseif ($request->has('id_district') && $request->id_district != '') {
            $query->where('id_district', $request->id_district);
        }
        // 3. Filter lama: by name (untuk backward compatibility)
        elseif ($request->has('name') && $request->name != '') {
            $district = District::where('name', $request->name)->first();
            if ($district) {
                $query->where('id_district', $district->id);
            } else {
                return response()->json([]);
            }
        }

        $data = $query->get();

        return response()->json($data);
    }

    /**
     * Display subdistricts based on authenticated user's district ID.
     */
    public function getDistrictByID(Request $request)
    {
        $districtId = optional($request->user())->id_district;

        if (!$districtId) {
            return response()->json([]);
        }

        $data = Subdistrict::where('id_district', $districtId)->get();

        return response()->json($data);
    }
}
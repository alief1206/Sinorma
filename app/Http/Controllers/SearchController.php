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
            'nik' => 'required|digits:16',
        ]);

        $user = FuncController::getUser();

        \Illuminate\Support\Facades\Log::info('Search NIK lookup', [
            'user_id' => $user?->id,
            'role' => $user?->role,
            'nik_masked' => substr((string) $request->nik, 0, 6) . '******' . substr((string) $request->nik, -4),
            'ip' => $request->ip(),
        ]);

        // Query pencarian ke database berdasarkan NIK
        $query = Farmer::with(['subdistrict.district', 'dataHelps.program'])
            ->where('nik', $request->nik);

        if ($user && (int) $user->role === 2 && !empty($user->id_district)) {
            $query->whereHas('subdistrict', function ($q) use ($user) {
                $q->where('id_district', $user->id_district);
            });
        }

        $data = $query->first();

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

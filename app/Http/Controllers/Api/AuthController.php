<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => Str::ucfirst($validator->errors()->first()),
                'data' => null
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Pastikan email dan password benar.',
                'data' => null
            ], 422);
        }

        // Bersihkan token lama untuk IP/klien yang sama guna mencegah penumpukan token basi
        try {
            $user->tokens()->where('name', $request->ip())->delete();
        } catch (\Throwable $e) {}

        $token = $user->createToken($request->ip())->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'Berhasil login.',
            'data' => [
                'token' => $token,
                'user' => $user,
                'role' => $user->role,
                'id_district' => $user->id_district,
            ]
        ], 200);
    }

    public function logout(Request $request)
    {
        try {
            $accessToken = $request->bearerToken();
            if ($accessToken) {
                $token = PersonalAccessToken::findToken($accessToken);
                if ($token) {
                    $token->delete();
                }
            }

            return response()->json([
                'status' => true,
                'message' => 'Berhasil logout.',
                'data' => null
            ], 200);
        } catch (\Throwable $th) {
            return response()->json([
                'status' => false,
                'message' => 'Galat.',
                'data' => null
            ], 500);
        }
    }

    public function changeProfile(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => 'required',
            'password' => 'nullable|min:8|regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'data' => null
            ], 422);
        }

        $user->name = $request->name;

        if ($request->filled('password')) {
            $user->password = bcrypt($request->password);
        }

        $user->save();

        return response()->json([
            'status' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => null
        ], 200);
    }
}

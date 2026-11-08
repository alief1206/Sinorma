<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\District;
use Illuminate\Http\Request;

class DistricController extends Controller
{
    public function index()
    {
        $data = District::all();
        return response()->json($data);
    }
}

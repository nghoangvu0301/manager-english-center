<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\CenterInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CenterInfoController extends Controller
{
    public function index()
    {
        $centerInfos = CenterInfo::all();
        return response()->json( $centerInfos, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mission' => 'nullable|string',
            'vision' => 'nullable|string',
            'about_text' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $centerInfo = CenterInfo::create($request->all());
        return response()->json( $centerInfo, 201);
    }

    public function show(CenterInfo $centerInfo)
    {
        return response()->json( $centerInfo, 200);
    }

    public function update(Request $request, CenterInfo $centerInfo)
    {
        $validator = Validator::make($request->all(), [
            'mission' => 'nullable|string',
            'vision' => 'nullable|string',
            'about_text' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $centerInfo->update($request->all());
        return response()->json( $centerInfo, 200);
    }

    public function destroy(CenterInfo $centerInfo)
    {
        $centerInfo->delete();
        return response()->json(null, 204);
    }
}
<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\CmsContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CmsContentController extends Controller
{
    public function index()
    {
        $contents = CmsContent::with('updatedBy')->paginate(10);
        return response()->json( $contents, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:banner,page,section',
            'content' => 'required|string',
            'position' => 'nullable|string|max:255',
            'updated_by' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json( $validator->errors(), 422);
        }

        $content = CmsContent::create($request->all());
        return response()->json(['data' => $content->load('updatedBy')], 201);
    }

    public function show(CmsContent $cmsContent)
    {
        return response()->json( $cmsContent->load('updatedBy'), 200);
    }

    public function update(Request $request, CmsContent $cmsContent)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'required|in:banner,page,section',
            'content' => 'required|string',
            'position' => 'nullable|string|max:255',
            'updated_by' => 'required|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $cmsContent->update($request->all());
        return response()->json( $cmsContent->load('updatedBy'), 200);
    }

    public function destroy(CmsContent $cmsContent)
    {
        $cmsContent->delete();
        return response()->json(null, 204);
    }
}
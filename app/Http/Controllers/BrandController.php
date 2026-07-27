<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Brand;
use App\Http\Resources\BrandResource;
use App\Http\Controllers\ApiController;
use App\Http\Resources\ProductResource;
use Illuminate\Support\Facades\DB;
use App\Traits\ApiResponser;

class BrandController extends ApiController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $brands = Brand::paginate(2);

        return $this->successResponse([
            'brands' => BrandResource::collection($brands),
            'links' => BrandResource::collection($brands)->response()->getData()->links,
            'meta' => BrandResource::collection($brands)->response()->getData()->meta,
        ], 'Brands fetched successfully');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:brands',
            'desplay_name' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse($validator->errors(), 422);
        }

        DB::beginTransaction();
        $brand = Brand::create( [
            'name' => $request->name,
            'desplay_name' => $request->desplay_name,

        ]);
        DB::commit();
        return $this->successResponse(new BrandResource($brand), 'Brand created successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(Brand $brand)
    {
        return $this->successResponse(new BrandResource($brand), 'Brand fetched successfully');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Brand $brand)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:brands,name,' . $brand->id,
            'desplay_name' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse($validator->errors(), 422);
        }

        DB::beginTransaction();
        $brand->update([
            'name' => $request->name,
            'desplay_name' => $request->desplay_name,
        ]);
        DB::commit();
        return $this->successResponse(new BrandResource($brand), 'Brand updated successfully');


    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Brand $brand)
    {
        $brand->delete();
        return $this->successResponse(null, 'Brand deleted successfully');
    }

    public function products(Brand $brand)
    {
        return $this->successResponse( new BrandResource($brand->load('products')));
}
}

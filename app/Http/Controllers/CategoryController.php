<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Models\Category;
use App\Http\Resources\CategoryResource;
use App\Http\Controllers\ApiController;
use App\Traits\ApiResponser;


class CategoryController extends ApiController
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categories = Category::paginate(5);

        return $this->successResponse([
            'brands' => CategoryResource::collection($categories),
            'links' => CategoryResource::collection($categories)->response()->getData()->links,
            'meta' => CategoryResource::collection($categories)->response()->getData()->meta,
        ], 'Brands fetched successfully');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator=Validator::make($request->all(),[
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|integer|min:0',
        ]);
        if($validator->fails()){
            return $this->errorResponse($validator->errors(), 422);
        }
        DB::beginTransaction();
        $category=Category::create([
            'name' => $request->name,
            'parent_id' => $request->parent_id,
        ]);
        DB::commit();
        return $this->successResponse((new CategoryResource($category)), 'Category created successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(Category $category)
        {

        return $this->successResponse((new CategoryResource($category)), 'Category fetched successfully');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Category $category)
    {
        $validator=Validator::make($request->all(),[
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|integer|min:0',
        ]);
        if($validator->fails()){
            return $this->errorResponse($validator->errors(), 422);
        }
        DB::beginTransaction();
        $category->update([
            'name' => $request->name,
            'parent_id' => $request->parent_id,
            'description' => $request->description,

        ]);
        DB::commit();
        return $this->successResponse((new CategoryResource($category)), 'Category updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category)
    {
        return $this->successResponse((new CategoryResource($category)), 'Category deleted successfully');
    }


  public function children(Category $category)
  {
    return $this->successResponse(new CategoryResource($category->load('children'))
   );
  }


  public function parent(Category $category)
  {
    return $this->successResponse(new CategoryResource($category->load('parent'))
   );
  }

  public function products(Category $category)
  {
    return $this->successResponse(new CategoryResource($category->load('products'))
   );
  }
}

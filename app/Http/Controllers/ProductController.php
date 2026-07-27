<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\ApiController;
use App\Http\Resources\ProductResource;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;



class ProductController extends ApiController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $products=Product::paginate(10);
        return $this->successResponse([
            'products' => ProductResource::collection($products->load('images')),
            'links' => ProductResource::collection($products)->response()->getData()->links,
            'meta' => ProductResource::collection($products)->response()->getData()->meta,
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {


        $validator = Validator::make($request->all(), [
            'name' => 'required|string',
            'brand_id' => 'required|integer',
            'category_id' => 'required|integer',
            'primary_image' => 'required|image',
            'price' => 'integer',
            'quantity' => 'integer',
            'delivery_amount' => 'nullable|integer',
            'description' => 'required',
            'images.*' => 'nullable|image'
        ]);

        if ($validator->fails()) {
            return $this->errorResponse($validator->messages(), 422);
        }

        DB::beginTransaction();

        $primaryImageName = Carbon::now()->microsecond . '.' . $request->primary_image->extension();
        $request->primary_image->storeAs('images/products', $primaryImageName, 'public');

        if ($request->has('images')) {
            $fileNameImages = [];
            foreach ($request->images as $image) {
                $fileNameImage = Carbon::now()->microsecond . '.' . $image->extension();
                $image->storeAs('images/products', $fileNameImage, 'public');
                array_push($fileNameImages, $fileNameImage);
            }
        }

        try {

            $product = Product::create([
                'name' => $request->name,
                'brand_id' => $request->brand_id,
                'category_id' => $request->category_id,
                'primary_image' => $primaryImageName,
                'price' => $request->price,
                'quantity' => $request->quantity,
                'delivery_amount' => $request->delivery_amount,
                'description' => $request->description,
            ]);

        } catch (\Exception $e) {

            dd(
                $e->getMessage(),
                $e->getCode()
            );

        }

        if ($request->has('images')) {
            foreach ($fileNameImages as $fileNameImage) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image' => $fileNameImage
                ]);
            }
        }

        DB::commit();

        return $this->successResponse(new ProductResource($product), 201);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(Product $product)
    {

        return $this->successResponse(new ProductResource($product->load('images')), 200);
    }


    // آپدیت محصول
    public function update(Request $request, Product $product)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string',
            'brand_id' => 'nullable|integer',
            'category_id' => 'nullable|integer',
            'primary_image' => 'nullable|image',
            'price' => 'nullable|integer',
            'quantity' => 'nullable|integer',
            'delivery_amount' => 'nullable|integer',
            'description' => 'nullable|string',
            'images.*' => 'nullable|image'
        ]);

        if ($validator->fails()) {
            return $this->errorResponse($validator->messages(), 422);
        }

        DB::beginTransaction();

        try {

            // بروزرسانی اطلاعات محصول (به جز تصویر اصلی)
            $product->update(
                $request->only([
                    'name',
                    'brand_id',
                    'category_id',
                    'price',
                    'quantity',
                    'delivery_amount',
                    'description'
                ])
            );

            // ==========================
            // بروزرسانی تصویر اصلی
            // ==========================
            if ($request->hasFile('primary_image')) {

                // حذف تصویر قبلی
                if (
                    !empty($product->primary_image) &&
                    Storage::disk('public')->exists('images/products/' . $product->primary_image)
                ) {
                    Storage::disk('public')->delete('images/products/' . $product->primary_image);
                }

                // نام تصویر جدید
                $primaryImageName = Carbon::now()->microsecond . '.' .
                    $request->primary_image->extension();

                // ذخیره تصویر
                $request->primary_image->storeAs(
                    'images/products',
                    $primaryImageName,
                    'public'
                );

                // ثبت نام تصویر در دیتابیس
                $product->update([
                    'primary_image' => $primaryImageName
                ]);
            }

            // ==========================
            // بروزرسانی تصاویر فرعی
            // ==========================
            if ($request->hasFile('images')) {

                // حذف تصاویر قبلی از پوشه
                foreach ($product->images as $oldImage) {

                    if (
                        Storage::disk('public')->exists('images/products/' . $oldImage->image)
                    ) {
                        Storage::disk('public')->delete('images/products/' . $oldImage->image);
                    }
                }

                // حذف رکوردهای قبلی
                ProductImage::where('product_id', $product->id)->delete();

                // ذخیره تصاویر جدید
                foreach ($request->images as $image) {

                    $fileNameImage = Carbon::now()->microsecond . '_' . uniqid() . '.' . $image->extension();

                    $image->storeAs(
                        'images/products',
                        $fileNameImage,
                        'public'
                    );

                    ProductImage::create([
                        'product_id' => $product->id,
                        'image' => $fileNameImage
                    ]);
                }
            }

            DB::commit();

            return $this->successResponse(
                new ProductResource($product->load('images')),
                200
            );

        } catch (\Exception $e) {

            DB::rollBack();

            return $this->errorResponse([
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Product $product)
    {
        DB::beginTransaction();

        try {

            $product->delete();
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse([
                'message' => $e->getMessage()
            ], 500);
        }

        DB::commit();

        return $this->successResponse(null, 204);
    }
}

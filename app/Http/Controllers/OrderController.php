<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;


class OrderController extends Controller
{
    public function store(Request $request)
{
    $validator = Validator::make($request->all(), [
        'user_id' => 'required|exists:users,id',
        'products' => 'required|array|min:1',
        'products.*.product_id' => 'required|exists:products,id',
        'products.*.quantity' => 'required|integer|min:1',
    ]);

    if ($validator->fails()) {
        return response()->json($validator->errors(),422);
    }

    DB::beginTransaction();

    try{

        $order = Order::create([
            'user_id'=>$request->user_id,
            'total_amount'=>0,
            'status'=>'pending'
        ]);

        $totalAmount=0;

        foreach($request->products as $item){

            $product=Product::findOrFail($item['product_id']);

            $itemTotal=
            $product->price*
            $item['quantity'];

            OrderItem::create([
                'order_id'=>$order->id,
                'product_id'=>$product->id,
                'price'=>$product->price,
                'quantity'=>$item['quantity'],
                'total'=>$itemTotal
            ]);

            $totalAmount+=$itemTotal;

        }

        $order->update([
            'total_amount'=>$totalAmount
        ]);

        DB::commit();

        return response()->json([
            'message'=>'Order Created Successfully',
            'order'=>$order->load('items')
        ]);

    }catch(\Exception $e){

        DB::rollBack();

        return response()->json([
            'message'=>$e->getMessage()
        ],500);

    }
}
}

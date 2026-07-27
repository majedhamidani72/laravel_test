<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PaymentController extends Controller
{
    /**
     * ارسال کاربر به درگاه زیبال
     */
    public function send(Order $order)
    {
        // اگر سفارش قبلاً پرداخت شده باشد
        if ($order->status == 'paid') {
            return response()->json([
                'message' => 'این سفارش قبلاً پرداخت شده است.'
            ], 422);
        }

        // ایجاد رکورد پرداخت
        $payment = Payment::create([
            'order_id' => $order->id,
            'amount'   => $order->total_amount,
            'gateway'  => 'zibal',
            'status'   => 'pending',
        ]);

        // اطلاعات ارسالی به زیبال
        $data = [

            // حساب تست
            'merchant' => 'zibal',

            // مبلغ به ریال
            'amount' => $payment->amount,

            // آدرس بازگشت
            'callbackUrl' => env('APP_URL') . '/payment/verify',

            // شناسه سفارش
            'orderId' => (string)$order->id,

            // توضیحات
            'description' => 'Order #' . $order->id,

            // شماره موبایل کاربر
            'mobile' => $order->user->mobile,

        ];

        // ارسال درخواست
        $response = Http::acceptJson()
            ->post(
                'https://gateway.zibal.ir/v1/request',
                $data
            );

        $result = $response->json();

        // موفق
        if (
            isset($result['result']) &&
            $result['result'] == 100
        ) {

            // ذخیره TrackId
            $payment->update([
                'track_id' => $result['trackId']
            ]);

            // انتقال به صفحه پرداخت
            return redirect(
                'https://gateway.zibal.ir/start/' .
                $result['trackId']
            );
        }

        // خطا
        $payment->update([
            'status' => 'failed'
        ]);

        return response()->json([
            'message' => $result['message'] ?? 'خطا در ایجاد تراکنش',
            'result'  => $result
        ], 422);
    }


        /**
     * بررسی نتیجه پرداخت
     */
    public function verify(Request $request)
    {
        // اگر پرداخت توسط کاربر لغو شده باشد
        if (!$request->success) {

            return response()->json([
                'message' => 'پرداخت توسط کاربر لغو شد.'
            ], 422);
        }

        // دریافت TrackId
        $trackId = $request->trackId;

        // پیدا کردن پرداخت
        $payment = Payment::where(
            'track_id',
            $trackId
        )->first();

        if (!$payment) {

            return response()->json([
                'message' => 'Payment not found.'
            ], 404);
        }

        // اطلاعات ارسالی به زیبال
        $data = [

            // حساب تست
            'merchant' => 'zibal',

            // TrackId
            'trackId' => $trackId,

        ];

        // درخواست Verify
        $response = Http::acceptJson()
            ->post(
                'https://gateway.zibal.ir/v1/verify',
                $data
            );

        $result = $response->json();

        // پرداخت موفق
        if (
            isset($result['result']) &&
            (
                $result['result'] == 100 ||
                $result['result'] == 201
            )
        ) {

            $payment->update([

                'status' => 'success',

                'ref_number' => $result['refNumber'] ?? null,

                'card_number' => $result['cardNumber'] ?? null,

                'fee' => $result['fee'] ?? 0,

            ]);

            $payment->order->update([

                'status' => 'paid'

            ]);

            return response()->json([

                'message' => 'پرداخت با موفقیت انجام شد.',

                'trackId' => $trackId,

                'refNumber' => $result['refNumber'] ?? null,

                'cardNumber' => $result['cardNumber'] ?? null,

                'amount' => $result['amount'] ?? null,

                'response' => $result,

            ]);
        }

        // پرداخت ناموفق
        $payment->update([

            'status' => 'failed'

        ]);

        return response()->json([

            'message' => $result['message'] ?? 'پرداخت ناموفق بود.',

            'response' => $result,

        ], 422);
    }


}

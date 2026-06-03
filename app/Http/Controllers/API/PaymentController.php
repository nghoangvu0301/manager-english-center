<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    public function index()
    {
        $payments = Payment::with('enrollment')->paginate(10);
        return response()->json( $payments, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'enrollment_id' => 'required|exists:enrollments,id',
            'amount' => 'required|numeric|min:0',
            'method' => 'required|in:vnpay,momo,zalopay,paypal,bank',
            'transaction_id' => 'nullable|string|max:255',
            'status' => 'in:success,failed,pending',
            'paid_at' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $payment = Payment::create($request->all());
        return response()->json( $payment->load('enrollment'), 201);
    }

    public function show(Payment $payment)
    {
        return response()->json( $payment->load(['enrollment', 'invoice']), 200);
    }

    public function update(Request $request, Payment $payment)
    {
        $validator = Validator::make($request->all(), [
            'enrollment_id' => 'required|exists:enrollments,id',
            'amount' => 'required|numeric|min:0',
            'method' => 'required|in:vnpay,momo,zalopay,paypal,bank',
            'transaction_id' => 'nullable|string|max:255',
            'status' => 'in:success,failed,pending',
            'paid_at' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $payment->update($request->all());
        return response()->json( $payment->load('enrollment'), 200);
    }

    public function destroy(Payment $payment)
    {
        $payment->delete();
        return response()->json(null, 204);
    }
}
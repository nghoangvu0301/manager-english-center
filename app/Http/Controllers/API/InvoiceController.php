<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class InvoiceController extends Controller
{
    public function index()
    {
        $invoices = Invoice::with(['payment', 'student'])->paginate(10);
        return response()->json(['data' => $invoices], 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'payment_id' => 'required|exists:payments,id',
            'student_id' => 'required|exists:students,id',
            'amount' => 'required|numeric|min:0',
            'issue_date' => 'required|date',
            'pdf_url' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $invoice = Invoice::create($request->all());
        return response()->json( $invoice->load(['payment', 'student']), 201);
    }

    public function show(Invoice $invoice)
    {
        return response()->json($invoice->load(['payment', 'student']), 200);
    }

    public function update(Request $request, Invoice $invoice)
    {
        $validator = Validator::make($request->all(), [
            'payment_id' => 'required|exists:payments,id',
            'student_id' => 'required|exists:students,id',
            'amount' => 'required|numeric|min:0',
            'issue_date' => 'required|date',
            'pdf_url' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $invoice->update($request->all());
        return response()->json( $invoice->load(['payment', 'student']), 200);
    }

    public function destroy(Invoice $invoice)
    {
        $invoice->delete();
        return response()->json(null, 204);
    }
}
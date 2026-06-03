<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\OtpService;
use App\Mail\OtpMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;
use App\Models\User;

class OtpController extends Controller
{
    protected $otpService;

    public function __construct(OtpService $otpService)
    {
        $this->otpService = $otpService;
    }

    public function sendOtp(Request $request)
    {
        if (!User::where('email', $request->email)->exists()) {
            return response()->json(['message' => 'Email không tồn tại trong hệ thống'], 404);
        }
        $request->validate([
            'email' => 'required|email'
        ]);

        try {
            $otp = $this->otpService->generateOtp($request->email);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 429);
        }

        Mail::to($request->email)->send(new OtpMail($otp));

        return response()->json(['message' => 'OTP đã được gửi'], 200);
    }


    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required'
        ]);

        $valid = $this->otpService->verifyOtp($request->email, $request->otp);

        if (!$valid) {
            return response()->json(['message' => 'OTP không hợp lệ hoặc đã hết hạn'], 400);
        }

        $resetToken = $this->otpService->createResetToken($request->email);

        return response()->json([
            'message' => 'OTP hợp lệ',
            'reset_token' => $resetToken
        ], 200);
    }
}

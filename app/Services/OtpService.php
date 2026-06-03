<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    protected $otpTTL = 300;
    protected $cooldown = 60;
    protected $maxAttempts = 5;

    public function generateOtp($email)
    {
        $cooldownKey = "otp_cooldown:$email";

        if (Redis::exists($cooldownKey)) {
            throw new \Exception('Bạn phải đợi 60s trước khi gửi lại OTP');
        }

        // Tạo OTP
        $otp = rand(100000, 999999);
        $hashOtp = Hash::make($otp);

        // Lưu OTP (hashed)
        Redis::setex("otp:$email", $this->otpTTL, $hashOtp);

        // Reset lại số lần nhập sai
        Redis::del("otp_attempts:$email");

        // Khóa cooldown
        Redis::setex($cooldownKey, $this->cooldown, true);

        return $otp; // Gửi qua email
    }

    public function verifyOtp($email, $otp)
    {
        $hashOtp = Redis::get("otp:$email");

        if (!$hashOtp) {
            return false;
        }

        $attemptKey = "otp_attempts:$email";
        $attempts = Redis::get($attemptKey) ?? 0;

        if ($attempts >= $this->maxAttempts) {
            return false;
        }

        if (!Hash::check($otp, $hashOtp)) {

            Redis::incr($attemptKey);
            Redis::expire($attemptKey, 600);

            return false;
        }

        Redis::del("otp:$email");
        Redis::del("otp_attempts:$email");

        return true;
    }

    public function createResetToken($email)
    {
        $token = bin2hex(random_bytes(32));

        Redis::setex("reset_token:$email", 600, $token); // sống 10 phút

        return $token;
    }
}

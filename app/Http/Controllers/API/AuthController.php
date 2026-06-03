<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\RefreshToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AuthController extends Controller
{

    private function createRefreshToken($userId)
    {
        $plainToken = Str::random(64);

        RefreshToken::create([
            'user_id'    => $userId,
            'token_hash' => hash('sha256', $plainToken), 
            'expires_at' => now()->addDays(30), // Hạn 30 ngày
        ]);

        return $plainToken;
    }

    public function refreshToken(Request $request)
    {
        $request->validate([
            'refresh_token' => 'required|string',
        ]);

        $incomingTokenHash = hash('sha256', $request->refresh_token);

        $storedToken = RefreshToken::where('token_hash', $incomingTokenHash)->first();

        if (!$storedToken) {
            return response()->json(['message' => 'Refresh token không hợp lệ hoặc đã được sử dụng.'], 401);
        }

        if (Carbon::parse($storedToken->expires_at)->isPast()) {
            $storedToken->delete();
            return response()->json(['message' => 'Phiên đăng nhập hết hạn, vui lòng đăng nhập lại.'], 401);
        }

        $user = $storedToken->user;

        try {
            $tokens = DB::transaction(function () use ($user, $storedToken) {
                // Xóa token cũ
                $storedToken->delete();
                // Tạo cặp mới
                $newAccessToken = $user->createToken('auth_token')->plainTextToken;
                $newRefreshToken = $this->createRefreshToken($user->id);

                return [
                    'access_token' => $newAccessToken,
                    'refresh_token' => $newRefreshToken
                ];
            });

            return response()->json($tokens, 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Lỗi server: ' . $e->getMessage()], 500);
        }
    }


  public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $request->email)
            ->where('status', 'active')
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email hoặc mật khẩu không chính xác.'],
            ]);
        }

        $accessToken = $user->createToken('auth_token')->plainTextToken;

        $refreshToken = $this->createRefreshToken($user->id);

        $type = $user->teacher ? 'teacher'
            : ($user->employee ? 'employee'
                : ($user->student ? 'student'
                    : 'unknown'));

        return response()->json([
            'data' => [
                'user' => $user->load(['student', 'teacher', 'employee']),
                'type' => $type,
            ],
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken, 
            'token_type' => 'Bearer',
        ], 200);
    }

    public function loginGoogle(Request $request)
    {
        $request->validate(['token' => 'required|string']);

        $response = Http::get('https://www.googleapis.com/oauth2/v3/userinfo', [
            'access_token' => $request->token,
        ]);

        if (!$response->successful()) {
            return response()->json(['message' => 'Token Google không hợp lệ'], 401);
        }

        $googleUser = $response->json();

        if (!isset($googleUser['email'])) {
            return response()->json(['message' => 'Không lấy được email từ Google'], 400);
        }

        $email = $googleUser['email'];
        $user = User::where('email', $email)->first();

        if (!$user) {
            return response()->json(['message' => 'Bạn chưa có tài khoản.'], 404);
        }

        if ($user->status !== 'active') {
            return response()->json(['message' => 'Tài khoản đã bị khóa'], 403);
        }

        $accessToken = $user->createToken('auth_token')->plainTextToken;

        $refreshToken = $this->createRefreshToken($user->id);

        $type = $user->teacher ? 'teacher' : ($user->employee ? 'employee' : ($user->student ? 'student' : 'unknown'));

        return response()->json([
            'data' => [
                'user' => $user->load(['student', 'teacher', 'employee']),
                'type' => $type,
            ],
            'access_token'  => $accessToken,
            'refresh_token' => $refreshToken, 
            'token_type'    => 'Bearer',
        ], 200);
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        $user->currentAccessToken()->delete();

        if ($request->has('refresh_token')) {
            $incomingHash = hash('sha256', $request->refresh_token);
            RefreshToken::where('token_hash', $incomingHash)->delete();
        }
        // Nếu muốn logout khỏi mọi thiết bị thì dùng RefreshToken::where('user_id', $user->id)->delete();
        return response()->json(['message' => 'Đăng xuất thành công']);
    }

    /**
     * Lấy thông tin user đang đăng nhập.
     */
    public function user(Request $request)
    {
        $user = $request->user()->load(['student', 'teacher', 'employee']);

        $type = $user->teacher ? 'teacher'
            : ($user->employee ? 'employee'
                : ($user->student ? 'student'
                    : 'unknown'));

        return response()->json([
            'data' => [
                'user' => $user,
                'type' => $type,
            ]
        ], 200);
    }
}

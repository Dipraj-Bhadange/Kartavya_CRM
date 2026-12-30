<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\OtpSendRequest;
use App\Http\Requests\Auth\OtpVerifyRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\BureauResource;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class AuthController extends ApiController
{
    public function __construct(private readonly AuthService $authService) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated(), $request);

        return $this->created([
            'user' => new UserResource($result['user']),
            'bureau' => new BureauResource($result['bureau']),
            'token' => $result['token'],
            'auth_mode' => $result['token'] ? 'token' : 'cookie',
        ], 'Registration successful.');
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated(), $request);

        return $this->ok([
            'user' => new UserResource($result['user']),
            'bureau' => $result['user']->bureau ? new BureauResource($result['user']->bureau) : null,
            'token' => $result['token'],
            'auth_mode' => $result['auth_mode'],
        ], 'Login successful.');
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request);

        return $this->ok(null, 'Logged out successfully.');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['bureau.activeSubscription.plan', 'roles.permissions', 'directPermissions']);

        return $this->ok(new UserResource($user), 'Authenticated user retrieved.');
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $status = $this->authService->sendPasswordResetLink($request->validated('email'));

        // Avoid user enumeration by always returning 200 with a generic message.
        return $this->ok(['status' => $status === Password::RESET_LINK_SENT ? 'sent' : 'processed'], 'If an account matches that email, a password reset link has been sent.');
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = $this->authService->resetPassword($request->validated());

        if ($status !== Password::PASSWORD_RESET) {
            return $this->fail(__($status), 422, ['token' => [__($status)]], 'RESET_FAILED');
        }

        return $this->ok(null, 'Password has been reset successfully.');
    }

    public function sendOtp(OtpSendRequest $request): JsonResponse
    {
        $data = $request->validated();
        $result = $this->authService->sendOtp(
            identifier: $data['identifier'],
            channel: $data['channel'] ?? 'sms',
            purpose: $data['purpose'] ?? 'verification',
            user: $request->user(),
        );

        return $this->ok($result, 'Verification code sent.');
    }

    public function verifyOtp(OtpVerifyRequest $request): JsonResponse
    {
        $data = $request->validated();
        $this->authService->verifyOtp(
            identifier: $data['identifier'],
            code: $data['code'],
            purpose: $data['purpose'] ?? 'verification',
        );

        return $this->ok(['verified' => true], 'Verification code confirmed.');
    }

    public function verifyEmail(Request $request, int $id, string $hash): JsonResponse
    {
        $user = User::query()->findOrFail($id);

        if (! hash_equals($hash, sha1($user->getEmailForVerification()))) {
            return $this->fail('Invalid email verification link.', 403, [], 'INVALID_SIGNATURE');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return $this->ok(['email_verified' => true], 'Email verified successfully.');
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return $this->ok(['email_verified' => true], 'Email is already verified.');
        }

        $user->sendEmailVerificationNotification();

        return $this->ok(null, 'Verification email sent.');
    }

    public function sessions(Request $request): JsonResponse
    {
        $user = $request->user();
        $currentTokenId = $user->currentAccessToken()?->id ?? null;

        $tokens = $user->tokens()->latest('last_used_at')->get(['id', 'name', 'abilities', 'last_used_at', 'expires_at', 'created_at'])
            ->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'is_current' => $t->id === $currentTokenId,
                'last_used_at' => $t->last_used_at?->toIso8601String(),
                'expires_at' => $t->expires_at?->toIso8601String(),
                'created_at' => $t->created_at?->toIso8601String(),
            ]);

        return $this->ok($tokens, 'Active sessions retrieved.');
    }

    public function revokeSession(Request $request, int $tokenId): JsonResponse
    {
        $deleted = $request->user()->tokens()->where('id', $tokenId)->delete();
        if (! $deleted) {
            return $this->fail('Session token not found.', 404, [], 'NOT_FOUND');
        }

        return $this->ok(null, 'Session revoked.');
    }
}

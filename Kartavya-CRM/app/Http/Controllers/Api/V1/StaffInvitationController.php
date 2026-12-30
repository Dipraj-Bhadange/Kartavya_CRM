<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RoleName;
use App\Exceptions\ApiException;
use App\Http\Resources\BureauResource;
use App\Http\Resources\UserResource;
use App\Models\Bureau;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Notifications\StaffInvitedNotification;
use App\Services\AuditLogger;
use App\Services\SubscriptionLimitService;
use App\Services\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class StaffInvitationController extends ApiController
{
    public function __construct(
        private readonly SubscriptionLimitService $limits,
        private readonly AuditLogger $auditLogger,
        private readonly TenantContext $tenantContext,
    ) {}

    public function invite(Request $request): JsonResponse
    {
        $bureauId = (int) $request->user()->bureau_id;
        $this->limits->assertCanAddStaff($bureauId);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'string', 'in:'.implode(',', RoleName::bureauRoles())],
            'designation' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validated['role'] === RoleName::BureauOwner->value && ! $request->user()->isBureauOwner() && ! $request->user()->isSuperAdmin()) {
            throw ApiException::forbidden('Only a Bureau Owner can invite another Bureau Owner.');
        }

        $plainToken = Str::random(48);
        $invitation = StaffInvitation::query()->create([
            'bureau_id' => $bureauId,
            'invited_by' => $request->user()->id,
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'role' => $validated['role'],
            'designation' => $validated['designation'] ?? RoleName::from($validated['role'])->label(),
            'city' => $validated['city'] ?? null,
            'token_hash' => hash('sha256', $plainToken),
            'expires_at' => now()->addDays(7),
        ]);

        $this->auditLogger->log(
            'team.invitation_created',
            $invitation,
            null,
            ['email' => $invitation->email, 'role' => $invitation->role],
            $bureauId,
            $request->user()->id,
        );

        $payload = [
            'id' => $invitation->id,
            'bureau_id' => $invitation->bureau_id,
            'name' => $invitation->name,
            'email' => $invitation->email,
            'phone' => $invitation->phone,
            'role' => $invitation->role,
            'designation' => $invitation->designation,
            'city' => $invitation->city,
            'expires_at' => $invitation->expires_at->toIso8601String(),
        ];

        // Expose token strictly outside production for local development/testing.
        if (! app()->isProduction()) {
            $payload['debug_invite_token'] = $plainToken;
        }

        return $this->created($payload, 'Staff invitation created.');
    }

    public function show(string $token): JsonResponse
    {
        $invitation = $this->findByToken($token);

        if (! $invitation || ! $invitation->isUsable()) {
            throw ApiException::notFound('This invitation is invalid, expired, or already accepted.');
        }

        $bureau = Bureau::query()->find($invitation->bureau_id);

        return $this->ok([
            'name' => $invitation->name,
            'email' => $invitation->email,
            'role' => $invitation->role,
            'designation' => $invitation->designation,
            'bureau_name' => $bureau?->name,
            'expires_at' => $invitation->expires_at->toIso8601String(),
        ], 'Invitation retrieved.');
    }

    public function accept(Request $request, string $token): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:150'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'auth_mode' => ['nullable', 'in:cookie,token'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        return $this->tenantContext->bypass(function () use ($token, $validated, $request): JsonResponse {
            $invitation = $this->findByToken($token);

            if (! $invitation || ! $invitation->isUsable()) {
                throw ApiException::unprocessable('This invitation is invalid, expired, or already accepted.');
            }

            if (User::query()->where('email', $invitation->email)->exists()) {
                throw ApiException::conflict('An account with this email already exists.');
            }

            $bureau = Bureau::query()->findOrFail($invitation->bureau_id);
            $this->limits->assertCanAddStaff($bureau->id);

            $user = DB::transaction(function () use ($invitation, $bureau, $validated): User {
                $user = User::query()->create([
                    'bureau_id' => $bureau->id,
                    'name' => $validated['name'] ?? $invitation->name,
                    'email' => $invitation->email,
                    'phone' => $invitation->phone,
                    'designation' => $invitation->designation,
                    'timezone' => $bureau->timezone,
                    'password' => $validated['password'],
                    'is_active' => true,
                    'is_super_admin' => false,
                    'email_verified_at' => now(),
                ]);

                $user->assignRole($invitation->role);
                $invitation->update(['accepted_at' => now()]);

                $user->notify(new StaffInvitedNotification($bureau, RoleName::from($invitation->role)->label()));

                $this->auditLogger->log(
                    'team.invitation_accepted',
                    $user,
                    null,
                    ['email' => $user->email, 'role' => $invitation->role],
                    $bureau->id,
                    $user->id,
                );

                return $user;
            });

            $authToken = null;
            if (($validated['auth_mode'] ?? null) === 'token' || ! $request->hasSession()) {
                $authToken = $user->createToken((string) ($validated['device_name'] ?? 'invitation'))->plainTextToken;
            } else {
                Auth::guard('web')->login($user);
                $request->session()->regenerate();
            }

            return $this->ok([
                'user' => new UserResource($user->load(['bureau.activeSubscription.plan', 'roles.permissions'])),
                'bureau' => new BureauResource($bureau),
                'token' => $authToken,
                'auth_mode' => $authToken ? 'token' : 'cookie',
            ], 'Invitation accepted. Welcome aboard!');
        });
    }

    private function findByToken(string $plainToken): ?StaffInvitation
    {
        return StaffInvitation::query()->withoutGlobalScope('bureau')
            ->where('token_hash', hash('sha256', $plainToken))
            ->first();
    }
}

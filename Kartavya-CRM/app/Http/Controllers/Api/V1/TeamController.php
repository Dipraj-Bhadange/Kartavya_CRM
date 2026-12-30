<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\RoleName;
use App\Exceptions\ApiException;
use App\Http\Resources\UserResource;
use App\Models\Activity;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Notifications\StaffInvitedNotification;
use App\Services\AuditLogger;
use App\Services\SubscriptionLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class TeamController extends ApiController
{
    public function __construct(
        private readonly SubscriptionLimitService $limits,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $bureauId = (int) $request->user()->bureau_id;
        $query = User::query()
            ->where('bureau_id', $bureauId)
            ->with(['roles.permissions']);

        if ($request->filled('search')) {
            $term = '%'.$request->query('search').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return $this->paginated(UserResource::collection($query->orderBy('name')->paginate((int) $request->query('per_page', 20))), 'Team members retrieved.');
    }

    public function store(Request $request): JsonResponse
    {
        $bureauId = (int) $request->user()->bureau_id;
        $this->limits->assertCanAddStaff($bureauId);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:100'],
            'password' => ['nullable', Password::min(8)->letters()->numbers()],
            'role' => ['required', 'string', 'in:'.implode(',', RoleName::bureauRoles())],
        ]);

        // Only a bureau owner can invite another bureau_owner.
        if ($validated['role'] === RoleName::BureauOwner->value && ! $request->user()->isBureauOwner() && ! $request->user()->isSuperAdmin()) {
            throw ApiException::forbidden('Only a Bureau Owner can assign the bureau_owner role.');
        }

        $bureau = $request->attributes->get('bureau');
        $tempPassword = $validated['password'] ?? Str::random(16);

        $member = User::query()->create([
            'bureau_id' => $bureauId,
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'] ?? null,
            'designation' => $validated['designation'] ?? RoleName::from($validated['role'])->label(),
            'timezone' => $bureau?->timezone ?? config('kartavya.default_timezone', 'Asia/Kolkata'),
            'password' => $tempPassword,
            'is_active' => true,
            'is_super_admin' => false,
        ]);

        $member->assignRole($validated['role']);

        if ($bureau) {
            $member->notify(new StaffInvitedNotification($bureau, RoleName::from($validated['role'])->label()));
        }

        $this->auditLogger->log('team.member_added', $member, null, ['email' => $member->email, 'role' => $validated['role']], $bureauId, $request->user()->id);

        return $this->created(new UserResource($member->load(['roles.permissions'])), 'Team member added.');
    }

    public function update(Request $request, User $member): JsonResponse
    {
        $bureauId = (int) $request->user()->bureau_id;
        if ((int) $member->bureau_id !== $bureauId) {
            throw ApiException::notFound('Team member not found.');
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'designation' => ['nullable', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
            'role' => ['sometimes', 'string', 'in:'.implode(',', RoleName::bureauRoles())],
        ]);

        if (isset($validated['role'])) {
            if ($validated['role'] === RoleName::BureauOwner->value && ! $request->user()->isBureauOwner() && ! $request->user()->isSuperAdmin()) {
                throw ApiException::forbidden('Only a Bureau Owner can assign the bureau_owner role.');
            }
            $member->syncRoles([$validated['role']]);
        }

        $member->fill(collect($validated)->except('role')->all());
        $member->save();

        return $this->ok(new UserResource($member->fresh(['roles.permissions'])), 'Team member updated.');
    }

    public function destroy(Request $request, User $member): JsonResponse
    {
        $bureauId = (int) $request->user()->bureau_id;
        if ((int) $member->bureau_id !== $bureauId) {
            throw ApiException::notFound('Team member not found.');
        }

        if ($member->id === $request->user()->id) {
            throw ApiException::unprocessable('You cannot deactivate your own account.');
        }

        $member->update(['is_active' => false]);
        $member->tokens()->delete();
        $member->delete();

        return $this->ok(null, 'Team member removed.');
    }

    public function roles(Request $request): JsonResponse
    {
        $bureauId = $request->user()->bureau_id;

        $roles = Role::query()
            ->with('permissions:id,name,display_name,module')
            ->where(function ($q) use ($bureauId, $request): void {
                $q->whereNull('bureau_id');
                if ($bureauId) {
                    $q->orWhere('bureau_id', $bureauId);
                }
                if (! $request->user()->isSuperAdmin()) {
                    $q->where('name', '!=', RoleName::SuperAdmin->value);
                }
            })
            ->orderBy('id')
            ->get();

        return $this->ok($roles, 'Roles retrieved.');
    }

    public function storeRole(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_]+$/'],
            'display_name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        if (in_array('platform.manage', $validated['permissions'], true) && ! $request->user()->isSuperAdmin()) {
            throw ApiException::forbidden('Cannot grant platform.manage permission.');
        }

        $role = Role::query()->create([
            'bureau_id' => $request->user()->bureau_id,
            'name' => $validated['name'],
            'display_name' => $validated['display_name'],
            'guard_name' => 'web',
            'description' => $validated['description'] ?? null,
            'is_system' => false,
        ]);

        $role->syncPermissionsByName($validated['permissions']);

        return $this->created($role->load('permissions'), 'Custom role created.');
    }

    public function permissions(Request $request): JsonResponse
    {
        $query = Permission::query();
        if (! $request->user()->isSuperAdmin()) {
            $query->where('name', '!=', 'platform.manage');
        }

        return $this->ok($query->orderBy('module')->orderBy('name')->get(), 'Permissions retrieved.');
    }

    public function activity(Request $request): JsonResponse
    {
        $activities = Activity::query()
            ->with(['user:id,name,designation', 'client:id,client_code,full_name'])
            ->latest()
            ->paginate((int) $request->query('per_page', 30));

        return $this->ok($activities, 'Team activity retrieved.');
    }
}

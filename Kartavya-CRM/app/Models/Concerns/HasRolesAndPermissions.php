<?php

namespace App\Models\Concerns;

use App\Enums\RoleName;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Collection;

trait HasRolesAndPermissions
{
    public function roles(): MorphToMany
    {
        return $this->morphToMany(
            Role::class,
            'model',
            'model_has_roles',
            'model_id',
            'role_id',
        )->withPivot('bureau_id');
    }

    public function directPermissions(): MorphToMany
    {
        return $this->morphToMany(
            Permission::class,
            'model',
            'model_has_permissions',
            'model_id',
            'permission_id',
        )->withPivot('bureau_id');
    }

    public function assignRole(string|Role|RoleName ...$roles): static
    {
        foreach ($roles as $role) {
            $roleModel = $this->resolveRoleModel($role);

            $this->roles()->syncWithoutDetaching([
                $roleModel->id => ['bureau_id' => $this->bureau_id],
            ]);
        }

        $this->unsetRelation('roles');

        return $this;
    }

    /**
     * @param  array<int, string|Role|RoleName>  $roles
     */
    public function syncRoles(array $roles): static
    {
        $sync = [];

        foreach ($roles as $role) {
            $roleModel = $this->resolveRoleModel($role);
            $sync[$roleModel->id] = ['bureau_id' => $this->bureau_id];
        }

        $this->roles()->sync($sync);
        $this->unsetRelation('roles');

        return $this;
    }

    public function givePermissionTo(string|Permission ...$permissions): static
    {
        foreach ($permissions as $permission) {
            $permissionModel = $permission instanceof Permission
                ? $permission
                : Permission::query()->where('name', $permission)->firstOrFail();

            $this->directPermissions()->syncWithoutDetaching([
                $permissionModel->id => ['bureau_id' => $this->bureau_id],
            ]);
        }

        $this->unsetRelation('directPermissions');

        return $this;
    }

    public function hasRole(string|Role|RoleName $role): bool
    {
        $name = match (true) {
            $role instanceof Role => $role->name,
            $role instanceof RoleName => $role->value,
            default => $role,
        };

        if ($name === RoleName::SuperAdmin->value && $this->is_super_admin) {
            return true;
        }

        $this->loadMissing('roles');

        return $this->roles->contains(fn (Role $r) => $r->name === $name);
    }

    /**
     * @param  array<int, string|RoleName>  $roles
     */
    public function hasAnyRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->is_super_admin || $this->hasRole(RoleName::SuperAdmin);
    }

    public function isBureauOwner(): bool
    {
        return $this->hasRole(RoleName::BureauOwner);
    }

    public function isBureauManager(): bool
    {
        return $this->hasAnyRole([
            RoleName::BureauOwner,
            RoleName::BureauAdmin,
        ]);
    }

    /**
     * @return Collection<int, string>
     */
    public function getAllPermissionNames(): Collection
    {
        if ($this->isSuperAdmin()) {
            return Permission::query()->pluck('name');
        }

        $this->loadMissing(['directPermissions', 'roles.permissions']);

        $direct = $this->directPermissions->pluck('name');
        $viaRoles = $this->roles->flatMap(fn (Role $role) => $role->permissions->pluck('name'));

        return $direct->merge($viaRoles)->unique()->values();
    }

    public function hasPermissionTo(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->getAllPermissionNames()->contains($permission);
    }

    private function resolveRoleModel(string|Role|RoleName $role): Role
    {
        if ($role instanceof Role) {
            return $role;
        }

        $name = $role instanceof RoleName ? $role->value : $role;

        $query = Role::query()->where('name', $name);

        if ($this->bureau_id !== null) {
            $query->where(function ($q) {
                $q->where('bureau_id', $this->bureau_id)
                    ->orWhereNull('bureau_id');
            })->orderByRaw('CASE WHEN bureau_id IS NULL THEN 1 ELSE 0 END');
        } else {
            $query->whereNull('bureau_id');
        }

        return $query->firstOrFail();
    }
}

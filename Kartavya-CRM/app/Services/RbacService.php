<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Support\Facades\DB;

class RbacService
{
    /**
     * @return array<string, array{display_name: string, module: string}>
     */
    public static function permissionCatalog(): array
    {
        return [
            // Clients
            'clients.view' => ['display_name' => 'View Clients', 'module' => 'clients'],
            'clients.create' => ['display_name' => 'Create Clients', 'module' => 'clients'],
            'clients.update' => ['display_name' => 'Update Clients', 'module' => 'clients'],
            'clients.delete' => ['display_name' => 'Delete Clients', 'module' => 'clients'],
            'clients.export' => ['display_name' => 'Export Clients', 'module' => 'clients'],
            'clients.assign' => ['display_name' => 'Assign Staff to Clients', 'module' => 'clients'],
            'clients.documents.manage' => ['display_name' => 'Manage Client Documents & Photos', 'module' => 'clients'],
            'clients.notes.confidential' => ['display_name' => 'View Confidential Notes', 'module' => 'clients'],

            // Matching
            'matches.view' => ['display_name' => 'View Matches', 'module' => 'matching'],
            'matches.run' => ['display_name' => 'Run Matchmaking Engine', 'module' => 'matching'],
            'matches.manage' => ['display_name' => 'Manage Matches & Shortlists', 'module' => 'matching'],
            'matches.criteria.manage' => ['display_name' => 'Configure Match Criteria', 'module' => 'matching'],
            'proposals.manage' => ['display_name' => 'Manage Match Proposals', 'module' => 'matching'],
            'meetings.manage' => ['display_name' => 'Schedule & Manage Meetings', 'module' => 'matching'],

            // Tasks & Follow-ups
            'tasks.view' => ['display_name' => 'View Tasks', 'module' => 'crm'],
            'tasks.manage' => ['display_name' => 'Create & Manage Tasks', 'module' => 'crm'],
            'followups.view' => ['display_name' => 'View Follow-ups', 'module' => 'crm'],
            'followups.manage' => ['display_name' => 'Manage Follow-ups', 'module' => 'crm'],

            // Attendance
            'attendance.checkin' => ['display_name' => 'Self Check-in & Check-out', 'module' => 'attendance'],
            'attendance.view' => ['display_name' => 'View Attendance Records', 'module' => 'attendance'],
            'attendance.manage' => ['display_name' => 'Modify Attendance & Approve Leaves', 'module' => 'attendance'],

            // Communication
            'messages.view' => ['display_name' => 'View Messages & Conversations', 'module' => 'communication'],
            'messages.send' => ['display_name' => 'Send WhatsApp/SMS/Email Messages', 'module' => 'communication'],
            'templates.manage' => ['display_name' => 'Manage Message Templates', 'module' => 'communication'],

            // Membership
            'memberships.view' => ['display_name' => 'View Client Memberships', 'module' => 'membership'],
            'memberships.manage' => ['display_name' => 'Manage Client Memberships', 'module' => 'membership'],
            'membership_plans.manage' => ['display_name' => 'Manage Membership Plans', 'module' => 'membership'],

            // Billing
            'invoices.view' => ['display_name' => 'View Invoices', 'module' => 'billing'],
            'invoices.manage' => ['display_name' => 'Create & Manage Invoices', 'module' => 'billing'],
            'payments.view' => ['display_name' => 'View Payments', 'module' => 'billing'],
            'payments.create' => ['display_name' => 'Record Payments', 'module' => 'billing'],
            'payments.refund' => ['display_name' => 'Process Refunds', 'module' => 'billing'],

            // Team, Roles, Settings
            'team.view' => ['display_name' => 'View Team Members', 'module' => 'team'],
            'team.manage' => ['display_name' => 'Invite & Manage Team', 'module' => 'team'],
            'roles.view' => ['display_name' => 'View Roles & Permissions', 'module' => 'roles'],
            'roles.manage' => ['display_name' => 'Manage Custom Roles', 'module' => 'roles'],
            'settings.view' => ['display_name' => 'View Bureau Settings', 'module' => 'settings'],
            'settings.manage' => ['display_name' => 'Update Bureau Settings', 'module' => 'settings'],

            // Reports, Subscriptions, Support
            'reports.view' => ['display_name' => 'View Bureau Dashboard & Reports', 'module' => 'reports'],
            'subscription.view' => ['display_name' => 'View SaaS Subscription', 'module' => 'subscription'],
            'subscription.manage' => ['display_name' => 'Manage SaaS Subscription', 'module' => 'subscription'],
            'audit_logs.view' => ['display_name' => 'View Audit Logs', 'module' => 'audit'],
            'support.manage' => ['display_name' => 'Manage Support Tickets', 'module' => 'support'],

            // Platform
            'platform.manage' => ['display_name' => 'Manage Entire SaaS Platform', 'module' => 'platform'],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function defaultRolePermissions(): array
    {
        $allPermissions = array_keys(self::permissionCatalog());
        $allBureauPermissions = array_values(array_filter(
            $allPermissions,
            fn (string $p) => $p !== 'platform.manage',
        ));

        return [
            RoleName::SuperAdmin->value => $allPermissions,
            RoleName::BureauOwner->value => $allBureauPermissions,
            RoleName::BureauAdmin->value => array_values(array_filter(
                $allBureauPermissions,
                fn (string $p) => $p !== 'subscription.manage',
            )),
            RoleName::MatchmakingManager->value => [
                'clients.view', 'clients.update', 'clients.documents.manage',
                'matches.view', 'matches.run', 'matches.manage', 'matches.criteria.manage',
                'proposals.manage', 'meetings.manage',
                'tasks.view', 'tasks.manage', 'followups.view', 'followups.manage',
                'attendance.checkin',
                'messages.view', 'messages.send',
                'memberships.view', 'reports.view', 'team.view', 'support.manage',
            ],
            RoleName::AccountsManager->value => [
                'clients.view',
                'memberships.view', 'memberships.manage', 'membership_plans.manage',
                'invoices.view', 'invoices.manage',
                'payments.view', 'payments.create', 'payments.refund',
                'tasks.view', 'tasks.manage', 'followups.view',
                'attendance.checkin', 'attendance.view',
                'messages.view', 'messages.send',
                'reports.view', 'subscription.view', 'team.view', 'support.manage',
            ],
            RoleName::Receptionist->value => [
                'clients.view', 'clients.create', 'clients.update', 'clients.documents.manage',
                'matches.view',
                'tasks.view', 'tasks.manage', 'followups.view', 'followups.manage',
                'attendance.checkin',
                'messages.view', 'messages.send',
                'memberships.view', 'invoices.view', 'payments.view', 'payments.create',
                'team.view', 'support.manage',
            ],
            RoleName::BureauStaff->value => [
                'clients.view', 'clients.create', 'clients.update', 'clients.documents.manage',
                'matches.view', 'matches.run', 'matches.manage', 'proposals.manage', 'meetings.manage',
                'tasks.view', 'tasks.manage', 'followups.view', 'followups.manage',
                'attendance.checkin',
                'messages.view', 'messages.send',
                'memberships.view', 'support.manage',
            ],
        ];
    }

    public function seedDefaults(): void
    {
        DB::transaction(function (): void {
            foreach (self::permissionCatalog() as $name => $meta) {
                Permission::query()->updateOrCreate(
                    ['name' => $name, 'guard_name' => 'web'],
                    [
                        'display_name' => $meta['display_name'],
                        'module' => $meta['module'],
                    ],
                );
            }

            foreach (self::defaultRolePermissions() as $roleKey => $permissions) {
                $enum = RoleName::from($roleKey);

                $role = Role::query()
                    ->whereNull('bureau_id')
                    ->where('name', $enum->value)
                    ->where('guard_name', 'web')
                    ->first();

                if (! $role) {
                    $role = Role::query()->create([
                        'bureau_id' => null,
                        'name' => $enum->value,
                        'display_name' => $enum->label(),
                        'guard_name' => 'web',
                        'description' => "System role: {$enum->label()}",
                        'is_system' => true,
                    ]);
                }

                $role->syncPermissionsByName($permissions);
            }
        });
    }
}

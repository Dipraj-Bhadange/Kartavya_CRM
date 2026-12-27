<?php

namespace App\Enums;

enum RoleName: string
{
    case SuperAdmin = 'super_admin';
    case BureauOwner = 'bureau_owner';
    case BureauAdmin = 'bureau_admin';
    case BureauStaff = 'bureau_staff';
    case Receptionist = 'receptionist';
    case MatchmakingManager = 'matchmaking_manager';
    case AccountsManager = 'accounts_manager';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'SaaS Super Admin',
            self::BureauOwner => 'Matrimony Bureau Owner',
            self::BureauAdmin => 'Bureau Admin',
            self::BureauStaff => 'Bureau Staff',
            self::Receptionist => 'Receptionist',
            self::MatchmakingManager => 'Matchmaking Manager',
            self::AccountsManager => 'Accounts Manager',
        };
    }

    /**
     * @return list<string>
     */
    public static function bureauRoles(): array
    {
        return [
            self::BureauOwner->value,
            self::BureauAdmin->value,
            self::BureauStaff->value,
            self::Receptionist->value,
            self::MatchmakingManager->value,
            self::AccountsManager->value,
        ];
    }
}

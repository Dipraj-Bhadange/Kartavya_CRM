export type UserRole =
  | "super_admin"
  | "owner"
  | "manager"
  | "matchmaker"
  | "coordinator"
  | "accountant";

export type PermissionKey =
  | "clients.view"
  | "clients.create"
  | "clients.edit"
  | "clients.delete"
  | "clients.export"
  | "matches.view"
  | "matches.propose"
  | "tasks.manage"
  | "payments.view"
  | "payments.create"
  | "memberships.manage"
  | "team.manage"
  | "reports.view"
  | "verification.manage"
  | "audit.view"
  | "settings.manage"
  | "subscription.manage"
  | "platform.manage";

export interface Bureau {
  id: string;
  name: string;
  slug: string;
  city: string;
  state: string;
  phone: string;
  email: string;
  website?: string;
  gstNumber?: string;
  address: string;
  logoUrl?: string;
  status: "active" | "trial" | "suspended";
  subscriptionPlanId: string;
  subscriptionPlanName: string;
  clientCount: number;
  staffCount: number;
  storageUsedMb: number;
  createdAt: string;
}

export interface SubscriptionUsage {
  clientsUsed: number;
  clientsLimit: number;
  staffUsed: number;
  staffLimit: number;
  storageUsedMb: number;
  storageLimitMb: number;
  proposalsThisMonth: number;
  proposalsLimit: number;
}

export interface SaasPlan {
  id: string;
  name: string;
  slug: string;
  monthlyPriceInr: number;
  annualPriceInr: number;
  description: string;
  limits: {
    clients: number;
    staff: number;
    storageMb: number;
    proposalsPerMonth: number;
  };
  features: string[];
  highlighted?: boolean;
}

export interface TenantSubscription {
  id: string;
  bureauId: string;
  planId: string;
  planName: string;
  billingCycle: "monthly" | "annual";
  status: "active" | "trialing" | "past_due" | "cancelled";
  amountInr: number;
  currentPeriodStart: string;
  currentPeriodEnd: string;
  usage: SubscriptionUsage;
}

export interface AuthUser {
  id: string;
  name: string;
  email: string;
  phone: string;
  role: UserRole;
  bureauId: string | null;
  bureauName: string | null;
  permissions: PermissionKey[];
  designation: string;
  emailVerifiedAt: string | null;
  lastLoginAt: string;
  active: boolean;
}

export interface TenantContext {
  bureau: Bureau | null;
  subscription: TenantSubscription | null;
  role: UserRole;
  permissions: PermissionKey[];
}

export interface LoginPayload {
  email: string;
  password: string;
  remember?: boolean;
}

export interface RegisterPayload {
  ownerName: string;
  bureauName: string;
  city: string;
  email: string;
  phone: string;
  password: string;
  passwordConfirmation: string;
}

import type { PermissionKey } from "@/types";

export interface NavItem {
  label: string;
  href: string;
  icon:
    | "layout-dashboard"
    | "users"
    | "heart-handshake"
    | "send"
    | "phone-call"
    | "check-square"
    | "message-square"
    | "sparkles"
    | "credit-card"
    | "indian-rupee"
    | "file-text"
    | "users-round"
    | "shield-check"
    | "activity"
    | "badge-check"
    | "book-user"
    | "scroll-text"
    | "bar-chart-3"
    | "bell"
    | "settings"
    | "building-2"
    | "layers"
    | "wallet"
    | "inbox"
    | "trending-up"
    | "sliders-horizontal";
  permission?: PermissionKey;
  badgeKey?: "followUps" | "tasks" | "messages" | "verifications" | "notifications" | "leads";
}

export interface NavGroup {
  label: string;
  items: NavItem[];
}

export const CRM_NAV_GROUPS: NavGroup[] = [
  {
    label: "Workspace",
    items: [
      { label: "Dashboard", href: "/dashboard", icon: "layout-dashboard" },
      { label: "Clients", href: "/clients", icon: "users", permission: "clients.view" },
      { label: "Matching", href: "/matches", icon: "heart-handshake", permission: "matches.view" },
      { label: "Proposals", href: "/proposals", icon: "send", permission: "matches.view" },
      { label: "Follow-ups", href: "/follow-ups", icon: "phone-call", badgeKey: "followUps" },
      { label: "Tasks", href: "/tasks", icon: "check-square", badgeKey: "tasks" },
      { label: "Messages", href: "/messages", icon: "message-square", badgeKey: "messages" },
      { label: "Success Stories", href: "/success-stories", icon: "sparkles" },
    ],
  },
  {
    label: "Client Billing",
    items: [
      { label: "Memberships", href: "/memberships", icon: "credit-card", permission: "memberships.manage" },
      { label: "Payments", href: "/payments", icon: "indian-rupee", permission: "payments.view" },
      { label: "Invoices", href: "/invoices", icon: "file-text", permission: "payments.view" },
    ],
  },
  {
    label: "Bureau Operations",
    items: [
      { label: "Team", href: "/team", icon: "users-round", permission: "team.manage" },
      { label: "Permissions", href: "/team/permissions", icon: "shield-check", permission: "team.manage" },
      { label: "Staff Activity", href: "/team/activity", icon: "activity", permission: "team.manage" },
      { label: "Verification", href: "/verification", icon: "badge-check", permission: "verification.manage", badgeKey: "verifications" },
      { label: "References", href: "/references", icon: "book-user", permission: "verification.manage" },
      { label: "Audit Logs", href: "/audit-logs", icon: "scroll-text", permission: "audit.view" },
      { label: "Reports", href: "/reports", icon: "bar-chart-3", permission: "reports.view" },
    ],
  },
  {
    label: "Account",
    items: [
      { label: "Notifications", href: "/notifications", icon: "bell", badgeKey: "notifications" },
      { label: "Settings", href: "/settings", icon: "settings", permission: "settings.manage" },
      { label: "SaaS Subscription", href: "/subscription", icon: "layers", permission: "subscription.manage" },
    ],
  },
];

export const SUPER_ADMIN_NAV_GROUPS: NavGroup[] = [
  {
    label: "Platform",
    items: [
      { label: "Dashboard", href: "/super-admin", icon: "layout-dashboard" },
      { label: "Bureaus", href: "/super-admin/bureaus", icon: "building-2" },
      { label: "Subscriptions", href: "/super-admin/subscriptions", icon: "layers" },
      { label: "SaaS Payments", href: "/super-admin/payments", icon: "wallet" },
      { label: "Demo Leads", href: "/super-admin/leads", icon: "inbox", badgeKey: "leads" },
      { label: "Analytics", href: "/super-admin/analytics", icon: "trending-up" },
      { label: "Platform Settings", href: "/super-admin/settings", icon: "sliders-horizontal" },
    ],
  },
];

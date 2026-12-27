"use client";

import React, { useMemo, useState } from "react";
import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import {
  Bell,
  Building2,
  LogOut,
  Menu,
  RotateCcw,
  Search,
  Shield,
  UserCheck,
  X,
} from "lucide-react";
import { toast } from "sonner";
import { CRM_NAV_GROUPS } from "@/config/navigation";
import { siteConfig } from "@/config/site";
import { apiConfig } from "@/services/api/api-config";
import { cn, getInitials } from "@/lib/utils";
import { useAuthStore } from "@/store/auth-store";
import {
  complianceService,
  followUpsService,
  messagesService,
  notificationsService,
  settingsService,
  tasksService,
} from "@/services";
import { BrandMark } from "@/components/shared/brand-mark";
import { NavIcon } from "@/components/layout/nav-icon";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { ConfirmDialog } from "@/components/shared/confirm-dialog";

export function CrmShell({ children }: { children: React.ReactNode }) {
  const pathname = usePathname();
  const router = useRouter();
  const queryClient = useQueryClient();
  const [mobileOpen, setMobileOpen] = useState(false);
  const [resetOpen, setResetOpen] = useState(false);
  const [searchTerm, setSearchTerm] = useState("");

  const user = useAuthStore((s) => s.user);
  const bureau = useAuthStore((s) => s.bureau);
  const hasPermission = useAuthStore((s) => s.hasPermission);
  const switchDemoRole = useAuthStore((s) => s.switchDemoRole);
  const clearSession = useAuthStore((s) => s.clearSession);

  const { data: notifRes } = useQuery({
    queryKey: ["notifications"],
    queryFn: () => notificationsService.list(),
  });
  const { data: followUpsRes } = useQuery({
    queryKey: ["follow-ups"],
    queryFn: () => followUpsService.list(),
  });
  const { data: tasksRes } = useQuery({
    queryKey: ["tasks"],
    queryFn: () => tasksService.list(),
  });
  const { data: messagesRes } = useQuery({
    queryKey: ["messages"],
    queryFn: () => messagesService.list(),
  });
  const { data: verificationsRes } = useQuery({
    queryKey: ["verifications"],
    queryFn: () => complianceService.listVerifications(),
  });

  const badgeCounts = useMemo(() => {
    const notifications = notifRes?.data.filter((n) => !n.read).length ?? 0;
    const followUps = followUpsRes?.data.filter((f) => f.status === "missed" || f.status === "pending").length ?? 0;
    const tasks = tasksRes?.data.filter((t) => t.status === "todo" || t.status === "in_progress").length ?? 0;
    const messages = messagesRes?.data.reduce((sum, c) => sum + c.unreadCount, 0) ?? 0;
    const verifications = verificationsRes?.data.filter((v) => v.status === "pending").length ?? 0;
    return { notifications, followUps, tasks, messages, verifications, leads: 0 };
  }, [notifRes, followUpsRes, tasksRes, messagesRes, verificationsRes]);

  const visibleGroups = useMemo(() => {
    return CRM_NAV_GROUPS.map((group) => ({
      ...group,
      items: group.items.filter((item) => hasPermission(item.permission)),
    })).filter((group) => group.items.length > 0);
  }, [hasPermission, user]); // eslint-disable-line react-hooks/exhaustive-deps

  function isActive(href: string): boolean {
    if (href === "/dashboard") return pathname === "/dashboard";
    if (href === "/team") return pathname === "/team";
    return pathname === href || pathname.startsWith(`${href}/`);
  }

  async function handleResetDemo() {
    await settingsService.resetDemo();
    await queryClient.invalidateQueries();
    setResetOpen(false);
    toast.success("Demo dataset restored to initial records.");
  }

  function handleQuickSearch(e: React.FormEvent) {
    e.preventDefault();
    const q = searchTerm.trim();
    if (!q) return;
    router.push(`/clients?search=${encodeURIComponent(q)}`);
    setMobileOpen(false);
  }

  const sidebarContent = (
    <div className="flex h-full flex-col bg-[#FAFAFC] border-r border-black/[0.08]">
      <div className="flex items-center justify-between gap-2 px-4 h-14 border-b border-black/[0.06] shrink-0">
        <Link href="/dashboard" className="flex items-center gap-2.5 min-w-0">
          <BrandMark size={26} />
          <div className="min-w-0">
            <span className="block text-[14px] font-semibold tracking-[-0.02em] text-foreground leading-none truncate">
              {siteConfig.shortName}
            </span>
            <span className="block text-[10px] text-muted-foreground mt-0.5 truncate">
              Matrimony CRM
            </span>
          </div>
        </Link>
        <button
          type="button"
          className="lg:hidden rounded-full p-1 text-muted-foreground hover:bg-black/[0.05]"
          onClick={() => setMobileOpen(false)}
          aria-label="Close navigation menu"
        >
          <X className="h-4 w-4" />
        </button>
      </div>

      {/* Bureau Context Display (UI context only, not tenant security) */}
      <div className="px-3 py-3 border-b border-black/[0.06]">
        <div className="rounded-[12px] border border-black/[0.06] bg-surface px-3 py-2">
          <div className="flex items-center gap-2 min-w-0">
            <Building2 className="h-3.5 w-3.5 text-primary shrink-0" />
            <span className="text-xs font-semibold text-foreground truncate tracking-[-0.01em]">
              {bureau?.name ?? "Sahyadri Matrimony Bureau"}
            </span>
          </div>
          <div className="mt-1 flex items-center justify-between text-[11px] text-muted-foreground">
            <span>{bureau?.subscriptionPlanName ?? "Growth Bureau"}</span>
            <span className="text-foreground/70 font-medium">{bureau?.city ?? "Pune"}</span>
          </div>
        </div>
      </div>

      <nav className="flex-1 overflow-y-auto px-3 py-3 space-y-5" aria-label="CRM navigation">
        {visibleGroups.map((group) => (
          <div key={group.label}>
            <p className="px-2.5 mb-1.5 text-[11px] font-semibold text-[#86868B] tracking-[-0.01em]">
              {group.label}
            </p>
            <ul className="space-y-0.5">
              {group.items.map((item) => {
                const active = isActive(item.href);
                const count = item.badgeKey ? badgeCounts[item.badgeKey] : 0;
                return (
                  <li key={item.href}>
                    <Link
                      href={item.href}
                      onClick={() => setMobileOpen(false)}
                      className={cn(
                        "flex items-center justify-between gap-2 rounded-[10px] px-2.5 py-1.5 text-[13px] transition-colors duration-150",
                        active
                          ? "bg-primary text-primary-foreground font-medium"
                          : "text-foreground/85 hover:bg-black/[0.05] hover:text-foreground font-normal"
                      )}
                    >
                      <span className="flex items-center gap-2.5 min-w-0">
                        <NavIcon
                          name={item.icon}
                          className={cn("h-4 w-4 shrink-0", active ? "text-primary-foreground" : "text-[#6E6E73]")}
                        />
                        <span className="truncate">{item.label}</span>
                      </span>
                      {count > 0 ? (
                        <span
                          className={cn(
                            "text-[11px] tabular-nums px-1.5 py-0.5 rounded-full font-medium leading-none",
                            active
                              ? "bg-white/25 text-white"
                              : "bg-black/[0.06] text-foreground"
                          )}
                        >
                          {count}
                        </span>
                      ) : null}
                    </Link>
                  </li>
                );
              })}
            </ul>
          </div>
        ))}
      </nav>

      {/* Role Demo Switcher & Footer */}
      <div className="p-3 border-t border-black/[0.06] space-y-2.5 bg-[#FAFAFC] shrink-0">
        {apiConfig.useMockApi ? (
          <div className="grid grid-cols-3 p-0.5 rounded-full bg-black/[0.05]">
            <button
              type="button"
              onClick={() => {
                switchDemoRole("owner");
                toast.info("Switched UI preview to Owner role.");
              }}
              className={cn(
                "rounded-full px-2 py-1 text-[11px] font-medium transition-colors cursor-pointer",
                user?.role === "owner"
                  ? "bg-surface text-foreground shadow-[0_1px_2px_rgba(0,0,0,0.08)]"
                  : "text-muted-foreground hover:text-foreground"
              )}
            >
              Owner
            </button>
            <button
              type="button"
              onClick={() => {
                switchDemoRole("matchmaker");
                toast.info("Switched UI preview to Staff (Matchmaker) role.");
              }}
              className={cn(
                "rounded-full px-2 py-1 text-[11px] font-medium transition-colors cursor-pointer",
                user?.role === "matchmaker"
                  ? "bg-surface text-foreground shadow-[0_1px_2px_rgba(0,0,0,0.08)]"
                  : "text-muted-foreground hover:text-foreground"
              )}
            >
              Staff
            </button>
            <button
              type="button"
              onClick={() => {
                switchDemoRole("super_admin");
                router.push("/super-admin");
              }}
              className="rounded-full px-2 py-1 text-[11px] font-medium text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
            >
              Admin
            </button>
          </div>
        ) : null}

        <div className="flex items-center justify-between gap-2 pt-0.5">
          <div className="flex items-center gap-2 min-w-0">
            <div className="flex h-7 w-7 items-center justify-center rounded-full bg-primary-soft text-primary text-xs font-semibold shrink-0">
              {getInitials(user?.name ?? "NK")}
            </div>
            <div className="min-w-0">
              <p className="text-xs font-semibold text-foreground truncate">{user?.name ?? "Demo User"}</p>
              <p className="text-[11px] text-muted-foreground truncate">{user?.designation ?? user?.role}</p>
            </div>
          </div>
          <Button
            variant="ghost"
            size="icon-sm"
            aria-label="Sign out"
            onClick={() => {
              clearSession();
              router.push("/login");
            }}
          >
            <LogOut className="h-3.5 w-3.5 text-muted-foreground" />
          </Button>
        </div>
      </div>
    </div>
  );

  return (
    <div className="min-h-screen flex bg-background text-foreground">
      {/* Desktop Fixed Sidebar */}
      <aside className="hidden lg:block w-[248px] shrink-0 fixed inset-y-0 left-0 z-30">
        {sidebarContent}
      </aside>

      {/* Mobile Drawer */}
      {mobileOpen ? (
        <div className="fixed inset-0 z-50 lg:hidden flex">
          <div
            className="fixed inset-0 bg-black/35 backdrop-blur-sm"
            onClick={() => setMobileOpen(false)}
            aria-hidden="true"
          />
          <aside className="relative w-[260px] max-w-[85vw] h-full z-10">{sidebarContent}</aside>
        </div>
      ) : null}

      {/* Main Content Area */}
      <div className="flex-1 flex flex-col min-w-0 lg:pl-[248px]">
        <header className="sticky top-0 z-20 h-14 border-b border-black/[0.08] apple-frosted-parchment px-4 sm:px-6 flex items-center justify-between gap-3 no-print">
          <div className="flex items-center gap-3 min-w-0 flex-1">
            <button
              type="button"
              className="lg:hidden rounded-full p-1.5 text-foreground hover:bg-black/[0.06] border border-black/[0.08]"
              onClick={() => setMobileOpen(true)}
              aria-label="Open navigation menu"
            >
              <Menu className="h-4 w-4" />
            </button>
            <form onSubmit={handleQuickSearch} className="relative max-w-sm w-full hidden sm:block">
              <Search className="h-3.5 w-3.5 text-[#86868B] absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
              <Input
                value={searchTerm}
                onChange={(e) => setSearchTerm(e.target.value)}
                placeholder="Search clients by name, ID, city..."
                aria-label="Search clients"
                className="h-8 pl-9 text-xs rounded-full bg-surface border-black/[0.08]"
              />
            </form>
          </div>

          <div className="flex items-center gap-2 shrink-0">
            <span className="hidden md:inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-medium bg-black/[0.05] text-foreground">
              <UserCheck className="h-3 w-3 text-primary" />
              {siteConfig.apiModeLabel}
            </span>
            {apiConfig.useMockApi ? (
              <Button
                variant="outline"
                size="sm"
                className="hidden sm:inline-flex h-8 text-xs"
                onClick={() => setResetOpen(true)}
              >
                <RotateCcw className="h-3.5 w-3.5" />
                Reset Demo
              </Button>
            ) : null}
            <Button variant="ghost" size="icon-sm" asChild aria-label="Notifications">
              <Link href="/notifications" className="relative">
                <Bell className="h-4 w-4" />
                {badgeCounts.notifications > 0 ? (
                  <span className="absolute right-1 top-1 h-2 w-2 rounded-full bg-primary" />
                ) : null}
              </Link>
            </Button>
            <Button variant="ghost" size="icon-sm" asChild aria-label="Super Admin Console" className="hidden sm:inline-flex">
              <Link href="/super-admin" title="Switch to Super Admin Console">
                <Shield className="h-4 w-4 text-muted-foreground" />
              </Link>
            </Button>
          </div>
        </header>

        <main className="flex-1 p-4 sm:p-6 lg:p-7 min-w-0 max-w-[1440px] w-full mx-auto">
          {children}
        </main>
      </div>

      <ConfirmDialog
        open={resetOpen}
        onOpenChange={setResetOpen}
        title="Reset all demo data?"
        description="This restores all synthetic clients, proposals, payments, tasks, and leads in localStorage back to their initial state."
        confirmLabel="Reset Demo Data"
        onConfirm={() => void handleResetDemo()}
      />
    </div>
  );
}

"use client";

import React, { useState } from "react";
import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useQuery } from "@tanstack/react-query";
import { ArrowLeft, Menu, ShieldCheck, X } from "lucide-react";
import { SUPER_ADMIN_NAV_GROUPS } from "@/config/navigation";
import { cn } from "@/lib/utils";
import { superAdminService } from "@/services";
import { useAuthStore } from "@/store/auth-store";
import { BrandMark } from "@/components/shared/brand-mark";
import { NavIcon } from "@/components/layout/nav-icon";
import { Button } from "@/components/ui/button";

export function SuperAdminShell({ children }: { children: React.ReactNode }) {
  const pathname = usePathname();
  const router = useRouter();
  const [mobileOpen, setMobileOpen] = useState(false);
  const switchDemoRole = useAuthStore((s) => s.switchDemoRole);

  const { data } = useQuery({
    queryKey: ["super-admin-overview"],
    queryFn: () => superAdminService.overview(),
  });

  const newLeadsCount = data?.data.demoLeads.filter((l) => l.status === "new").length ?? 0;

  function isActive(href: string): boolean {
    if (href === "/super-admin") return pathname === "/super-admin";
    return pathname === href || pathname.startsWith(`${href}/`);
  }

  const sidebar = (
    <div className="flex h-full flex-col bg-[#1D1D1F] text-[#F5F5F7] border-r border-white/[0.08]">
      <div className="flex items-center justify-between gap-2 px-4 h-14 border-b border-white/[0.08]">
        <Link href="/super-admin" className="flex items-center gap-2.5">
          <BrandMark size={26} />
          <div>
            <span className="block text-[14px] font-semibold tracking-[-0.02em] leading-none">Kartavya</span>
            <span className="block text-[10px] text-[#A1A1A6] mt-0.5">Super Admin</span>
          </div>
        </Link>
        <button
          type="button"
          className="lg:hidden rounded-full p-1 text-[#A1A1A6] hover:bg-white/10"
          onClick={() => setMobileOpen(false)}
          aria-label="Close admin menu"
        >
          <X className="h-4 w-4" />
        </button>
      </div>

      <nav className="flex-1 px-3 py-4 space-y-5 overflow-y-auto" aria-label="Super Admin navigation">
        {SUPER_ADMIN_NAV_GROUPS.map((group) => (
          <div key={group.label}>
            <p className="px-2.5 mb-1.5 text-[11px] font-semibold text-[#86868B]">
              {group.label}
            </p>
            <ul className="space-y-0.5">
              {group.items.map((item) => {
                const active = isActive(item.href);
                const count = item.badgeKey === "leads" ? newLeadsCount : 0;
                return (
                  <li key={item.href}>
                    <Link
                      href={item.href}
                      onClick={() => setMobileOpen(false)}
                      className={cn(
                        "flex items-center justify-between gap-2 rounded-[10px] px-2.5 py-2 text-[13px] transition-colors duration-150",
                        active
                          ? "bg-primary text-white font-medium"
                          : "text-[#E5E5EA] hover:bg-white/[0.08] font-normal"
                      )}
                    >
                      <span className="flex items-center gap-2.5">
                        <NavIcon name={item.icon} className="h-4 w-4 shrink-0" />
                        <span>{item.label}</span>
                      </span>
                      {count > 0 ? (
                        <span className="rounded-full bg-[#2997FF] text-white text-[11px] font-semibold px-1.5 py-0.5 tabular-nums leading-none">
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

      <div className="p-3 border-t border-white/[0.08]">
        <button
          type="button"
          onClick={() => {
            switchDemoRole("owner");
            router.push("/dashboard");
          }}
          className="w-full flex items-center justify-center gap-2 rounded-full border border-white/15 bg-white/[0.08] hover:bg-white/[0.14] px-3 py-2 text-xs font-medium text-white transition-colors cursor-pointer active:scale-[0.97]"
        >
          <ArrowLeft className="h-3.5 w-3.5" />
          Back to Bureau CRM
        </button>
      </div>
    </div>
  );

  return (
    <div className="min-h-screen flex bg-background text-foreground">
      <aside className="hidden lg:block w-[248px] shrink-0 fixed inset-y-0 left-0 z-30">
        {sidebar}
      </aside>
      {mobileOpen ? (
        <div className="fixed inset-0 z-50 lg:hidden flex">
          <div className="fixed inset-0 bg-black/40 backdrop-blur-sm" onClick={() => setMobileOpen(false)} />
          <aside className="relative w-[260px] max-w-[85vw] h-full z-10">{sidebar}</aside>
        </div>
      ) : null}

      <div className="flex-1 flex flex-col min-w-0 lg:pl-[248px]">
        <header className="sticky top-0 z-20 h-14 border-b border-black/[0.08] apple-frosted-parchment px-4 sm:px-6 flex items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <button
              type="button"
              className="lg:hidden rounded-full p-1.5 text-foreground hover:bg-black/[0.06] border border-black/[0.08]"
              onClick={() => setMobileOpen(true)}
              aria-label="Open menu"
            >
              <Menu className="h-4 w-4" />
            </button>
            <div className="flex items-center gap-2 text-xs font-semibold text-foreground tracking-[-0.01em]">
              <ShieldCheck className="h-4 w-4 text-primary" />
              <span>Platform Administration Console</span>
            </div>
          </div>
          <Button variant="outline" size="sm" asChild>
            <Link href="/dashboard">Open Bureau Demo</Link>
          </Button>
        </header>
        <main className="flex-1 p-4 sm:p-6 lg:p-7 min-w-0 max-w-[1440px] w-full mx-auto">
          {children}
        </main>
      </div>
    </div>
  );
}

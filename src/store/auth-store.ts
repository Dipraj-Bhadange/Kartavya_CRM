"use client";

import { create } from "zustand";
import { STORAGE_KEYS } from "@/config/constants";
import { apiConfig } from "@/services/api/api-config";
import type { AuthUser, Bureau, PermissionKey } from "@/types";
import { PERMISSION_MATRIX } from "@/mock-data/seed";

interface AuthState {
  user: AuthUser | null;
  bureau: Bureau | null;
  hydrated: boolean;
  hydrate: () => void;
  setSession: (user: AuthUser, bureau: Bureau | null) => void;
  clearSession: () => void;
  switchDemoRole: (role: "owner" | "matchmaker" | "super_admin") => void;
  hasPermission: (permission?: PermissionKey) => boolean;
}

const DEFAULT_DEMO_BUREAU: Bureau = {
  id: "bur-001",
  name: "Sahyadri Matrimony Bureau",
  slug: "sahyadri-matrimony",
  city: "Pune",
  state: "Maharashtra",
  phone: "+91 20 2567 4410",
  email: "office@sahyadrimatrimony.example",
  address: "402 Bhandarkar Road, Deccan Gymkhana, Pune 411004",
  status: "active",
  subscriptionPlanId: "saas-growth",
  subscriptionPlanName: "Growth Bureau",
  clientCount: 342,
  staffCount: 6,
  storageUsedMb: 1840,
  createdAt: "2025-02-14T10:00:00Z",
};

function makeDemoUser(role: "owner" | "matchmaker" | "super_admin"): AuthUser {
  if (role === "super_admin") {
    return {
      id: "usr-admin-1",
      name: "Raghav Menon",
      email: "admin@kartavyacrm.example",
      phone: "+91 98200 00100",
      role: "super_admin",
      bureauId: null,
      bureauName: null,
      designation: "Platform Operations Lead",
      permissions: ["platform.manage", ...PERMISSION_MATRIX.map((r) => r.permission)],
      emailVerifiedAt: "2024-10-01T10:00:00Z",
      lastLoginAt: new Date().toISOString(),
      active: true,
    };
  }
  if (role === "matchmaker") {
    return {
      id: "usr-staff-1",
      name: "Meera Joshi",
      email: "meera@sahyadrimatrimony.example",
      phone: "+91 98220 11002",
      role: "matchmaker",
      bureauId: "bur-001",
      bureauName: "Sahyadri Matrimony Bureau",
      designation: "Senior Matchmaker",
      permissions: PERMISSION_MATRIX.filter((r) => r.roles.matchmaker).map((r) => r.permission),
      emailVerifiedAt: "2025-03-01T10:00:00Z",
      lastLoginAt: new Date().toISOString(),
      active: true,
    };
  }
  return {
    id: "usr-owner-1",
    name: "Nandini Kulkarni",
    email: "owner@sahyadrimatrimony.example",
    phone: "+91 98220 11001",
    role: "owner",
    bureauId: "bur-001",
    bureauName: "Sahyadri Matrimony Bureau",
    designation: "Founder & Director",
    permissions: PERMISSION_MATRIX.filter((r) => r.roles.owner).map((r) => r.permission),
    emailVerifiedAt: "2025-02-14T10:15:00Z",
    lastLoginAt: new Date().toISOString(),
    active: true,
  };
}

export const useAuthStore = create<AuthState>((set, get) => ({
  user: apiConfig.useMockApi ? makeDemoUser("owner") : null,
  bureau: apiConfig.useMockApi ? DEFAULT_DEMO_BUREAU : null,
  hydrated: false,

  hydrate: () => {
    if (typeof window === "undefined") {
      set({ hydrated: true });
      return;
    }
    if (!apiConfig.useMockApi) {
      // Never auto-login a demo user when connected to a real Laravel 13+ backend.
      set({ hydrated: true });
      return;
    }
    try {
      const raw = window.localStorage.getItem(STORAGE_KEYS.authSession);
      if (raw) {
        const parsed = JSON.parse(raw) as { user: AuthUser | null; bureau: Bureau | null };
        set({
          user: parsed.user ?? makeDemoUser("owner"),
          bureau: parsed.bureau ?? DEFAULT_DEMO_BUREAU,
          hydrated: true,
        });
        return;
      }
    } catch {
      // Ignore storage errors
    }
    set({ hydrated: true });
  },

  setSession: (user, bureau) => {
    set({ user, bureau });
    if (typeof window !== "undefined") {
      window.localStorage.setItem(STORAGE_KEYS.authSession, JSON.stringify({ user, bureau }));
    }
  },

  clearSession: () => {
    set({ user: null, bureau: null });
    if (typeof window !== "undefined") {
      window.localStorage.removeItem(STORAGE_KEYS.authSession);
    }
  },

  switchDemoRole: (role) => {
    const user = makeDemoUser(role);
    const bureau = role === "super_admin" ? null : DEFAULT_DEMO_BUREAU;
    get().setSession(user, bureau);
  },

  hasPermission: (permission) => {
    if (!permission) return true;
    const user = get().user;
    if (!user) return false;
    if (user.role === "super_admin" || user.role === "owner") return true;
    return user.permissions.includes(permission);
  },
}));

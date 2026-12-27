# Next.js Frontend Integration Guide

This backend exposes pure REST JSON APIs at `http://localhost:8000/api/v1` designed for **Next.js + React + TypeScript + Tailwind CSS + shadcn/ui + TanStack Query**.

## 1. Sanctum Cookie Auth Setup (Recommended for Browser App)

Ensure `NEXT_PUBLIC_API_URL=http://localhost:8000/api/v1` and `NEXT_PUBLIC_BACKEND_URL=http://localhost:8000`.

```ts
// lib/api.ts
const API_URL = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api/v1";
const BACKEND_URL = process.env.NEXT_PUBLIC_BACKEND_URL ?? "http://localhost:8000";

function getCookie(name: string): string | null {
  if (typeof document === "undefined") return null;
  const match = document.cookie.match(new RegExp("(^| )" + name + "=([^;]+)"));
  return match ? decodeURIComponent(match[2]) : null;
}

export async function ensureCsrfCookie() {
  await fetch(`${BACKEND_URL}/sanctum/csrf-cookie`, {
    credentials: "include",
  });
}

export async function apiFetch<T>(path: string, init: RequestInit = {}): Promise<T> {
  const method = (init.method ?? "GET").toUpperCase();
  if (!["GET", "HEAD", "OPTIONS"].includes(method) && !getCookie("XSRF-TOKEN")) {
    await ensureCsrfCookie();
  }

  const xsrf = getCookie("XSRF-TOKEN");
  const res = await fetch(`${API_URL}${path}`, {
    ...init,
    credentials: "include",
    headers: {
      Accept: "application/json",
      ...(init.body instanceof FormData ? {} : { "Content-Type": "application/json" }),
      ...(xsrf ? { "X-XSRF-TOKEN": xsrf } : {}),
      ...init.headers,
    },
  });

  const json = await res.json();
  if (!res.ok) {
    throw Object.assign(new Error(json.message ?? "API Error"), {
      status: res.status,
      errors: json.errors ?? {},
      code: json.code,
    });
  }
  return json as T;
}
```

## 2. Core TypeScript Contracts

```ts
export interface ApiResponse<T> {
  data: T;
  message: string;
}

export interface PaginatedResponse<T> {
  data: T[];
  links: { first: string; last: string; prev: string | null; next: string | null };
  meta: { current_page: number; last_page: number; per_page: number; total: number };
  message: string;
}

export interface ApiError {
  message: string;
  errors: Record<string, string[]>;
  code?: string;
}

export interface AuthUser {
  id: number;
  bureau_id: number | null;
  name: string;
  email: string;
  phone: string | null;
  designation: string | null;
  timezone: string;
  is_active: boolean;
  is_super_admin: boolean;
  email_verified: boolean;
  phone_verified: boolean;
  roles: { id: number; name: string; display_name: string }[];
  permissions: string[];
}

export interface ClientDTO {
  id: number;
  bureau_id: number;
  client_code: string;
  status: string;
  personal: {
    full_name: string;
    gender: "male" | "female" | "other";
    date_of_birth: string;
    age: number | null;
    height_cm: number | null;
    marital_status: string;
    religion: string | null;
    caste: string | null;
    manglik_status: string;
    rashi: string | null;
  };
  contact: {
    mobile: string;
    email: string | null;
    state: string | null;
    district: string | null;
  };
  photos?: { id: number; signed_url: string; is_primary: boolean }[];
  documents?: { id: number; title: string; document_type: string; signed_url: string }[];
}
```

## 3. TanStack Query Example

```ts
import { useQuery } from "@tanstack/react-query";
import { apiFetch, PaginatedResponse, ClientDTO } from "@/lib/api";

export function useClients(filters: Record<string, string | number | undefined>) {
  const qs = new URLSearchParams(
    Object.entries(filters)
      .filter(([, v]) => v !== undefined && v !== "")
      .map(([k, v]) => [k, String(v)])
  ).toString();

  return useQuery({
    queryKey: ["clients", filters],
    queryFn: () => apiFetch<PaginatedResponse<ClientDTO>>(`/clients?${qs}`),
  });
}
```

## 4. Important Integration Rules
- Never send or rely on a client-supplied `bureau_id` for authorization (backend always enforces authenticated tenant).
- Render UI controls conditionally from `user.permissions`, while remembering all enforcement happens strictly on the Laravel backend.
- Use signed URLs returned by `photos[].signed_url` and `documents[].signed_url` directly (they expire after `SIGNED_URL_TTL_MINUTES`).
- For file uploads, pass `FormData` with field name `file` and omit manual `Content-Type` header so the browser sets the multipart boundary.

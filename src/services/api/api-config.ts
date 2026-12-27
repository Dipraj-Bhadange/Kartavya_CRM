export type SanctumAuthMode = "cookie" | "token";

export const apiConfig = {
  baseUrl: (process.env.NEXT_PUBLIC_API_BASE_URL || "http://localhost:8000/api/v1").replace(/\/$/, ""),
  useMockApi: process.env.NEXT_PUBLIC_USE_MOCK_API !== "false",
  sanctumAuthMode: (process.env.NEXT_PUBLIC_SANCTUM_AUTH_MODE === "token"
    ? "token"
    : "cookie") as SanctumAuthMode,
  sanctumCsrfUrl:
    process.env.NEXT_PUBLIC_SANCTUM_CSRF_URL || "http://localhost:8000/sanctum/csrf-cookie",
  requestTimeoutMs: 15000,
} as const;
